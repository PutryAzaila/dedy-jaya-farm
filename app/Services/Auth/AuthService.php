<?php

namespace App\Services\Auth;

use App\Enums\PermissionKey;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Repositories\Contracts\UserRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Login, profile and password rules for staff accounts (session based, Sanctum SPA).
 */
class AuthService
{
    public const string HOME_PATH = '/dashboard';

    public function __construct(private readonly UserRepository $users) {}

    /**
     * Check the credentials, refuse inactive accounts, sign the user in on the web guard
     * and record the login time. The caller regenerates the session.
     *
     * @throws BusinessRuleException
     */
    public function login(string $email, string $password, bool $remember): User
    {
        $user = $this->users->findByEmail($email);

        // Hash even when the email is unknown so response time does not reveal registered emails.
        $passwordMatches = Hash::check($password, $user->password ?? self::dummyHash());

        if ($user === null || ! $passwordMatches) {
            throw BusinessRuleException::withMessages(['email' => __('auth.failed')]);
        }

        if (! $user->is_active) {
            throw BusinessRuleException::withMessages(['email' => __('auth.inactive')]);
        }

        Auth::guard('web')->login($user, $remember);

        return $this->users->update($user, ['last_login_at' => now()]);
    }

    public function logout(): void
    {
        Auth::guard('web')->logout();
    }

    /**
     * Where to go after login: a safe same-site dashboard path from the request,
     * else the URL the guest originally asked for, else the dashboard home.
     */
    public function redirectTarget(?string $requested, ?string $intendedUrl): string
    {
        foreach ([$requested, $this->pathFromUrl($intendedUrl)] as $candidate) {
            if ($this->isSafeDashboardPath($candidate)) {
                return $candidate;
            }
        }

        return self::HOME_PATH;
    }

    /**
     * @param  array{name: string, email: string, phone?: ?string}  $attributes
     */
    public function updateProfile(User $user, array $attributes): User
    {
        return $this->users->update($user, [
            'name' => trim($attributes['name']),
            'email' => mb_strtolower(trim($attributes['email'])),
            'phone' => self::normalizePhone($attributes['phone'] ?? null),
        ]);
    }

    /**
     * Save a new password and sign the account out on every other device
     * ("remember me" tokens and stored sessions), keeping the current session if given.
     */
    public function changePassword(User $user, string $password, ?string $currentSessionId = null): void
    {
        $this->users->update($user, ['password' => $password]);
        $this->users->signOutEverywhere($user, $currentSessionId);
    }

    /**
     * Permission slugs the user holds (owners hold everything).
     *
     * @return list<string>
     */
    public function permissionsOf(User $user): array
    {
        if ($user->isOwner()) {
            return PermissionKey::values();
        }

        return array_values(array_filter(PermissionKey::values(), fn (string $slug): bool => $user->hasPermission($slug)));
    }

    private static function dummyHash(): string
    {
        static $hash = null;

        return $hash ??= Hash::make(Str::random(32));
    }

    public static function normalizePhone(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        return preg_replace('/[^\d+]/', '', $phone);
    }

    private function isSafeDashboardPath(?string $path): bool
    {
        return is_string($path)
            && preg_match('#^/dashboard(?:[/?\#]|$)#', $path) === 1
            && ! str_contains($path, '\\')
            && ! str_contains($path, '//')
            && ! str_starts_with($path, '/dashboard/masuk')
            && ! str_starts_with($path, '/dashboard/keluar');
    }

    private function pathFromUrl(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }

        $parts = parse_url($url);

        if ($parts === false || (isset($parts['host']) && $parts['host'] !== parse_url((string) config('app.url'), PHP_URL_HOST) && $parts['host'] !== request()->getHost())) {
            return null;
        }

        return ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
    }
}
