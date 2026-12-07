<?php

namespace App\Providers;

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

        RateLimiter::for('registration', fn (Request $request): Limit => Limit::perMinute(3)->by('registration:'.$request->route()?->getName().':'.$request->ip()));
        RateLimiter::for('verification', fn (Request $request): Limit => Limit::perMinutes(10, 5)->by('verification:'.hash('sha256', (string) $request->session()->get('registration.email')).':'.$request->ip()));
        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(5)->by('login:'.hash('sha256', Str::lower(trim((string) $request->input('email')))).':'.$request->ip()));
    }
}
