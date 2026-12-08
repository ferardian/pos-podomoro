<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Request;

class RoleMenuRegistry
{
    public const SETTING_KEY = 'role_menu_permissions';

    public static function roles(): array
    {
        return [
            ['key' => 'admin', 'label' => 'Admin / Owner', 'locked' => true],
            ['key' => 'kasir', 'label' => 'Kasir', 'locked' => false],
            ['key' => 'gudang', 'label' => 'Gudang', 'locked' => false],
            ['key' => 'sales', 'label' => 'Sales TO', 'locked' => false],
            ['key' => 'sales_canvasser', 'label' => 'Sales Canvasser', 'locked' => false],
            ['key' => 'driver', 'label' => 'Driver', 'locked' => false],
        ];
    }

    public static function menus(): array
    {
        return [
            [
                'key' => 'dashboard',
                'label' => 'Dashboard',
                'href' => '/dashboard',
                'patterns' => ['dashboard*'],
                'default_roles' => ['admin', 'kasir'],
            ],
            [
                'key' => 'pos',
                'label' => 'Kasir POS',
                'href' => '/pos',
                'patterns' => ['pos*'],
                'default_roles' => ['admin', 'kasir'],
            ],
            [
                'key' => 'warehouse-inventory',
                'label' => 'Stok Gudang & Opname',
                'href' => '/warehouse-inventory',
                'patterns' => ['warehouse-inventory*'],
                'default_roles' => ['admin', 'gudang'],
            ],
            [
                'key' => 'goods-receipts',
                'label' => 'Penerimaan Barang',
                'href' => '/goods-receipts',
                'patterns' => ['goods-receipts*', 'suppliers*'],
                'default_roles' => ['admin', 'kasir', 'gudang'],
            ],
            [
                'key' => 'stock-transfers',
                'label' => 'Mutasi & Transfer Stok',
                'href' => '/stock-transfers',
                'patterns' => ['stock-transfers*', 'locations*'],
                'default_roles' => ['admin', 'kasir', 'gudang'],
            ],
            [
                'key' => 'sales-orders',
                'label' => 'Pesanan Sales (SO)',
                'href' => '/sales-orders',
                'patterns' => ['sales-orders*'],
                'default_roles' => ['admin', 'kasir', 'gudang'],
            ],
            [
                'key' => 'sales-targets',
                'label' => 'Target Sales',
                'href' => '/sales-targets',
                'patterns' => ['sales-targets*'],
                'default_roles' => ['admin'],
            ],
            [
                'key' => 'returns',
                'label' => 'Manajemen Retur',
                'href' => '/returns',
                'patterns' => ['returns*'],
                'default_roles' => ['admin', 'kasir', 'gudang'],
            ],
            [
                'key' => 'products',
                'label' => 'Master Produk & Stok',
                'href' => '/products',
                'patterns' => ['products*', 'brands*', 'categories*', 'units*'],
                'default_roles' => ['admin'],
            ],
            [
                'key' => 'customers',
                'label' => 'Pelanggan & Piutang',
                'href' => '/customers',
                'patterns' => ['customers*', 'debts*'],
                'default_roles' => ['admin', 'kasir'],
            ],
            [
                'key' => 'cashboxes',
                'label' => 'Buku Kas & Cashbox',
                'href' => '/cashboxes',
                'patterns' => ['cashboxes*'],
                'default_roles' => ['admin', 'kasir'],
            ],
            [
                'key' => 'reports',
                'label' => 'Laporan & Omset',
                'href' => '/reports',
                'patterns' => ['reports*'],
                'default_roles' => ['admin'],
            ],
            [
                'key' => 'payrolls',
                'label' => 'Penggajian Karyawan',
                'href' => '/payrolls',
                'patterns' => ['payrolls*'],
                'default_roles' => ['admin'],
            ],
            [
                'key' => 'users',
                'label' => 'Kelola Pengguna & Staff',
                'href' => '/users',
                'patterns' => ['users*'],
                'default_roles' => ['admin'],
            ],
            [
                'key' => 'settings',
                'label' => 'Pengaturan Toko',
                'href' => '/settings',
                'patterns' => ['settings*'],
                'default_roles' => ['admin'],
            ],
            [
                'key' => 'mobile-sales',
                'label' => 'Mode Sales TO (HP)',
                'href' => '/mobile-sales',
                'patterns' => ['mobile-sales*'],
                'default_roles' => ['admin', 'sales'],
            ],
            [
                'key' => 'canvasser-pos',
                'label' => 'Sales Canvasser (POS)',
                'href' => '/canvasser',
                'patterns' => ['canvasser*'],
                'default_roles' => ['admin', 'sales_canvasser'],
            ],
            [
                'key' => 'driver-deliveries',
                'label' => 'Pengiriman Driver',
                'href' => '/driver/deliveries',
                'patterns' => ['driver*'],
                'default_roles' => ['admin', 'driver'],
            ],
        ];
    }

