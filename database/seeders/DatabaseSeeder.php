<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Customer;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Users
        $admin = User::create([
            'name' => 'Ferry (Owner / Admin)',
            'email' => 'admin@podomoromineral.com',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
            'phone' => '081234567890',
            'is_active' => true,
        ]);

        $kasir = User::create([
            'name' => 'Siti Kasir Depot',
            'email' => 'kasir@podomoromineral.com',
            'password' => Hash::make('kasir123'),
            'role' => 'kasir',
            'phone' => '081234567891',
            'is_active' => true,
        ]);

        $driver1 = User::create([
            'name' => 'Budi Santoso (Driver / Kurir Galon)',
            'email' => 'driver1@podomoromineral.com',
            'password' => Hash::make('sales123'),
            'role' => 'sales',
            'phone' => '081234567892',
            'is_active' => true,
        ]);

        $sales2 = User::create([
            'name' => 'Andi Pratama (Sales Toko & Agen)',
            'email' => 'sales@podomoromineral.com',
            'password' => Hash::make('sales123'),
            'role' => 'sales',
            'phone' => '081234567893',
            'is_active' => true,
        ]);

        $gudang = User::create([
            'name' => 'Rian (Kepala Gudang & Pengisian)',
            'email' => 'gudang@podomoromineral.com',
            'password' => Hash::make('gudang123'),
            'role' => 'gudang',
            'phone' => '081234567894',
            'is_active' => true,
        ]);

        // 2. Seed Categories
        $catGalon = Category::create(['name' => 'Air Galon 19L', 'slug' => 'air-galon-19l', 'icon' => 'Droplets']);
        $catBotol = Category::create(['name' => 'Air Kemasan Botol', 'slug' => 'air-kemasan-botol', 'icon' => 'Package']);
        $catCup = Category::create(['name' => 'Air Kemasan Gelas / Cup', 'slug' => 'air-kemasan-gelas', 'icon' => 'Coffee']);
        $catAksesoris = Category::create(['name' => 'Aksesoris & Perlengkapan', 'slug' => 'aksesoris-perlengkapan', 'icon' => 'Tool']);
        $catKupon = Category::create(['name' => 'Paket Kupon & Langganan', 'slug' => 'paket-kupon', 'icon' => 'Tag']);

        // 3. Seed Brands
        $bPodoMoro = Brand::create(['name' => 'Podo Moro Mineral', 'slug' => 'podo-moro-mineral']);
        $bAqua = Brand::create(['name' => 'Aqua Danone', 'slug' => 'aqua']);
        $bLeMinerale = Brand::create(['name' => 'Le Minerale', 'slug' => 'le-minerale']);
        $bCleo = Brand::create(['name' => 'Cleo Pure Water', 'slug' => 'cleo']);
        $bUniversal = Brand::create(['name' => 'Universal / Perlengkapan', 'slug' => 'universal']);

        // 4. Seed Customers Across All 4 Tiers
        $custRetail = Customer::create([
            'name' => 'Pelanggan Umum (Rumah Tangga)',
            'phone' => '-',
            'address' => 'Langsung di Depot / Kasir',
            'tier' => 'eceran',
            'credit_limit' => 0,
            'current_debt' => 0,
        ]);

        $custWarung = Customer::create([
            'name' => 'Warung Kelontong Bu Sri',
            'phone' => '085712349988',
            'address' => 'Jl. Kenanga No. 12, Pekalongan',
            'tier' => 'tukang',
            'credit_limit' => 2000000,
            'current_debt' => 250000,
        ]);

        $custKantor = Customer::create([
            'name' => 'PT Pekalongan Maju Sejahtera (Kantor)',
            'phone' => '081298765432',
            'address' => 'Gedung Graha Niaga Lt. 3, Pekalongan',
            'tier' => 'kontraktor',
            'credit_limit' => 10000000,
            'current_debt' => 1200000,
        ]);

        $custGrosir = Customer::create([
            'name' => 'Pangkalan & Agen Galon Berkah Abadi',
            'phone' => '081344556677',
            'address' => 'Jl. Pasar Anyar No. 45',
            'tier' => 'grosir',
            'credit_limit' => 25000000,
            'current_debt' => 3500000,
        ]);

        // 5. Seed Products & Units

        // P1: Air Galon Podo Moro 19L (Isi Ulang)
        $p1 = Product::create([
            'sku' => 'GLN-PDM-RFL-19L',
            'barcode' => '899723456001',
            'name' => 'Air Galon Podo Moro 19 Liter (Refill / Isi Ulang)',
            'category_id' => $catGalon->id,
            'brand_id' => $bPodoMoro->id,
            'min_stock' => 50,
            'stock_physical' => 350,
            'stock_booked' => 30,
            'specifications' => ['volume' => '19 Liter', 'kemasan' => 'Galon Standar', 'filtrasi' => 'Ozon dan Sinar UV Mineral', 'ph' => '7.2 - 7.6'],
            'description' => 'Air minum isi ulang higienis proses sterilisasi ozon dan sinar UV.',
        ]);
        ProductUnit::create([
            'product_id' => $p1->id,
            'unit_name' => 'Galon',
            'conversion_ratio' => 1,
            'cost_price' => 3500,
            'price_retail' => 6000,     // 1. Eceran
            'price_technician' => 5000, // 2. Warung / Reseller
            'price_contractor' => 5500, // 3. Kantor / Instansi
            'price_wholesale' => 4500,  // 4. Grosir / Pangkalan
            'is_base_unit' => true,
        ]);

        // P2: Galon Baru + Air Podo Moro 19L
        $p2 = Product::create([
            'sku' => 'GLN-PDM-NEW-19L',
            'barcode' => '899723456002',
            'name' => 'Galon Baru + Air Podo Moro 19 Liter (Set Lengkap)',
            'category_id' => $catGalon->id,
            'brand_id' => $bPodoMoro->id,
            'min_stock' => 20,
            'stock_physical' => 85,
            'stock_booked' => 5,
            'specifications' => ['material' => 'Polycarbonate / Pet Tebal', 'kapasitas' => '19 Liter', 'kondisi' => 'Galon Baru + Air'],
            'description' => 'Paket galon baru lengkap dengan air minum mineral higienis.',
        ]);
        ProductUnit::create([
            'product_id' => $p2->id,
            'unit_name' => 'Set Galon',
            'conversion_ratio' => 1,
            'cost_price' => 38000,
            'price_retail' => 52000,
            'price_technician' => 48000,
            'price_contractor' => 50000,
            'price_wholesale' => 45000,
            'is_base_unit' => true,
        ]);

        // P3: Galon Kosong 19L
        $p3 = Product::create([
            'sku' => 'GLN-KOSONG-19L',
            'barcode' => '899723456003',
            'name' => 'Galon Kosong Tebal 19 Liter (Food Grade)',
            'category_id' => $catGalon->id,
            'brand_id' => $bUniversal->id,
            'min_stock' => 20,
            'stock_physical' => 120,
            'stock_booked' => 10,
            'specifications' => ['material' => 'Pet Tebal Food Grade', 'kapasitas' => '19 Liter'],
            'description' => 'Galon kosong tebal anti pecah standar depot dan pabrik air minum.',
        ]);
        ProductUnit::create([
            'product_id' => $p3->id,
            'unit_name' => 'Pcs',
            'conversion_ratio' => 1,
            'cost_price' => 32000,
            'price_retail' => 45000,
            'price_technician' => 40000,
            'price_contractor' => 42000,
            'price_wholesale' => 38000,
            'is_base_unit' => true,
        ]);

        // P4: Air Minum Botol Podo Moro 600ml
        $p4 = Product::create([
            'sku' => 'BTL-PDM-600ML',
            'barcode' => '899723456004',
            'name' => 'Air Minum Botol Podo Moro 600ml',
            'category_id' => $catBotol->id,
            'brand_id' => $bPodoMoro->id,
            'min_stock' => 25,
            'stock_physical' => 240,
            'stock_booked' => 24,
            'specifications' => ['volume' => '600 ml', 'isi_dus' => '24 Botol'],
            'description' => 'Air minum mineral kemasan botol sedang 600ml pas untuk acara dan sehari-hari.',
        ]);
        ProductUnit::create([
            'product_id' => $p4->id,
            'unit_name' => 'Botol',
            'conversion_ratio' => 1,
            'cost_price' => 1500,
            'price_retail' => 2500,
            'price_technician' => 2100,
            'price_contractor' => 2300,
            'price_wholesale' => 1900,
            'is_base_unit' => true,
        ]);
        ProductUnit::create([
            'product_id' => $p4->id,
            'unit_name' => 'Dus (24 Botol)',
            'conversion_ratio' => 24,
            'cost_price' => 36000,
            'price_retail' => 48000,
            'price_technician' => 42000,
            'price_contractor' => 44000,
            'price_wholesale' => 39500,
            'is_base_unit' => false,
        ]);

        // P5: Air Minum Botol Podo Moro 330ml (Mini)
        $p5 = Product::create([
            'sku' => 'BTL-PDM-330ML',
            'barcode' => '899723456005',
            'name' => 'Air Minum Botol Podo Moro 330ml (Mini)',
            'category_id' => $catBotol->id,
            'brand_id' => $bPodoMoro->id,
            'min_stock' => 20,
            'stock_physical' => 192,
            'stock_booked' => 0,
            'specifications' => ['volume' => '330 ml', 'isi_dus' => '24 Botol'],
            'description' => 'Air kemasan botol mini praktis untuk seminar, rapat kantor, dan perjamuan.',
        ]);
        ProductUnit::create([
            'product_id' => $p5->id,
            'unit_name' => 'Botol',
            'conversion_ratio' => 1,
            'cost_price' => 1100,
            'price_retail' => 2000,
            'price_technician' => 1600,
            'price_contractor' => 1800,
            'price_wholesale' => 1400,
            'is_base_unit' => true,
        ]);
        ProductUnit::create([
            'product_id' => $p5->id,
            'unit_name' => 'Dus (24 Botol)',
            'conversion_ratio' => 24,
            'cost_price' => 26000,
            'price_retail' => 38000,
            'price_technician' => 33000,
            'price_contractor' => 35000,
            'price_wholesale' => 30000,
            'is_base_unit' => false,
        ]);

        // P6: Air Minum Cup Gelas Podo Moro 220ml
        $p6 = Product::create([
            'sku' => 'CUP-PDM-220ML',
            'barcode' => '899723456006',
            'name' => 'Air Minum Cup Gelas Podo Moro 220ml',
            'category_id' => $catCup->id,
            'brand_id' => $bPodoMoro->id,
            'min_stock' => 30,
            'stock_physical' => 384,
            'stock_booked' => 48,
            'specifications' => ['volume' => '220 ml', 'isi_dus' => '48 Cup / Gelas'],
            'description' => 'Air mineral kemasan gelas cup higienis untuk hajatan dan konsumsi massal.',
        ]);
        ProductUnit::create([
            'product_id' => $p6->id,
            'unit_name' => 'Gelas',
            'conversion_ratio' => 1,
            'cost_price' => 350,
            'price_retail' => 800,
            'price_technician' => 600,
            'price_contractor' => 700,
            'price_wholesale' => 500,
            'is_base_unit' => true,
        ]);
        ProductUnit::create([
            'product_id' => $p6->id,
            'unit_name' => 'Dus (48 Gelas)',
            'conversion_ratio' => 48,
            'cost_price' => 16500,
            'price_retail' => 24000,
            'price_technician' => 20500,
            'price_contractor' => 22000,
            'price_wholesale' => 19000,
            'is_base_unit' => false,
        ]);

        // P7: Pompa Galon Elektrik USB Rechargeable
        $p7 = Product::create([
            'sku' => 'PMP-GLN-ELK-USB',
            'barcode' => '899723456007',
            'name' => 'Pompa Galon Elektrik Otomatis USB Rechargeable',
            'category_id' => $catAksesoris->id,
            'brand_id' => $bUniversal->id,
            'min_stock' => 10,
            'stock_physical' => 45,
            'stock_booked' => 2,
            'specifications' => ['daya' => '4 Watt', 'baterai' => '1200 mAh USB', 'material' => 'Stainless Steel 304 + Silikon Food Grade'],
            'description' => 'Pompa air galon elektrik otomatis tinggal pencet, baterai cas micro USB.',
        ]);
        ProductUnit::create([
            'product_id' => $p7->id,
            'unit_name' => 'Unit',
            'conversion_ratio' => 1,
            'cost_price' => 24000,
            'price_retail' => 38000,
            'price_technician' => 32000,
            'price_contractor' => 34000,
            'price_wholesale' => 29000,
            'is_base_unit' => true,
        ]);

        // P8: Tutup Galon Higienis Podo Moro
        $p8 = Product::create([
            'sku' => 'ACC-TTP-GLN-PDM',
            'barcode' => '899723456008',
            'name' => 'Tutup Galon Higienis Biru Podo Moro (Anti Bocor)',
            'category_id' => $catAksesoris->id,
            'brand_id' => $bPodoMoro->id,
            'min_stock' => 500,
            'stock_physical' => 1500,
            'stock_booked' => 100,
            'specifications' => ['material' => 'Plastik PE Tebal', 'warna' => 'Biru', 'fitur' => 'Tutup segel kedap udara'],
            'description' => 'Tutup galon lentur tidak mudah sobek, rapat dan kedap udara.',
        ]);
        ProductUnit::create([
            'product_id' => $p8->id,
            'unit_name' => 'Pcs',
            'conversion_ratio' => 1,
            'cost_price' => 150,
            'price_retail' => 500,
            'price_technician' => 350,
            'price_contractor' => 400,
            'price_wholesale' => 250,
            'is_base_unit' => true,
        ]);
        ProductUnit::create([
            'product_id' => $p8->id,
            'unit_name' => 'Pack (100 Pcs)',
            'conversion_ratio' => 100,
            'cost_price' => 15000,
            'price_retail' => 28000,
            'price_technician' => 22000,
            'price_contractor' => 25000,
            'price_wholesale' => 18500,
            'is_base_unit' => false,
        ]);

        // P9: Tisu Pembersih Galon Antiseptik
        $p9 = Product::create([
            'sku' => 'ACC-TISU-GLN-100',
            'barcode' => '899723456009',
            'name' => 'Tisu Pembersih Mulut Galon Antiseptik (Alkohol 70%)',
            'category_id' => $catAksesoris->id,
            'brand_id' => $bUniversal->id,
            'min_stock' => 200,
            'stock_physical' => 800,
            'stock_booked' => 50,
            'specifications' => ['isi' => 'Alkohol 70%', 'standar' => 'Kemenkes RI Food Grade'],
            'description' => 'Tisu basah alkohol pembersih leher dan mulut galon sebelum dipasang ke dispenser.',
        ]);
        ProductUnit::create([
            'product_id' => $p9->id,
            'unit_name' => 'Sachet',
            'conversion_ratio' => 1,
            'cost_price' => 60,
            'price_retail' => 250,
            'price_technician' => 150,
            'price_contractor' => 200,
            'price_wholesale' => 100,
            'is_base_unit' => true,
        ]);
        ProductUnit::create([
            'product_id' => $p9->id,
            'unit_name' => 'Pack (100 Sachet)',
            'conversion_ratio' => 100,
            'cost_price' => 6000,
            'price_retail' => 15000,
            'price_technician' => 11000,
            'price_contractor' => 12500,
            'price_wholesale' => 9000,
            'is_base_unit' => false,
        ]);

        // P10: Kupon Refill Galon Podo Moro (Buku 10 Lembar)
        $p10 = Product::create([
            'sku' => 'KPN-PDM-RFL-10',
            'barcode' => '899723456010',
            'name' => 'Buku Kupon Berlangganan Galon Podo Moro (10 Lembar Refill)',
            'category_id' => $catKupon->id,
            'brand_id' => $bPodoMoro->id,
            'min_stock' => 15,
            'stock_physical' => 60,
            'stock_booked' => 5,
            'specifications' => ['isi' => '10 Tiket / Kupon Refill', 'masa_berlaku' => '6 Bulan'],
            'description' => 'Paket kupon hemat pesan antar isi ulang galon 10x bebas ongkir.',
        ]);
        ProductUnit::create([
            'product_id' => $p10->id,
            'unit_name' => 'Buku',
            'conversion_ratio' => 1,
            'cost_price' => 35000,
            'price_retail' => 55000,
            'price_technician' => 48000,
            'price_contractor' => 50000,
            'price_wholesale' => 45000,
            'is_base_unit' => true,
        ]);

        // 6. Seed Sample Sales Order (Pesanan Antar Galon)
        $so1 = SalesOrder::create([
            'so_number' => 'SO-' . date('Ymd') . '-0001',
            'sales_id' => $driver1->id,
            'customer_id' => $custKantor->id,
            'order_date' => now()->toDateString(),
            'delivery_date' => now()->addDays(1)->toDateString(),
            'total_amount' => 153000,
            'payment_type' => 'tempo',
            'status' => 'pending',
            'notes' => 'Pesanan rutin kantor PT Pekalongan Maju Sejahtera, minta dikirim pagi jam 09.00',
        ]);

        $uGalonRefill = ProductUnit::where('product_id', $p1->id)->where('is_base_unit', true)->first();
        $uDusBotol = ProductUnit::where('product_id', $p4->id)->where('unit_name', 'Dus (24 Botol)')->first();
        $uDusCup = ProductUnit::where('product_id', $p6->id)->where('unit_name', 'Dus (48 Gelas)')->first();

        SalesOrderItem::create([
            'sales_order_id' => $so1->id,
            'product_id' => $p1->id,
            'product_unit_id' => $uGalonRefill->id,
            'qty' => 10,
            'unit_price' => $uGalonRefill->price_contractor,
            'subtotal' => 10 * $uGalonRefill->price_contractor,
        ]);

        SalesOrderItem::create([
            'sales_order_id' => $so1->id,
            'product_id' => $p4->id,
            'product_unit_id' => $uDusBotol->id,
            'qty' => 1,
            'unit_price' => $uDusBotol->price_contractor,
            'subtotal' => 1 * $uDusBotol->price_contractor,
        ]);

        SalesOrderItem::create([
            'sales_order_id' => $so1->id,
            'product_id' => $p6->id,
            'product_unit_id' => $uDusCup->id,
            'qty' => 2,
            'unit_price' => $uDusCup->price_contractor,
            'subtotal' => 2 * $uDusCup->price_contractor,
        ]);
    }
}
