<?php

namespace App\Console\Commands;

use App\Repositories\Contracts\UserRepository;
use App\Services\Auth\AuthService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * CLI fallback when nobody can receive the reset email.
 */
#[Signature('farm:reset-password {email : Email akun yang lupa kata sandi}')]
#[Description('Ganti kata sandi sebuah akun dari terminal')]
class FarmResetPasswordCommand extends Command
{
    public function handle(UserRepository $users, AuthService $auth): int
    {
        $email = (string) $this->argument('email');
        $user = $users->findByEmail($email);

        if ($user === null) {
            $this->error("Tidak ada pengguna dengan email {$email}.");

            return self::FAILURE;
        }

        $input = [
            'password' => (string) $this->secret('Kata sandi baru (minimal 8 karakter)'),
            'password_confirmation' => (string) $this->secret('Ulangi kata sandi baru'),
        ];

        $validator = Validator::make($input, ['password' => ['required', 'confirmed', Password::min(8)]], [], ['password' => 'kata sandi']);

        if ($validator->fails()) {
            $this->error($validator->errors()->first('password'));

            return self::FAILURE;
        }

        $auth->changePassword($user, $input['password']);

        $this->info("Kata sandi untuk {$user->email} sudah diganti.");

        if (! $user->is_active) {
            $this->warn('Akun ini sedang nonaktif, jadi belum bisa masuk. Aktifkan dulu di Dashboard → Pengguna.');
        }

        return self::SUCCESS;
    }
}
