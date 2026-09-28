<script setup>
import { ref, computed } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import { 
    Boxes, Package, Search, Filter, RefreshCw, 
    Download, AlertTriangle, AlertCircle, CheckCircle2, 
    Layers, Clock, ArrowUpDown, History, Plus, 
    Minus, ArrowUpRight, ArrowDownRight, Barcode,
    Check, X, FileSpreadsheet, ChevronRight, Warehouse
} from 'lucide-vue-next';

const props = defineProps({
    products: {
        type: Array,
        default: () => []
    },
    categories: {
        type: Array,
        default: () => []
    },
    brands: {
        type: Array,
        default: () => []
    },
    locations: {
        type: Array,
        default: () => []
    },
    stats: {
        type: Object,
        default: () => ({})
    },
    recentAdjustments: {
        type: Array,
        default: () => []
    },
    user: {
        type: Object,
        default: () => ({})
    }
});

// Navigation / Tabs
const activeTab = ref('inventory'); // 'inventory' | 'history'

// Filters & Search
const searchQuery = ref('');
const selectedCategory = ref('all');
const selectedBrand = ref('all');
const stockStatusFilter = ref('all'); // 'all' | 'available' | 'low' | 'empty'

// Filtered Products
const filteredProducts = computed(() => {
    return props.products.filter(product => {
        // Search query (name, sku, barcode)
        if (searchQuery.value.trim()) {
            const q = searchQuery.value.toLowerCase().trim();
            const matchName = product.name?.toLowerCase().includes(q);
            const matchSku = product.sku?.toLowerCase().includes(q);
            const matchBarcode = product.barcode?.toLowerCase().includes(q);
            const matchBrand = product.brand?.name?.toLowerCase().includes(q);
            if (!matchName && !matchSku && !matchBarcode && !matchBrand) {
                return false;
            }
        }

        // Category filter
        if (selectedCategory.value !== 'all' && product.category_id != selectedCategory.value) {
            return false;
        }

        // Brand filter
        if (selectedBrand.value !== 'all' && product.brand_id != selectedBrand.value) {
            return false;
        }

        // Stock status filter
        const avail = Number(product.stock_available) || 0;
        const minStock = Number(product.min_stock) || 0;

        if (stockStatusFilter.value === 'empty' && avail > 0) {
            return false;
        }
        if (stockStatusFilter.value === 'low' && (avail <= 0 || avail > minStock)) {
            return false;
        }
        if (stockStatusFilter.value === 'available' && avail <= minStock) {
            return false;
        }

        return true;
    });
});

// Modal State & Stock Adjustment Form
const isModalOpen = ref(false);
const selectedProduct = ref(null);

const adjustForm = useForm({
    type: 'adjustment', // 'adjustment' | 'in' | 'out'
    qty: '',
    reason_preset: 'Opname Rutin Fisik',
    reason_note: '',
    location_id: '',
});

const openAdjustModal = (product) => {
    selectedProduct.value = product;
    const defaultLoc = props.locations.find(l => l.is_default) || props.locations[0];
    
    adjustForm.reset();
    adjustForm.type = 'adjustment';
    adjustForm.qty = product.stock_physical; // Default to current physical stock for convenient count adjustment
    adjustForm.reason_preset = 'Opname Rutin Fisik';
    adjustForm.reason_note = '';
    adjustForm.location_id = defaultLoc ? defaultLoc.id : '';
    
    isModalOpen.value = true;
};

const closeModal = () => {
    isModalOpen.value = false;
    selectedProduct.value = null;
    adjustForm.reset();
};

// Live Stock Calculation Preview in Modal
const previewNewPhysicalStock = computed(() => {
    if (!selectedProduct.value) return 0;
    const current = Number(selectedProduct.value.stock_physical) || 0;
    const inputVal = Number(adjustForm.qty) || 0;

    if (adjustForm.type === 'adjustment') {
        return Math.max(0, inputVal);
    } else if (adjustForm.type === 'in') {
        return current + inputVal;
    } else if (adjustForm.type === 'out') {
        return Math.max(0, current - inputVal);
    }
    return current;
});

