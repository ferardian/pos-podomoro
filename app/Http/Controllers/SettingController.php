<?php

namespace App\Http\Controllers;

use App\Models\PriceTier;
use App\Models\ProductUnit;
use App\Models\ProductUnitPrice;
use App\Models\Setting;
use App\Support\RoleMenuRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class SettingController extends Controller
{
    public function index()
    {
        return Inertia::render('Settings/Index', [
            'settings' => Setting::getSettings(),
            'roleMenuMatrix' => RoleMenuRegistry::getMatrix(),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'store_name' => 'required|string|max:100',
            'store_tagline' => 'nullable|string|max:200',
            'store_address' => 'required|string|max:500',
            'store_phone' => 'required|string|max:50',
            'store_email' => 'nullable|email|max:100',
            'receipt_footer' => 'nullable|string|max:1000',
            'invoice_terms' => 'nullable|string|max:2000',
            'bank_info' => 'nullable|string|max:1000',
            'default_print_format' => 'required|in:thermal,invoice,dot_matrix',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:2048',
            'remove_logo' => 'nullable|boolean',
            'kasir_can_access_products' => 'nullable|boolean',
            'kasir_can_see_cost_price' => 'nullable|boolean',
        ]);

        if ($request->boolean('remove_logo')) {
            $oldLogo = Setting::get('store_logo');
            if ($oldLogo && str_starts_with($oldLogo, '/uploads/logo/') && file_exists(public_path(ltrim($oldLogo, '/')))) {
                @unlink(public_path(ltrim($oldLogo, '/')));
            }
            Setting::set('store_logo', null);
        } elseif ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $filename = 'logo_' . time() . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('uploads/logo');
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }
            
            $oldLogo = Setting::get('store_logo');
            if ($oldLogo && str_starts_with($oldLogo, '/uploads/logo/') && file_exists(public_path(ltrim($oldLogo, '/')))) {
                @unlink(public_path(ltrim($oldLogo, '/')));
            }
            
            $file->move($destinationPath, $filename);
            Setting::set('store_logo', '/uploads/logo/' . $filename);
        }

        foreach (['store_name', 'store_tagline', 'store_address', 'store_phone', 'store_email', 'receipt_footer', 'invoice_terms', 'bank_info', 'default_print_format'] as $key) {
            if (array_key_exists($key, $validated)) {
                Setting::set($key, $validated[$key]);
            }
        }

        Setting::set('kasir_can_access_products', $request->boolean('kasir_can_access_products') ? '1' : '0');
        Setting::set('kasir_can_see_cost_price', $request->boolean('kasir_can_see_cost_price') ? '1' : '0');

        // Sinkronkan toggle kasir_can_access_products ke role_menu_permissions jika sudah ada
        $permissions = RoleMenuRegistry::getPermissions();
        if ($request->boolean('kasir_can_access_products')) {
            if (!in_array('products', $permissions['kasir'], true)) {
                $permissions['kasir'][] = 'products';
            }
        } else {
            $permissions['kasir'] = array_values(array_filter($permissions['kasir'], fn ($k) => $k !== 'products'));
        }
        Setting::set(RoleMenuRegistry::SETTING_KEY, json_encode($permissions));

        return back()->with('success', 'Pengaturan toko, hak akses kasir, dan format cetak berhasil diperbarui.');
    }

    public function updateMenuPermissions(Request $request)
    {
        $validated = $request->validate([
            'permissions' => 'required|array',
            'permissions.kasir' => 'nullable|array',
            'permissions.gudang' => 'nullable|array',
            'permissions.sales' => 'nullable|array',
            'permissions.sales_canvasser' => 'nullable|array',
            'permissions.driver' => 'nullable|array',
        ]);

        $validMenuKeys = array_column(RoleMenuRegistry::menus(), 'key');
        $clean = ['admin' => $validMenuKeys];

        foreach (['kasir', 'gudang', 'sales', 'sales_canvasser', 'driver'] as $role) {
            $items = $validated['permissions'][$role] ?? [];
            $clean[$role] = array_values(array_intersect($validMenuKeys, is_array($items) ? $items : []));
        }

        Setting::set(RoleMenuRegistry::SETTING_KEY, json_encode($clean));
        // Sinkronkan juga legacy flag kasir_can_access_products
        Setting::set('kasir_can_access_products', in_array('products', $clean['kasir'], true) ? '1' : '0');

        return back()->with('success', 'Hak akses menu per role berhasil disimpan dan langsung aktif.');
    }

    public function resetMenuPermissions()
    {
        Setting::where('key', RoleMenuRegistry::SETTING_KEY)->delete();
        Setting::set('kasir_can_access_products', '0');

        return back()->with('success', 'Hak akses menu per role dikembalikan ke pengaturan default.');
    }

    public function storePriceTier(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'nullable|string|max:50|unique:price_tiers,code',
            'description' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'visible_roles' => 'nullable|array',
            'visible_roles.*' => 'in:admin,kasir,sales,sales_canvasser,gudang,driver',
        ]);

        $code = !empty($validated['code'])
            ? Str::slug($validated['code'], '_')
            : Str::slug($validated['name'], '_');

        while (PriceTier::where('code', $code)->exists()) {
            $code .= '_' . rand(10, 99);
        }

        $roles = array_values(array_unique(array_merge(['admin'], $validated['visible_roles'] ?? [])));

        $tier = PriceTier::create([
            'code' => $code,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'sort_order' => $validated['sort_order'] ?? ((int) PriceTier::max('sort_order') + 1),
            'visible_roles' => $roles,
            'is_active' => true,
        ]);

        // Inisialisasi harga awal untuk semua unit produk yang sudah ada
        foreach (ProductUnit::all(['id', 'price_retail']) as $unit) {
            ProductUnitPrice::firstOrCreate(
                ['product_unit_id' => $unit->id, 'price_tier_id' => $tier->id],
                ['price' => (float) ($unit->price_retail ?? 0)]
            );
        }

        return back()->with('success', "Strata harga '{$tier->name}' berhasil ditambahkan.");
    }

    public function updatePriceTier(Request $request, int $id)
    {
        $tier = PriceTier::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
            'visible_roles' => 'nullable|array',
            'visible_roles.*' => 'in:admin,kasir,sales,sales_canvasser,gudang,driver',
        ]);

        $roles = array_values(array_unique(array_merge(['admin'], $validated['visible_roles'] ?? [])));

        $tier->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'sort_order' => $validated['sort_order'] ?? $tier->sort_order,
            'is_active' => $validated['is_active'] ?? $tier->is_active,
            'visible_roles' => $roles,
        ]);

        return back()->with('success', "Strata harga '{$tier->name}' berhasil diperbarui.");
    }

    public function destroyPriceTier(int $id)
    {
        $tier = PriceTier::findOrFail($id);
        if ($tier->code === 'ecer') {
            return back()->with('error', 'Strata dasar Ecer tidak boleh dihapus.');
        }

        $tier->delete();

        return back()->with('success', "Strata harga '{$tier->name}' berhasil dihapus.");
    }
}
