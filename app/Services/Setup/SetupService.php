<?php

namespace App\Services\Setup;

use App\Data\Setup\SetupData;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Repositories\Contracts\RoleRepository;
use App\Repositories\Contracts\UserRepository;
use App\Services\SettingsService;
use Database\Seeders\RbacSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * First-run setup: saves the farm profile and creates the first owner account, then
 * marks setup complete (which unlocks the rest of the site and locks the wizard).
 */
class SetupService
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly UserRepository $users,
        private readonly RoleRepository $roles,
        private readonly RbacSeeder $rbacSeeder,
    ) {}

    public function isComplete(): bool
    {
        return $this->settings->isSetupComplete();
    }

    /**
     * Defaults shown in the wizard (farm name etc.).
     *
     * @return array{farm_name: string, farm_tagline: ?string}
     */
    public function defaults(): array
    {
        return [
            'farm_name' => $this->settings->farmName(),
            'farm_tagline' => $this->settings->get('farm_tagline'),
        ];
    }

    /**
     * @throws BusinessRuleException when setup was already completed or an owner already exists
     */
    public function complete(SetupData $data): User
    {
        $lock = Cache::lock('farm:setup', 30);

        if (! $lock->get()) {
            throw BusinessRuleException::withMessages(['setup' => 'Langkah awal sedang diproses. Tunggu sebentar lalu muat ulang halaman.']);
        }

        try {
            if ($this->isComplete()) {
                throw BusinessRuleException::withMessages(['setup' => 'Peternakan sudah disiapkan sebelumnya.']);
            }

            return DB::transaction(function () use ($data): User {
                $this->rbacSeeder->run();

                if ($this->users->ownerExists()) {
                    throw BusinessRuleException::withMessages([
                        'owner_email' => 'Akun pemilik sudah ada. Masuk dengan akun tersebut, atau gunakan perintah php artisan farm:setup.',
                    ]);
                }

                if ($this->users->findByEmail($data->ownerEmail) !== null) {
                    throw BusinessRuleException::withMessages(['owner_email' => 'Email ini sudah dipakai akun lain.']);
                }

                $owner = $this->users->create([
                    'name' => $data->ownerName,
                    'email' => $data->ownerEmail,
                    'phone' => $data->ownerPhone,
                    'password' => $data->password,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ], [$this->roles->ownerRole()->id]);

                $this->settings->set([
                    'farm_name' => $data->farmName,
                    'farm_tagline' => $data->farmTagline,
                    'whatsapp' => $data->whatsapp,
                    'address' => $data->address,
                    'google_maps_url' => $data->googleMapsUrl,
                ]);
                $this->settings->markSetupComplete();

                return $owner;
            });
        } finally {
            $lock->release();
        }
    }
}