const previewDifference = computed(() => {
    if (!selectedProduct.value) return 0;
    const current = Number(selectedProduct.value.stock_physical) || 0;
    return previewNewPhysicalStock.value - current;
});

const previewNewAvailableStock = computed(() => {
    if (!selectedProduct.value) return 0;
    const booked = Number(selectedProduct.value.stock_booked) || 0;
    return Math.max(0, previewNewPhysicalStock.value - booked);
});

const submitAdjustment = () => {
    if (!selectedProduct.value) return;

    let fullReason = adjustForm.reason_preset;
    if (adjustForm.reason_note.trim()) {
        fullReason += `: ${adjustForm.reason_note.trim()}`;
    }

    adjustForm.transform((data) => ({
        type: data.type,
        qty: Number(data.qty),
        reason: fullReason,
        location_id: data.location_id || null,
    })).post(`/warehouse-inventory/${selectedProduct.value.id}/adjust-stock`, {
        preserveScroll: true,
        onSuccess: () => {
            closeModal();
        },
    });
};

// Helper formatters
const getBaseUnit = (product) => {
    if (!product.units || !product.units.length) return 'Pcs';
    const base = product.units.find(u => u.is_base_unit);
    return base ? base.unit_name : product.units[0].unit_name;
};

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    const d = new Date(dateStr);
    return d.toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};
</script>

