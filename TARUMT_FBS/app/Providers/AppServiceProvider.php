<?php

/** Author: TAR UMT FBS team (M1-M4) */

namespace App\Providers;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('access-member', fn (User $user): bool => $user->status === 'active'
            && $user->email_verified_at !== null
            && $user->member()->exists());

        Gate::define('access-admin', fn (User $user): bool => $user->status === 'active'
            && $user->email_verified_at !== null
            && $user->admin()->whereNull('revoked_at')->exists());

        Gate::define('access-super-admin', fn (User $user): bool => $user->status === 'active'
            && $user->email_verified_at !== null
            && $user->admin()->where('role', Admin::ROLE_SUPER_ADMIN)->whereNull('revoked_at')->exists());

        RateLimiter::for('registration', function (Request $request): array {
            $email = Str::lower(trim((string) $request->input('email', $request->session()->get('registration.email'))));
            $route = $request->route()?->getName();

            $limits = [Limit::perMinute(3)->by('registration:'.$route.':'.$request->ip())];

            if (in_array($route, ['register.send-code', 'register.resend'], true)) {
                $limits[] = Limit::perMinutes(10, 3)->by('register-email:'.$route.':'.$email);
            }

            return $limits;
        });

        RateLimiter::for('verification', fn (Request $request): Limit => Limit::perMinutes(10, 5)->by('verification:'.Str::lower((string) $request->session()->get('registration.email'))));

        RateLimiter::for('eligibility', fn (Request $request): Limit => Limit::perMinute(60)->by('eligibility:'.$request->query('userID').'|'.$request->ip()));

        RateLimiter::for('password-forgot', fn (Request $request): Limit => Limit::perMinutes(15, 3)->by('password-forgot:'.Str::lower(trim((string) $request->input('email'))).'|'.$request->ip()));

        RateLimiter::for('password-reset', fn (Request $request): Limit => Limit::perMinutes(15, 5)->by('password-reset:'.Str::lower(trim((string) $request->input('email'))).'|'.$request->ip()));

        RateLimiter::for('login', function (Request $request): array {
            $email = hash('sha256', Str::lower(trim((string) $request->input('email'))));

            return [
                Limit::perMinute(5)->by('login:'.$email.':'.$request->ip()),
                Limit::perMinute(60)->by('login-ip:'.$request->ip()),
                Limit::perMinutes(15, 10)->by('login-email:'.$email),
            ];
        });
    }
}
