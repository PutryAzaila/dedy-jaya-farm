<?php

namespace App\Services\Settings;

use App\Enums\SettingsGroup;
use App\Exceptions\BusinessRuleException;
use App\Models\Animal;
use App\Repositories\Contracts\SettingsLookupRepository;
use App\Services\SettingsService;
use App\Support\PublicBaseUrl;
use App\Support\WhatsappNumber;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Exceptions\ImageException;
use Intervention\Image\Interfaces\ImageManagerInterface;

/**
 * Reads and saves the dashboard settings page one tab (group) at a time, on top of the
 * shared typed SettingsService. Also handles the optional farm logo (public disk).
 */
class SettingsGroupService
{
    public const string LOGO_DISK = 'public';

    public const string LOGO_DIRECTORY = 'settings';

    public const int FEATURED_CANDIDATE_LIMIT = 20;

    /**
     * Longest side of the stored logo in pixels (never up-scaled).
     */
    public const int LOGO_MAX_SIZE = 800;

    public function __construct(
        private readonly SettingsService $settings,
        private readonly SettingsLookupRepository $lookups,
        private readonly ImageManagerInterface $images,
    ) {}

    /**
     * Values of every group, keyed by group slug.
     *
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        $values = [];

        foreach (SettingsGroup::cases() as $group) {
            $values[$group->value] = $this->values($group);
        }

        return $values;
    }

    /**
     * Presentable values of one group (featured_animals holds Animal models).
     *
     * @return array<string, mixed>
     */
    public function values(SettingsGroup $group): array
    {
        $all = $this->settings->all();
        $values = array_intersect_key($all, array_flip($group->keys()));

        return match ($group) {
            SettingsGroup::Profile => [...$values, 'logo_url' => $this->logoUrl($all['logo_path'] ?? null)],
            SettingsGroup::Contact => [
                ...$values,
                'whatsapp' => filled($values['whatsapp']) ? WhatsappNumber::display($values['whatsapp']) : null,
                'whatsapp_link' => filled($values['whatsapp']) ? WhatsappNumber::link($values['whatsapp']) : null,
            ],
            SettingsGroup::Home => $this->homeValues($values),
            SettingsGroup::PublicUrl => [
                ...$values,
                'effective_public_url' => $this->settings->publicUrl(),
                'sample_qr_url' => $this->settings->publicUrl().'/q/'.$this->sampleQrCode(),
                'qr_tags_count' => $this->lookups->countQrTags(),
            ],
            SettingsGroup::Booking => [
                ...$values,
                'pending_requests_count' => $this->lookups->countPendingBookingRequests(),
            ],
        };
    }

    /**
     * Save a validated group and return its fresh values.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     *
     * @throws BusinessRuleException when a printed-QR-breaking change is not confirmed
     */
    public function update(SettingsGroup $group, array $input): array
    {
        $values = [];

        foreach ($group->keys() as $key) {
            if (array_key_exists($key, $input)) {
                $values[$key] = $input[$key];
            }
        }

        if ($group === SettingsGroup::PublicUrl) {
            $values['public_url'] = PublicBaseUrl::normalize((string) $values['public_url']);
            $this->guardPublicUrlChange($values['public_url'], (bool) ($input['confirm_change'] ?? false));
        }

        if ($group === SettingsGroup::Home && array_key_exists('home_featured_animal_ids', $values)) {
            $values['home_featured_animal_ids'] = array_values(array_map('intval', (array) $values['home_featured_animal_ids']));
        }

        if ($values !== []) {
            $this->settings->set($values);
        }

        return $this->values($group);
    }

    /**
     * Store a new logo (replacing and deleting the previous file) and return the profile values.
     * The upload is re-encoded to WebP (keeps transparency): auto-oriented, scaled down to
     * LOGO_MAX_SIZE and stripped of EXIF metadata (phone photos may carry GPS coordinates).
     *
     * @return array<string, mixed>
     *
     * @throws BusinessRuleException when the image cannot be decoded
     */
    public function replaceLogo(UploadedFile $file): array
    {
        $previous = $this->settings->get('logo_path');

        try {
            $image = $this->images->decodePath($file->getRealPath())
                ->orient()
                ->scaleDown(self::LOGO_MAX_SIZE, self::LOGO_MAX_SIZE);
        } catch (ImageException) {
            throw BusinessRuleException::withMessages([
                'logo' => 'Gambar logo tidak bisa dibaca. Coba pilih gambar lain.',
            ]);
        }

        $path = self::LOGO_DIRECTORY.'/logo-'.Str::lower(Str::random(20)).'.webp';

        Storage::disk(self::LOGO_DISK)->put(
            $path,
            $image->encode(new WebpEncoder(quality: 90, strip: true))->toString(),
            ['visibility' => 'public'],
        );

        $this->settings->set(['logo_path' => $path]);

        if (filled($previous) && $previous !== $path) {
            Storage::disk(self::LOGO_DISK)->delete($previous);
        }

        return $this->values(SettingsGroup::Profile);
    }

    /**
     * @return array<string, mixed>
     */
    public function removeLogo(): array
    {
        $previous = $this->settings->get('logo_path');

        $this->settings->set(['logo_path' => null]);

        if (filled($previous)) {
            Storage::disk(self::LOGO_DISK)->delete($previous);
        }

        return $this->values(SettingsGroup::Profile);
    }

    /**
     * @return Collection<int, Animal>
     */
    public function featuredCandidates(?string $search): Collection
    {
        return $this->lookups->featuredCandidates($search, self::FEATURED_CANDIDATE_LIMIT);
    }

    /**
     * Featured ids are reported as the animals that still exist, so an id of a deleted
     * animal never blocks saving the tab with an error the farmer cannot see or fix.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function homeValues(array $values): array
    {
        $featured = $this->lookups->animalsInOrder(array_map('intval', (array) ($values['home_featured_animal_ids'] ?? [])));

        return [
            ...$values,
            'home_featured_animal_ids' => $featured->pluck('id')->all(),
            'featured_animals' => $featured,
        ];
    }

    private function guardPublicUrlChange(?string $next, bool $confirmed): void
    {
        $current = $this->settings->get('public_url');

        if (filled($current) && rtrim($current, '/') !== $next && ! $confirmed) {
            throw BusinessRuleException::withMessages([
                'confirm_change' => 'Centang konfirmasi dulu: QR yang sudah tercetak akan mengarah ke alamat baru ini.',
            ]);
        }
    }

    private function sampleQrCode(): string
    {
        return $this->lookups->firstQrCode()
            ?? config('farm.qr.code_prefix', 'Q').str_pad('1', (int) config('farm.qr.code_min_digits', 3), '0', STR_PAD_LEFT);
    }

    private function logoUrl(?string $path): ?string
    {
        return filled($path) ? Storage::disk(self::LOGO_DISK)->url($path) : null;
    }
}
