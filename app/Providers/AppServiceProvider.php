<?php

namespace App\Providers;

use App\Models\Shipment;
use App\Policies\ShipmentPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Sanctum 4 does not auto-load its migrations; the personal_access_tokens table
        // is created by our own users migration (2026_01_01_000001_create_users_table).
    }

    public function boot(): void
    {
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https'); // avoid mixed-content asset URLs behind a TLS proxy
        }

        Gate::policy(Shipment::class, ShipmentPolicy::class);
        Paginator::defaultView('vendor.pagination.cargo');
        Paginator::defaultSimpleView('vendor.pagination.cargo');
    }
}
