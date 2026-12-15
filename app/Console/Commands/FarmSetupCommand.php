<?php

namespace App\Console\Commands;

use App\Data\Setup\SetupData;
use App\Services\Setup\SetupService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * CLI fallback for the /setup wizard: farm name, WhatsApp and the first owner account.
 */
#[Signature('farm:setup')]
#[Description('Siapkan peternakan dan buat akun pemilik pertama (pengganti wizard /setup)')]
class FarmSetupCommand extends Command
{
    public function handle(SetupService $setup): int
    {
        if ($setup->isComplete()) {
            $this->error('Peternakan sudah disiapkan. Gunakan farm:reset-password jika lupa kata sandi.');

            return self::FAILURE;
        }

        $input = [
            'farm_name' => (string) $this->ask('Nama peternakan', $setup->defaults()['farm_name']),
            'whatsapp' => (string) $this->ask('Nomor WhatsApp peternakan'),
            'owner_name' => (string) $this->ask('Nama pemilik'),
            'owner_email' => (string) $this->ask('Email pemilik'),
            'password' => (string) $this->secret('Kata sandi (minimal 8 karakter)'),
            'password_confirmation' => (string) $this->secret('Ulangi kata sandi'),
        ];

        $validator = Validator::make($input, SetupData::rules(), SetupData::messages(), SetupData::attributes());

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        try {
            $owner = $setup->complete(SetupData::fromArray($validator->validated()));
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                $this->error(implode(' ', $messages));
            }

            return self::FAILURE;
        }

        $this->info("Peternakan sudah siap. Masuk di /dashboard/masuk dengan email {$owner->email}.");

        return self::SUCCESS;
    }
}
