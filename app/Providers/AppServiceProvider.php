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

            return $ability === 'manage-tenants' ? false : null;
        });

        Gate::define('manage-users', function (User $user) {
            return $user->role->name === 'admin';
        });

        Gate::define('manage-invoices', function (User $user) {
            return $user->role->name === 'admin' || $user->role->name === 'staff';
        });

        Gate::define('manage-items', function (User $user) {
            return $user->role->name === 'admin' || $user->role->name === 'supervisor';
        });

        Gate::define('manage-units', function (User $user) {
            return $user->role->name === 'admin' || $user->role->name === 'supervisor';
        });

        Gate::define('manage-deliveries', function (User $user) {
            return $user->role->name === 'admin' || $user->role->name === 'supervisor';
        });

        Gate::define('manage-settings', function (User $user) {
            return ($user->role->name === 'admin' ||  $user->role->name === 'staff');
        });

        Gate::define('view-logs', function (User $user) {
            return $user->role->name === 'admin' || $user->role->name === 'supervisor';
        });

        Gate::define('manage-expenses', function (User $user) {
            return $user->role->name === 'admin';
        });

        Gate::define('view-reports', function (User $user) {
            return $user->role->name === 'admin';
        });
         Gate::define('view-top-sell', function (User $user) {
            return $user->role->name === 'admin' || $user->role->name === 'staff';
        });

        Gate::define('manage-owners', function (User $user) {
            return $user->role->name === 'admin';
        });

        Gate::define('manage-shops', function (User $user) {
            return $user->role->name === 'admin';
        });

        Gate::define('manage-townships', function (User $user) {
            return $user->role->name === 'admin' || $user->role->name === 'supervisor';
        });

        Gate::define('manage-payment-types', function (User $user) {
            return $user->role->name === 'admin' || $user->role->name === 'supervisor';
        });

        Gate::define('manage-buyers', function (User $user) {
            return $user->role->name === 'admin' || $user->role->name === 'supervisor';
        });
        Gate::define('reports.townships', function (User $user) {
            return $user->role->name === 'admin';
        });


                Gate::define('manage-categories', function (User $user) {
            return $user->role->name === 'admin';
        });


          Gate::define('manage-item_unit_prices', function (User $user) {
            return $user->role->name === 'admin';
        });


    }
}
