<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps each logged-in user inside a working tenant.
 *
 * - Shop users whose tenant is suspended or expired are logged out.
 * - The super admin has no shop data, so plain page visits go to the tenant list.
 */
class EnsureTenantIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('guide')) {
            return $next($request);
        }

        $user = Auth::user();

        if (! $user) {
            return $next($request);
        }

        if ($user->isSuperAdmin()) {
            if ($request->isMethod('GET') && ! $request->routeIs('tenants.*', 'profile', 'logout')
                && ! $request->is('livewire/*')) {
                return redirect()->route('tenants.index');
            }

            return $next($request);
        }

        $tenant = $user->tenant;

        if (! $tenant || ! $tenant->isActive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = $tenant && $tenant->status === 'active'
                ? __('Your subscription has expired. Please contact us to renew.')
                : __('Your account is not active. Please contact us.');

            return redirect()->route('login')->with('status', $message);
        }

        return $next($request);
    }
}
