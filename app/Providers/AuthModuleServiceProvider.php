<?php

namespace App\Providers;

use App\Services\SettingsService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\HtmlString;
use Illuminate\Support\ServiceProvider;

/**
 * Auth / setup / RBAC module wiring that does not belong in the shared AppServiceProvider.
 */
class AuthModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('password-reset', fn (Request $request): array => [
            Limit::perMinute(3)->by('minute:'.mb_strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perHour(20)->by('hour:'.$request->ip()),
        ]);

        ResetPassword::toMailUsing(fn (object $notifiable, string $token): MailMessage => $this->resetPasswordMail($notifiable, $token));
    }

    /**
     * Reset-password mail signed with the farm name from settings instead of APP_NAME.
     */
    private function resetPasswordMail(object $notifiable, string $token): MailMessage
    {
        $farmName = $this->app->make(SettingsService::class)->farmName();
        $resetUrl = url(route('password.reset', [
            'token' => $token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        return (new MailMessage)
            ->subject(Lang::get('Reset your password'))
            ->line(Lang::get('You are receiving this email because we received a password reset request for your account.'))
            ->action(Lang::get('Reset Password'), $resetUrl)
            ->line(Lang::get('This password reset link will expire in :count minutes.', ['count' => config('auth.passwords.'.config('auth.defaults.passwords').'.expire')]))
            ->line(Lang::get('If you did not request a password reset, no further action is required.'))
            ->salutation(new HtmlString(e(Lang::get('Regards,')).'<br>'.e($farmName)));
    }
}
