<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\User;
use App\Models\Role;
use App\Models\Invoice;
use App\Observers\InvoiceObserver;
use Illuminate\Support\Facades\View; // Add this line
use App\Models\Setting; // Add this line
use Illuminate\Support\Facades\Schema;
use App\Support\Permissions;
use App\Support\Tenancy;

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
        // Share the logged-in tenant's settings with all views. Resolved lazily per request,
        // because at boot time nobody is logged in yet.
        View::composer('*', function ($view) {
            static $settings = null;
            static $forTenant = false;

            $tenantId = Tenancy::id();
            if ($settings === null || $forTenant !== $tenantId) {
                $settings = $tenantId !== null && Schema::hasTable('settings')
                    ? Setting::firstOrCreate([])
                    : new Setting();
                $forTenant = $tenantId;
            }

            $view->with('settings', $settings);
        });

        Invoice::observe(InvoiceObserver::class); // Add this line

        // The super admin only manages tenants; every shop screen is closed to them.
        Gate::before(function (User $user, string $ability) {
            if ($user->isSuperAdmin()) {
                return $ability === 'manage-tenants';
            }

            if ($ability === 'manage-tenants') {
                return false;
            }

            // Page permissions ("items.list", "items.edit", ...): admins get all,
            // supervisors and staff get what the shop allowed them (App\Support\Permissions)
            return Permissions::isPermission($ability) ? Permissions::allows($user, $ability) : null;
        });

        // Shop admins only: users and their page permissions
        Gate::define('backup-data', fn (User $user) => $user->tenant_id !== null && $user->role?->name === 'admin');

        Gate::define('manage-users', function (User $user) {
            return $user->role->name === 'admin';
        });
    }
}