<template>
    <Head title="Stok Gudang & Opname" />

    <MainLayout>
        <div class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl mx-auto">
            
            <!-- Top Header & Actions -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-5 sm:p-6 rounded-2xl border border-slate-200 shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center shrink-0 border border-amber-500/20">
                        <Boxes class="w-6 h-6" />
                    </div>
                    <div>
                        <div class="flex items-center gap-2.5">
                            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Stok Gudang & Opname</h1>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Akses Bebas Harga (Fisik)
                            </span>
                        </div>
                        <p class="text-sm text-slate-500 mt-1">
                            Pusat kendali ketersediaan barang real-time: pantau stok fisik, alokasi pesanan (Booked SO), sisa barang siap jual, serta penyesuaian opname rak.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    <a 
                        href="/warehouse-inventory/export-excel" 
                        target="_blank"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white text-sm font-semibold shadow-xs transition cursor-pointer"
                    >
                        <FileSpreadsheet class="w-4 h-4" />
                        <span>Unduh Lembar Opname</span>
                    </a>
                </div>
            </div>

            <!-- Stats Overview Cards -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4">
                <!-- Total SKU -->
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                    <div class="flex items-center justify-between text-slate-500 mb-1.5">
                        <span class="text-xs font-semibold uppercase tracking-wider">Total Item SKU</span>
                        <Package class="w-4 h-4 text-slate-400" />
                    </div>
                    <div class="text-2xl font-black text-slate-800">
                        {{ (stats.total_sku || 0).toLocaleString('id-ID') }}
                    </div>
                    <span class="text-[11px] text-slate-400">Barang terdaftar</span>
                </div>

                <!-- Total Fisik -->
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                    <div class="flex items-center justify-between text-slate-500 mb-1.5">
                        <span class="text-xs font-semibold uppercase tracking-wider">Stok Fisik</span>
                        <Warehouse class="w-4 h-4 text-sky-500" />
                    </div>
                    <div class="text-2xl font-black text-sky-700">
                        {{ (stats.total_physical_stock || 0).toLocaleString('id-ID') }}
                    </div>
                    <span class="text-[11px] text-slate-400">Total riil di gudang/toko</span>
                </div>

                <!-- Booked SO -->
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                    <div class="flex items-center justify-between text-slate-500 mb-1.5">
                        <span class="text-xs font-semibold uppercase tracking-wider">Booked SO</span>
                        <Clock class="w-4 h-4 text-amber-500" />
                    </div>
                    <div class="text-2xl font-black text-amber-600">
                        {{ (stats.total_booked_stock || 0).toLocaleString('id-ID') }}
                    </div>
                    <span class="text-[11px] text-slate-400">Tertahan di order sales</span>
                </div>

                <!-- Sisa Tersedia -->
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                    <div class="flex items-center justify-between text-slate-500 mb-1.5">
                        <span class="text-xs font-semibold uppercase tracking-wider">Sisa Tersedia</span>
                        <CheckCircle2 class="w-4 h-4 text-emerald-500" />
                    </div>
                    <div class="text-2xl font-black text-emerald-600">
                        {{ (stats.total_available_stock || 0).toLocaleString('id-ID') }}
                    </div>
                    <span class="text-[11px] text-slate-400">Bebas dijual / kirim</span>
                </div>

                <!-- Menipis -->
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                    <div class="flex items-center justify-between text-slate-500 mb-1.5">
                        <span class="text-xs font-semibold uppercase tracking-wider">Stok Kritis</span>
                        <AlertTriangle class="w-4 h-4 text-amber-500" />
                    </div>
                    <div class="text-2xl font-black text-amber-600">
                        {{ (stats.low_stock_count || 0).toLocaleString('id-ID') }}
                    </div>
                    <span class="text-[11px] text-slate-400">&le; batas minimum stok</span>
                </div>

                <!-- Habis -->
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs">
                    <div class="flex items-center justify-between text-slate-500 mb-1.5">
                        <span class="text-xs font-semibold uppercase tracking-wider">Stok Habis</span>
                        <AlertCircle class="w-4 h-4 text-rose-500" />
                    </div>
                    <div class="text-2xl font-black text-rose-600">
                        {{ (stats.out_of_stock_count || 0).toLocaleString('id-ID') }}
                    </div>
                    <span class="text-[11px] text-slate-400">Kosong (0 unit)</span>
                </div>
            </div>

            <!-- Tab Switcher -->
            <div class="flex border-b border-slate-200 gap-6">
                <button
                    type="button"
                    @click="activeTab = 'inventory'"
                    :class="[
                        'pb-3 text-sm font-bold flex items-center gap-2 border-b-2 transition cursor-pointer',
                        activeTab === 'inventory'
                            ? 'border-amber-500 text-amber-600'
                            : 'border-transparent text-slate-500 hover:text-slate-800'
                    ]"
                >
                    <Boxes class="w-4 h-4" />
                    <span>Daftar Stok Fisik Gudang</span>
                    <span class="px-2 py-0.5 rounded-full text-xs bg-slate-100 text-slate-600 font-semibold">
                        {{ filteredProducts.length }}
                    </span>
                </button>

                <button
                    type="button"
                    @click="activeTab = 'history'"
                    :class="[
                        'pb-3 text-sm font-bold flex items-center gap-2 border-b-2 transition cursor-pointer',
                        activeTab === 'history'
                            ? 'border-amber-500 text-amber-600'
                            : 'border-transparent text-slate-500 hover:text-slate-800'
                    ]"
                >
                    <History class="w-4 h-4" />
                    <span>Riwayat Penyesuaian & Opname</span>
                    <span class="px-2 py-0.5 rounded-full text-xs bg-slate-100 text-slate-600 font-semibold">
                        {{ recentAdjustments.length }}
                    </span>
                </button>
            </div>

            <!-- TAB 1: INVENTORY LIST & AUDIT -->
            <div v-if="activeTab === 'inventory'" class="space-y-4">
                
                <!-- Filter Bar -->
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs flex flex-col md:flex-row gap-3 items-center justify-between">
                    <div class="flex-1 w-full flex flex-col sm:flex-row gap-3">
                        <!-- Search input -->
                        <div class="relative flex-1">
                            <Search class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Cari nama barang, barcode, SKU, merk..."
                                class="w-full pl-9 pr-4 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-hidden focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition"
                            />
                            <button 
                                v-if="searchQuery" 
                                @click="searchQuery = ''"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                            >
                                <X class="w-4 h-4" />
                            </button>
                        </div>

                        <!-- Category Filter -->
                        <div class="w-full sm:w-44">
                            <select
                                v-model="selectedCategory"
                                class="w-full py-2 px-3 text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-hidden focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition cursor-pointer"
                            >
                                <option value="all">Semua Kategori</option>
                                <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                    {{ cat.name }}
                                </option>
                            </select>
                        </div>

                        <!-- Brand Filter -->
                        <div class="w-full sm:w-40">
                            <select
                                v-model="selectedBrand"
                                class="w-full py-2 px-3 text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-hidden focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition cursor-pointer"
                            >
                                <option value="all">Semua Merk</option>
                                <option v-for="b in brands" :key="b.id" :value="b.id">
                                    {{ b.name }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- Stock Status Pills -->
                    <div class="flex items-center gap-1.5 w-full md:w-auto overflow-x-auto pb-1 md:pb-0">
                        <button
                            type="button"
                            @click="stockStatusFilter = 'all'"
                            :class="[
                                'px-3 py-1.5 text-xs font-bold rounded-lg transition whitespace-nowrap cursor-pointer',
                                stockStatusFilter === 'all'
                                    ? 'bg-slate-900 text-white'
                                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                            ]"
                        >
                            Semua
                        </button>
                        <button
                            type="button"
                            @click="stockStatusFilter = 'available'"
                            :class="[
                                'px-3 py-1.5 text-xs font-bold rounded-lg transition whitespace-nowrap cursor-pointer',
                                stockStatusFilter === 'available'
                                    ? 'bg-emerald-600 text-white'
                                    : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100'
                            ]"
                        >
                            Stok Aman
                        </button>
                        <button
                            type="button"
                            @click="stockStatusFilter = 'low'"
                            :class="[
                                'px-3 py-1.5 text-xs font-bold rounded-lg transition whitespace-nowrap cursor-pointer',
                                stockStatusFilter === 'low'
                                    ? 'bg-amber-500 text-white'
                                    : 'bg-amber-50 text-amber-700 hover:bg-amber-100'
                            ]"
                        >
                            Kritis (&le; Min)
                        </button>
                        <button
                            type="button"
                            @click="stockStatusFilter = 'empty'"
                            :class="[
                                'px-3 py-1.5 text-xs font-bold rounded-lg transition whitespace-nowrap cursor-pointer',
                                stockStatusFilter === 'empty'
                                    ? 'bg-rose-600 text-white'
                                    : 'bg-rose-50 text-rose-700 hover:bg-rose-100'
                            ]"
                        >
                            Habis (0)
                        </button>
                    </div>
                </div>

                <!-- Products Table -->
                <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-bold text-xs uppercase tracking-wider">
                                    <th class="py-3.5 px-4 text-center w-12">No</th>
                                    <th class="py-3.5 px-4">Kode SKU & Barcode</th>
                                    <th class="py-3.5 px-4">Nama Barang & Merk</th>
                                    <th class="py-3.5 px-4">Kategori</th>
                                    <th class="py-3.5 px-4 text-center bg-sky-50/40 text-sky-900">Stok Fisik</th>
                                    <th class="py-3.5 px-4 text-center bg-amber-50/40 text-amber-900">Booked SO</th>
                                    <th class="py-3.5 px-4 text-center bg-emerald-50/40 text-emerald-900">Sisa Tersedia</th>
                                    <th class="py-3.5 px-4 text-center">Status</th>
                                    <th class="py-3.5 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr 
                                    v-for="(product, idx) in filteredProducts" 
                                    :key="product.id"
                                    class="hover:bg-slate-50/70 transition"
                                >
                                    <!-- No -->
                                    <td class="py-3.5 px-4 text-center text-xs text-slate-400 font-medium">
                                        {{ idx + 1 }}
                                    </td>

                                    <!-- SKU & Barcode -->
                                    <td class="py-3.5 px-4">
                                        <div class="font-mono text-xs font-bold text-slate-900">
                                            {{ product.sku }}
                                        </div>
                                        <div v-if="product.barcode" class="inline-flex items-center gap-1 text-[11px] text-slate-500 font-mono mt-0.5">
                                            <Barcode class="w-3.5 h-3.5 text-slate-400" />
                                            <span>{{ product.barcode }}</span>
                                        </div>
                                        <div v-else class="text-[11px] text-slate-300">
                                            Tanpa barcode
                                        </div>
                                    </td>

                                    <!-- Product Name & Brand -->
                                    <td class="py-3.5 px-4">
                                        <div class="font-bold text-slate-800 leading-snug">
                                            {{ product.name }}
                                        </div>
                                        <div class="flex items-center gap-2 mt-0.5 text-xs text-slate-500">
                                            <span v-if="product.brand" class="font-medium text-amber-700 bg-amber-50 px-1.5 py-0.2 rounded border border-amber-200/60">
                                                {{ product.brand.name }}
                                            </span>
                                            <span class="text-slate-400">Satuan: <strong class="text-slate-600 font-semibold">{{ getBaseUnit(product) }}</strong></span>
                                        </div>
                                    </td>

                                    <!-- Category -->
                                    <td class="py-3.5 px-4 text-xs font-medium text-slate-600">
                                        {{ product.category?.name || '-' }}
                                    </td>

                                    <!-- Stok Fisik -->
                                    <td class="py-3.5 px-4 text-center bg-sky-50/20">
                                        <div class="inline-flex items-center px-2.5 py-1 rounded-lg bg-sky-50 text-sky-900 border border-sky-200/80 font-black text-sm">
                                            {{ Number(product.stock_physical) || 0 }}
                                            <span class="text-[10px] font-normal text-sky-600 ml-1">{{ getBaseUnit(product) }}</span>
                                        </div>
                                    </td>

                                    <!-- Booked SO -->
                                    <td class="py-3.5 px-4 text-center bg-amber-50/20">
                                        <div 
                                            :class="[
                                                'inline-flex items-center px-2.5 py-1 rounded-lg font-bold text-sm',
                                                (Number(product.stock_booked) || 0) > 0
                                                    ? 'bg-amber-100 text-amber-800 border border-amber-200'
                                                    : 'text-slate-400'
                                            ]"
                                        >
                                            {{ Number(product.stock_booked) || 0 }}
                                            <span v-if="(Number(product.stock_booked) || 0) > 0" class="text-[10px] font-normal text-amber-700 ml-1">{{ getBaseUnit(product) }}</span>
                                        </div>
                                    </td>

                                    <!-- Sisa Tersedia -->
                                    <td class="py-3.5 px-4 text-center bg-emerald-50/20">
                                        <div 
                                            :class="[
                                                'inline-flex items-center px-2.5 py-1 rounded-lg font-black text-sm border',
                                                (Number(product.stock_available) || 0) <= 0
                                                    ? 'bg-rose-50 text-rose-700 border-rose-200'
                                                    : (Number(product.stock_available) || 0) <= (Number(product.min_stock) || 0)
                                                        ? 'bg-amber-50 text-amber-800 border-amber-200'
                                                        : 'bg-emerald-50 text-emerald-800 border-emerald-200'
                                            ]"
                                        >
                                            {{ Number(product.stock_available) || 0 }}
                                            <span class="text-[10px] font-normal ml-1">{{ getBaseUnit(product) }}</span>
                                        </div>
                                    </td>

                                    <!-- Status Badge -->
                                    <td class="py-3.5 px-4 text-center">
                                        <span 
                                            v-if="(Number(product.stock_available) || 0) <= 0"
                                            class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-700"
                                        >
                                            Habis
                                        </span>
                                        <span 
                                            v-else-if="(Number(product.stock_available) || 0) <= (Number(product.min_stock) || 0)"
                                            class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800"
                                        >
                                            Menipis
                                        </span>
                                        <span 
                                            v-else
                                            class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800"
                                        >
                                            Aman
                                        </span>
                                    </td>

                                    <!-- Action: Stock Adjustment / Opname -->
                                    <td class="py-3.5 px-4 text-right">
                                        <button
                                            type="button"
                                            @click="openAdjustModal(product)"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 active:scale-95 text-white font-bold text-xs shadow-xs transition cursor-pointer"
                                        >
                                            <RefreshCw class="w-3.5 h-3.5" />
                                            <span>Opname / Sesuaikan</span>
                                        </button>
                                    </td>
                                </tr>

                                <tr v-if="filteredProducts.length === 0">
                                    <td colspan="9" class="py-12 text-center text-slate-400">
                                        <Package class="w-10 h-10 mx-auto text-slate-300 mb-2" />
                                        <p class="font-medium text-slate-600">Tidak ada produk ditemukan</p>
                                        <p class="text-xs text-slate-400">Coba ubah kata kunci pencarian atau bersihkan filter.</p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

            <!-- TAB 2: RECENT ADJUSTMENTS AUDIT LOG -->
            <div v-if="activeTab === 'history'" class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-200 flex items-center justify-between bg-slate-50/50">
                    <div>
                        <h2 class="font-bold text-slate-800 text-base">Riwayat 30 Penyesuaian Stok Terakhir</h2>
                        <p class="text-xs text-slate-500">Mencatat seluruh aktivitas hitung fisik opname, barang rusak/hilang, maupun barang masuk.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold text-xs uppercase tracking-wider">
                                <th class="py-3.5 px-4 w-12 text-center">No</th>
                                <th class="py-3.5 px-4">Waktu</th>
                                <th class="py-3.5 px-4">Nama Barang & SKU</th>
                                <th class="py-3.5 px-4 text-center">Tipe Aksi</th>
                                <th class="py-3.5 px-4 text-center">Perubahan Qty</th>
                                <th class="py-3.5 px-4">Lokasi Rak</th>
                                <th class="py-3.5 px-4">Petugas Gudang</th>
                                <th class="py-3.5 px-4">Alasan & Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr 
                                v-for="(adj, idx) in recentAdjustments" 
                                :key="adj.id"
                                class="hover:bg-slate-50/70 transition"
                            >
                                <td class="py-3.5 px-4 text-center text-xs text-slate-400">{{ idx + 1 }}</td>
                                <td class="py-3.5 px-4 text-xs text-slate-600 whitespace-nowrap">
                                    {{ formatDate(adj.created_at) }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-900">{{ adj.product?.name || '-' }}</div>
                                    <div class="font-mono text-xs text-slate-500">{{ adj.product?.sku }}</div>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span 
                                        v-if="adj.type === 'adjustment'" 
                                        class="px-2 py-0.5 rounded-full text-xs font-semibold bg-sky-100 text-sky-800"
                                    >
                                        Hitung Fisik
                                    </span>
                                    <span 
                                        v-else-if="adj.type === 'in'" 
                                        class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800"
                                    >
                                        Barang Masuk
                                    </span>
                                    <span 
                                        v-else 
                                        class="px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-800"
                                    >
                                        Barang Keluar
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span 
                                        :class="[
                                            'font-black text-sm',
                                            Number(adj.qty_change) > 0 ? 'text-emerald-600' : Number(adj.qty_change) < 0 ? 'text-rose-600' : 'text-slate-600'
                                        ]"
                                    >
                                        {{ Number(adj.qty_change) > 0 ? '+' : '' }}{{ adj.qty_change }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-xs font-medium text-slate-600">
                                    {{ adj.location?.name || 'Gudang Utama' }}
                                </td>
                                <td class="py-3.5 px-4 text-xs font-semibold text-slate-800">
                                    {{ adj.user?.name || '-' }}
                                </td>
                                <td class="py-3.5 px-4 text-xs text-slate-600">
                                    {{ adj.reason || '-' }}
                                </td>
                            </tr>

                            <tr v-if="recentAdjustments.length === 0">
                                <td colspan="8" class="py-10 text-center text-slate-400">
                                    Belum ada catatan riwayat penyesuaian stok.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <!-- MODAL: PENYESUAIAN STOK / STOK OPNAME -->
        <div 
            v-if="isModalOpen && selectedProduct" 
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs animate-in fade-in duration-200"
        >
            <div class="bg-white w-full max-w-lg rounded-2xl shadow-xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
                
                <!-- Modal Header -->
                <div class="p-5 bg-gradient-to-r from-slate-900 to-slate-800 text-white flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center border border-amber-400/30">
                            <RefreshCw class="w-5 h-5" />
                        </div>
                        <div>
                            <h2 class="text-base font-bold tracking-tight">Form Penyesuaian / Opname Stok</h2>
                            <p class="text-xs text-slate-300">Perbarui hitungan fisik rak gudang secara akurat</p>
                        </div>
                    </div>
                    <button 
                        @click="closeModal" 
                        class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-700/50 transition cursor-pointer"
                    >
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <!-- Modal Body -->
                <form @submit.prevent="submitAdjustment" class="p-5 space-y-5 overflow-y-auto">
                    
                    <!-- Selected Product Summary Box -->
                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5">
                        <div class="text-xs font-mono font-bold text-amber-700">{{ selectedProduct.sku }}</div>
                        <div class="font-bold text-slate-900 text-base leading-tight mt-0.5">{{ selectedProduct.name }}</div>
                        <div class="flex items-center gap-4 mt-3 pt-3 border-t border-slate-200 text-xs">
                            <div>
                                <span class="text-slate-500 block">Stok Fisik Saat Ini:</span>
                                <strong class="text-slate-900 text-sm font-black">{{ selectedProduct.stock_physical }} {{ getBaseUnit(selectedProduct) }}</strong>
                            </div>
                            <div>
                                <span class="text-slate-500 block">Booked SO:</span>
                                <strong class="text-amber-600 text-sm font-black">{{ selectedProduct.stock_booked }} {{ getBaseUnit(selectedProduct) }}</strong>
                            </div>
                            <div>
                                <span class="text-slate-500 block">Sisa Tersedia:</span>
                                <strong class="text-emerald-600 text-sm font-black">{{ selectedProduct.stock_available }} {{ getBaseUnit(selectedProduct) }}</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Type of Adjustment (Radio Buttons) -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            Pilih Jenis Penyesuaian
                        </label>
                        <div class="grid grid-cols-3 gap-2">
                            <!-- Opname / Hitung Fisik -->
                            <label 
                                :class="[
                                    'border rounded-xl p-3 text-center cursor-pointer transition select-none',
                                    adjustForm.type === 'adjustment'
                                        ? 'border-sky-500 bg-sky-50/70 text-sky-900 ring-2 ring-sky-500/20'
                                        : 'border-slate-200 hover:bg-slate-50 text-slate-700'
                                ]"
                            >
                                <input type="radio" v-model="adjustForm.type" value="adjustment" class="sr-only" />
                                <div class="text-xs font-bold">Hitung Fisik</div>
                                <div class="text-[10px] text-slate-500 mt-0.5">Set Total Riil</div>
                            </label>

                            <!-- Tambah Masuk -->
                            <label 
                                :class="[
                                    'border rounded-xl p-3 text-center cursor-pointer transition select-none',
                                    adjustForm.type === 'in'
                                        ? 'border-emerald-500 bg-emerald-50/70 text-emerald-900 ring-2 ring-emerald-500/20'
                                        : 'border-slate-200 hover:bg-slate-50 text-slate-700'
                                ]"
                            >
                                <input type="radio" v-model="adjustForm.type" value="in" class="sr-only" />
                                <div class="text-xs font-bold text-emerald-700">+ Tambah Masuk</div>
                                <div class="text-[10px] text-slate-500 mt-0.5">Penambahan</div>
                            </label>

                            <!-- Kurang / Rusak -->
                            <label 
                                :class="[
                                    'border rounded-xl p-3 text-center cursor-pointer transition select-none',
                                    adjustForm.type === 'out'
                                        ? 'border-rose-500 bg-rose-50/70 text-rose-900 ring-2 ring-rose-500/20'
                                        : 'border-slate-200 hover:bg-slate-50 text-slate-700'
                                ]"
                            >
                                <input type="radio" v-model="adjustForm.type" value="out" class="sr-only" />
                                <div class="text-xs font-bold text-rose-700">- Kurang / Rusak</div>
                                <div class="text-[10px] text-slate-500 mt-0.5">Pengurangan</div>
                            </label>
                        </div>
                    </div>

                    <!-- Input Qty -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-xs font-bold uppercase tracking-wider text-slate-700">
                                <span v-if="adjustForm.type === 'adjustment'">Jumlah Fisik Hasil Hitungan di Rak</span>
                                <span v-else-if="adjustForm.type === 'in'">Jumlah Barang Masuk Ditambahkan</span>
                                <span v-else>Jumlah Barang Berkurang / Rusak</span>
                                <span class="text-rose-500">*</span>
                            </label>
                            <span class="text-xs font-medium text-slate-500">Satuan: {{ getBaseUnit(selectedProduct) }}</span>
                        </div>
                        <input
                            v-model.number="adjustForm.qty"
                            type="number"
                            step="any"
                            min="0"
                            required
                            placeholder="Masukkan jumlah..."
                            class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-lg font-black text-slate-900 focus:outline-hidden focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition"
                        />
                    </div>

                    <!-- Preview Calculation Box -->
                    <div class="p-3 bg-amber-50/60 border border-amber-200/80 rounded-xl text-xs space-y-1.5">
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Estimasi Stok Fisik Baru:</span>
                            <strong class="font-black text-slate-900 text-sm">
                                {{ previewNewPhysicalStock }} {{ getBaseUnit(selectedProduct) }}
                            </strong>
                        </div>
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Perubahan Selisih:</span>
                            <strong 
                                :class="[
                                    'font-black',
                                    previewDifference > 0 ? 'text-emerald-600' : previewDifference < 0 ? 'text-rose-600' : 'text-slate-600'
                                ]"
                            >
                                {{ previewDifference > 0 ? '+' : '' }}{{ previewDifference }} {{ getBaseUnit(selectedProduct) }}
                            </strong>
                        </div>
                        <div class="flex items-center justify-between pt-1 border-t border-amber-200/60 text-slate-700">
                            <span>Estimasi Sisa Siap Jual (Tersedia):</span>
                            <strong class="font-black text-emerald-700 text-sm">
                                {{ previewNewAvailableStock }} {{ getBaseUnit(selectedProduct) }}
                            </strong>
                        </div>
                    </div>

                    <!-- Location Selector -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Lokasi Rak / Gudang
                        </label>
                        <select
                            v-model="adjustForm.location_id"
                            class="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-xl focus:outline-hidden focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition cursor-pointer"
                        >
                            <option v-for="loc in locations" :key="loc.id" :value="loc.id">
                                {{ loc.name }} ({{ loc.code }}) {{ loc.is_default ? '— Utama' : '' }}
                            </option>
                        </select>
                    </div>

                    <!-- Reason Preset & Notes -->
                    <div class="space-y-2">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                            Alasan Penyesuaian <span class="text-rose-500">*</span>
                        </label>
                        <select
                            v-model="adjustForm.reason_preset"
                            class="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-xl focus:outline-hidden focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition cursor-pointer"
                        >
                            <option value="Opname Rutin Fisik">Opname Rutin Fisik</option>
                            <option value="Barang Rusak / Pecah di Rak">Barang Rusak / Pecah di Rak</option>
                            <option value="Selisih Hitungan / Tertukar">Selisih Hitungan / Tertukar</option>
                            <option value="Barang Ditemukan Kembali">Barang Ditemukan Kembali</option>
                            <option value="Penerimaan Manual Tanpa PO">Penerimaan Manual Tanpa PO</option>
                            <option value="Lainnya">Lainnya...</option>
                        </select>

                        <textarea
                            v-model="adjustForm.reason_note"
                            rows="2"
                            placeholder="Tambahan keterangan atau catatan detail (opsional)..."
                            class="w-full px-3 py-2 text-sm bg-white border border-slate-300 rounded-xl focus:outline-hidden focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition"
                        ></textarea>
                    </div>

                    <!-- Modal Actions -->
                    <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            @click="closeModal"
                            class="px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="adjustForm.processing || adjustForm.qty === ''"
                            class="px-5 py-2 text-sm font-bold bg-amber-500 hover:bg-amber-600 active:scale-95 disabled:opacity-50 text-white rounded-xl shadow-xs transition cursor-pointer flex items-center gap-2"
                        >
                            <Check class="w-4 h-4" />
                            <span>{{ adjustForm.processing ? 'Menyimpan...' : 'Simpan Perubahan Stok' }}</span>
                        </button>
                    </div>

                </form>

            </div>
        </div>

    </MainLayout>
</template>
