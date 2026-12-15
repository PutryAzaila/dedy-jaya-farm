<?php

namespace App\Services;

use App\Repositories\Contracts\SettingRepository;
use App\Support\WhatsappNumber;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * Typed, cached access to site settings. The schema (type + default per key) is declared
 * in config/farm.php `settings`; values are cached forever and the cache is flushed on save.
 */
class SettingsService
{
    public const string LOGO_DISK = 'public';

    public function __construct(private readonly SettingRepository $settings) {}

    /**
     * All settings with defaults applied and values cast to their declared types.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $stored = Cache::rememberForever($this->cacheKey(), fn (): array => $this->settings->all());
        $typed = [];

        foreach ($this->schema() as $key => $definition) {
            $typed[$key] = array_key_exists($key, $stored) && $stored[$key] !== null
                ? $this->cast($stored[$key], $definition['type'])
                : $definition['default'];
        }

        return $typed;
    }

    public function get(string $key): mixed
    {
        $this->assertKnown($key);

        return $this->all()[$key];
    }

    /**
     * Save several settings at once. A null value removes the stored override.
     *
     * @param  array<string, mixed>  $values
     */
    public function set(array $values): void
    {
        $serialized = [];

        foreach ($values as $key => $value) {
            $this->assertKnown($key);
            $serialized[$key] = $this->serialize($key, $value);
        }

        $this->settings->putMany($serialized);
        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget($this->cacheKey());
    }

    /**
     * Public URL of the uploaded farm logo, or null when none was uploaded (the built-in mark is used then).
     */
    public function logoUrl(): ?string
    {
        $path = $this->get('logo_path');

        return filled($path) ? Storage::disk(self::LOGO_DISK)->url($path) : null;
    }

    public function farmName(): string
    {
        return (string) $this->get('farm_name');
    }

    /**
     * Public base URL used for QR codes and canonical links, without trailing slash.
     */
    public function publicUrl(): string
    {
        return rtrim((string) ($this->get('public_url') ?? config('app.url')), '/');
    }

    /**
     * WhatsApp number in international digits (e.g. 6281234567890), or null when unset.
     */
    public function whatsapp(): ?string
    {
        return $this->get('whatsapp');
    }

    public function isBookingRequestsEnabled(): bool
    {
        return (bool) $this->get('booking_requests_enabled');
    }

    public function isSetupComplete(): bool
    {
        return $this->get('setup_completed_at') !== null;
    }

    public function markSetupComplete(): void
    {
        $this->set(['setup_completed_at' => now()->toIso8601String()]);
    }

    /**
     * @return array<string, array{type: string, default: mixed}>
     */
    private function schema(): array
    {
        return config('farm.settings');
    }

    private function cacheKey(): string
    {
        return config('farm.settings_cache_key');
    }

    private function assertKnown(string $key): void
    {
        if (! array_key_exists($key, $this->schema())) {
            throw new InvalidArgumentException("Unknown site setting [{$key}].");
        }
    }

    private function cast(string $value, string $type): mixed
    {
        return match ($type) {
            'bool' => $value === '1',
            'int' => (int) $value,
            'array' => json_decode($value, true, flags: JSON_THROW_ON_ERROR),
            default => $value,
        };
    }

    private function serialize(string $key, mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($key === 'whatsapp') {
            return WhatsappNumber::normalize((string) $value) ?? (string) $value;
        }

        return match ($this->schema()[$key]['type']) {
            'bool' => $value ? '1' : '0',
            'int' => (string) (int) $value,
            'array' => json_encode(array_values((array) $value), JSON_THROW_ON_ERROR),
            default => (string) $value,
        };
    }
}
