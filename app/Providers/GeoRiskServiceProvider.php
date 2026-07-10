<?php

namespace App\Providers;

use App\Auth\JwtClaimsGuard;
use App\Auth\TokenStore;
use App\DTOs\AssessmentDto;
use App\Policies\AssessmentPolicy;
use App\Services\GeoRisk\ApiClient;
use App\Services\GeoRisk\ApiClientContract;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Composition root for everything GeoRisk-specific: the API client
 * binding every Repository depends on, and the custom `georisk` auth
 * guard driver (Wave 0 spec §1/§5).
 */
class GeoRiskServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TokenStore::class);

        $this->app->bind(ApiClientContract::class, ApiClient::class);
    }

    public function boot(): void
    {
        Auth::extend('georisk', function ($app) {
            return new JwtClaimsGuard($app->make(TokenStore::class));
        });

        Gate::policy(AssessmentDto::class, AssessmentPolicy::class);
    }
}
