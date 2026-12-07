<?php

namespace App\Http\Middleware;

use App\Models\PriceTier;
use App\Models\SalesOrder;
use App\Models\Setting;
use App\Support\RoleMenuRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
            ],
            'user' => $request->user(),
            'settings' => fn () => Setting::getSettings(),
            'priceTiers' => fn () => PriceTier::visibleForRole($request->user()?->role),
            'allPriceTiers' => fn () => PriceTier::orderBy('sort_order')->orderBy('id')->get(['id', 'code', 'name', 'description', 'sort_order', 'visible_roles', 'is_active']),
            'allowedMenus' => fn () => $request->user() ? RoleMenuRegistry::getAllowedMenusForRole($request->user()->role) : [],
            'pendingOrdersCount' => fn () => Auth::check() ? SalesOrder::where('status', 'pending')->count() : 0,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'canvasser_invoice' => fn () => $request->session()->get('canvasser_invoice'),
            ],
        ];
    }
}