    public static function defaultPermissions(): array
    {
        $kasirCanProducts = Setting::get('kasir_can_access_products', '0') === '1';
        $result = [
            'admin' => array_column(static::menus(), 'key'),
            'kasir' => [],
            'gudang' => [],
            'sales' => [],
            'sales_canvasser' => [],
            'driver' => [],
        ];

        foreach (static::menus() as $menu) {
            foreach (['kasir', 'gudang', 'sales', 'sales_canvasser', 'driver'] as $role) {
                if (in_array($role, $menu['default_roles'], true)) {
                    $result[$role][] = $menu['key'];
                }
            }
            if ($menu['key'] === 'products' && $kasirCanProducts && !in_array('products', $result['kasir'], true)) {
                $result['kasir'][] = 'products';
            }
        }

        return $result;
    }

    public static function getPermissions(): array
    {
        $defaults = static::defaultPermissions();
        $raw = Setting::get(static::SETTING_KEY);
        if (!$raw) {
            return $defaults;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return $defaults;
        }

        $validKeys = array_column(static::menus(), 'key');
        $permissions = ['admin' => $validKeys];

        foreach (['kasir', 'gudang', 'sales', 'sales_canvasser', 'driver'] as $role) {
            $roleMenus = $decoded[$role] ?? $defaults[$role];
            $permissions[$role] = array_values(array_intersect($validKeys, is_array($roleMenus) ? $roleMenus : []));
        }

        return $permissions;
    }

    public static function getAllowedMenusForRole(string $role): array
    {
        $permissions = static::getPermissions();
        return $permissions[$role] ?? [];
    }

    public static function canRoleAccessMenu(string $role, string $menuKey): bool
    {
        if ($role === 'admin') {
            return true;
        }

        return in_array($menuKey, static::getAllowedMenusForRole($role), true);
    }

    public static function resolveMenuKeyFromRequest(Request $request): ?string
    {
        // Sales TO & Sales Canvasser diizinkan tambah/ubah pelanggan langsung dari halaman mobile mereka
        if ($request->user()?->role === 'sales' && !$request->isMethod('GET') && $request->is('customers*')) {
            return 'mobile-sales';
        }
        if ($request->user()?->role === 'sales_canvasser' && !$request->isMethod('GET') && $request->is('customers*')) {
            return 'canvasser-pos';
        }

        // Konfirmasi pengiriman & pembayaran oleh driver/sales termasuk hak akses menu driver-deliveries
        if ($request->is('sales-orders/*/confirm-delivery*')) {
            return 'driver-deliveries';
        }

        foreach (static::menus() as $menu) {
            foreach ($menu['patterns'] as $pattern) {
                if ($request->is($pattern)) {
                    return $menu['key'];
                }
            }
        }

        return null;
    }

    public static function getMatrix(): array
    {
        return [
            'roles' => static::roles(),
            'menus' => array_map(fn ($m) => [
                'key' => $m['key'],
                'label' => $m['label'],
                'href' => $m['href'],
            ], static::menus()),
            'permissions' => static::getPermissions(),
        ];
    }
}

