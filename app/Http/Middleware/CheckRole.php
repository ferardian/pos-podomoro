<?php

namespace App\Http\Middleware;

use App\Support\RoleMenuRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string ...$roles
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        // Admin has access to everything
        if ($user->role === 'admin') {
            return $next($request);
        }

        // Dynamic role-based menu permission check
        $menuKey = RoleMenuRegistry::resolveMenuKeyFromRequest($request);
        if ($menuKey !== null) {
            if (RoleMenuRegistry::canRoleAccessMenu($user->role, $menuKey)) {
                return $next($request);
            }

            return $this->redirectUnauthorized($user->role);
        }

        // Fallback to static route roles if route is not mapped to a menu
        if (in_array($user->role, $roles)) {
            return $next($request);
        }

        return $this->redirectUnauthorized($user->role);
    }

    private function redirectUnauthorized(string $role): Response
    {
        $allowed = RoleMenuRegistry::getAllowedMenusForRole($role);
        $menusByKey = collect(RoleMenuRegistry::menus())->keyBy('key');

        $preferredOrder = match ($role) {
            'sales' => ['mobile-sales', 'sales-orders', 'dashboard'],
            'sales_canvasser' => ['canvasser-pos', 'sales-orders', 'dashboard'],
            'driver' => ['driver-deliveries', 'sales-orders', 'dashboard'],
            'gudang' => ['warehouse-inventory', 'sales-orders', 'goods-receipts', 'dashboard'],
            'kasir' => ['pos', 'dashboard', 'sales-orders'],
            default => ['dashboard'],
        };

        foreach (array_merge($preferredOrder, $allowed) as $key) {
            if (in_array($key, $allowed, true) && $menusByKey->has($key)) {
                return redirect($menusByKey->get($key)['href'])
                    ->with('error', 'Akses ditolak: Anda tidak memiliki izin untuk membuka halaman tersebut.');
            }
        }

        abort(403, 'Akses ditolak: Anda tidak memiliki izin untuk mengakses halaman ini.');
    }
}
