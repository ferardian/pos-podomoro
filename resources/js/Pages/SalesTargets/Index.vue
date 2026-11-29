<script setup>
import { ref, computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import {
    Target, Users, Wallet, Package, Trophy, Copy, Plus, Edit3, Trash2,
    TrendingUp, Calendar, X, Save, Award
} from 'lucide-vue-next';

const props = defineProps({
    month: String,
    targets: Array,
    salesUsers: Array,
    products: {
        type: Array,
        default: () => [],
    },
    summary: Object,
    user: Object,
});

const selectedMonth = ref(props.month);
const isModalOpen = ref(false);

const form = useForm({
    sales_id: '',
    period_month: props.month,
    target_revenue: 0,
    target_qty: 0,
    notes: '',
    items: [],
});

const formatRupiah = (val) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(val || 0);
};

const formatNumber = (val) => {
    return new Intl.NumberFormat('id-ID', {
        maximumFractionDigits: 2,
    }).format(val || 0);
};

const monthLabel = computed(() => {
    if (!selectedMonth.value) return '';
    const [y, m] = selectedMonth.value.split('-');
    const d = new Date(Number(y), Number(m) - 1, 1);
    return d.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
});

const getProductUnits = (productId) => {
    const prod = props.products.find(p => p.id === Number(productId));
    return prod?.units || [];
};

const addItemRow = () => {
    const firstProd = props.products[0];
    form.items.push({
        product_id: firstProd?.id || '',
        product_unit_id: '',
        target_qty: 100,
        incentive_per_unit: 200,
    });
};

const removeItemRow = (index) => {
    form.items.splice(index, 1);
};

const changeMonth = () => {
    router.get('/sales-targets', { month: selectedMonth.value }, { preserveState: true, replace: true });
};

const openCreateModal = () => {
    form.reset();
    form.sales_id = props.salesUsers?.[0]?.id || '';
    form.period_month = selectedMonth.value;
    form.target_revenue = 0;
    form.target_qty = 0;
    form.notes = '';
    form.items = [];
    if (props.products.length > 0) {
        addItemRow();
    }
    isModalOpen.value = true;
};

const openEditModal = (row) => {
    form.sales_id = row.sales_id;
    form.period_month = selectedMonth.value;
    form.target_revenue = row.target_revenue || 0;
    form.target_qty = row.target_qty || 0;
    form.notes = row.notes || '';
    form.items = (row.item_targets || []).map(it => ({
        product_id: it.product_id,
        product_unit_id: it.product_unit_id || '',
        target_qty: it.target_qty,
        incentive_per_unit: it.incentive_per_unit || 0,
    }));
    isModalOpen.value = true;
};

const submitTarget = () => {
    form.post('/sales-targets', {
        preserveScroll: true,
        onSuccess: () => {
            isModalOpen.value = false;
        },
    });
};

const copyFromPreviousMonth = () => {
    router.post('/sales-targets/copy-previous', { month: selectedMonth.value }, { preserveScroll: true });
};

const deleteTarget = (row) => {
    if (!row.target_id) return;
    if (!confirm(`Hapus target ${row.sales_name} untuk bulan ${monthLabel.value}?`)) return;
    router.delete(`/sales-targets/${row.target_id}`, { preserveScroll: true });
};

const getStatusBadge = (row) => {
    if (!row.has_target) {
        return { label: 'Belum Diatur', classes: 'bg-slate-100 text-slate-600 border-slate-200' };
    }
    if (row.is_achieved) {
        return { label: 'Tercapai', classes: 'bg-emerald-50 text-emerald-700 border-emerald-200' };
    }
    if (row.overall_percent >= 70) {
        return { label: 'On Track', classes: 'bg-sky-50 text-sky-700 border-sky-200' };
    }
    return { label: 'Perlu Dorongan', classes: 'bg-amber-50 text-amber-800 border-amber-200' };
};
</script>

<template>
    <MainLayout>
        <Head title="Target & Performa Sales" />

        <div class="p-6 max-w-7xl mx-auto space-y-6">
            <!-- Header -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white border border-slate-200 rounded-3xl p-5 shadow-xs">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-sky-50 border border-sky-200 text-sky-600 flex items-center justify-center shrink-0">
                        <Target class="w-6 h-6" />
                    </div>
                    <div>
                        <h1 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">Target & Performa Karyawan Sales</h1>
                        <p class="text-xs text-slate-500">
                            Monitoring pencapaian <strong class="text-sky-700">kuantitas (Qty) spesifik per item produk</strong> dari SO berstatus <strong>Selesai</strong>.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                        <Calendar class="w-4 h-4 text-sky-600" />
                        <input
                            v-model="selectedMonth"
                            @change="changeMonth"
                            type="month"
                            class="bg-transparent text-xs font-bold text-slate-800 focus:outline-none cursor-pointer"
                        />
                    </div>

                    <button
                        @click="copyFromPreviousMonth"
                        type="button"
                        class="px-3.5 py-2.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-xs font-bold flex items-center gap-1.5 transition cursor-pointer active:scale-95"
                    >
                        <Copy class="w-3.5 h-3.5" />
                        <span>Salin Bulan Lalu</span>
                    </button>

                    <button
                        @click="openCreateModal"
                        type="button"
                        class="px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-black flex items-center gap-1.5 transition shadow-sm cursor-pointer active:scale-95"
                    >
                        <Plus class="w-4 h-4" />
                        <span>Atur Target Sales</span>
                    </button>
                </div>
            </div>

            <!-- Summary KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-xs space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold text-slate-500">Total Target Kuantitas</span>
                        <div class="w-8 h-8 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                            <Target class="w-4 h-4" />
                        </div>
                    </div>
                    <h3 class="text-lg sm:text-xl font-black text-slate-900">{{ formatNumber(summary.total_target_qty) }} unit</h3>
                    <p class="text-[10px] text-slate-400">Periode {{ monthLabel }}</p>
                </div>

                <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-xs space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold text-slate-500">Realisasi Kuantitas Tim</span>
                        <div class="w-8 h-8 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center">
                            <Package class="w-4 h-4" />
                        </div>
                    </div>
                    <h3 class="text-lg sm:text-xl font-black text-sky-700">
                        {{ formatNumber(summary.total_actual_qty) }} unit
                    </h3>
                    <p class="text-[10px] font-bold text-slate-500">Capaian Qty: <span class="text-cyan-700">{{ summary.team_qty_percent }}%</span></p>
                </div>

                <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-xs space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold text-slate-500">Sales Mencapai Target</span>
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <Trophy class="w-4 h-4" />
                        </div>
                    </div>
                    <h3 class="text-lg sm:text-xl font-black text-slate-900">
                        {{ summary.achieved_count }} <span class="text-xs font-bold text-slate-400">/ {{ summary.total_sales_count }} Sales</span>
                    </h3>
                    <p class="text-[10px] text-slate-400">{{ summary.with_target_count }} sales sudah memiliki target</p>
                </div>
            </div>

            <!-- Leaderboard / Daftar Progres Sales -->
            <div v-if="targets.length === 0" class="bg-white border border-slate-200 rounded-3xl p-12 text-center space-y-2">
                <Users class="w-10 h-10 text-slate-300 mx-auto" />
                <p class="text-sm font-bold text-slate-700">Belum ada karyawan dengan role Sales</p>
                <p class="text-xs text-slate-400">Tambahkan user dengan role <strong>sales</strong> di menu Kelola Pengguna & Staff terlebih dahulu.</p>
            </div>

            <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div
                    v-for="(row, idx) in targets"
                    :key="row.sales_id"
                    class="bg-white border border-slate-200 hover:border-sky-300 rounded-3xl p-5 shadow-xs space-y-4 transition"
                >
                    <!-- Card Header -->
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div
                                :class="idx === 0 && row.actual_revenue > 0 ? 'bg-amber-100 text-amber-800 border-amber-300' : 'bg-sky-50 text-sky-700 border-sky-200'"
                                class="w-10 h-10 rounded-2xl border flex items-center justify-center font-black text-sm shrink-0"
                            >
                                #{{ idx + 1 }}
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-sm font-black text-slate-900 truncate">{{ row.sales_name }}</h3>
                                    <span v-if="!row.is_active" class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200">Nonaktif</span>
                                </div>
                                <p class="text-[11px] text-slate-500">
                                    {{ row.completed_orders }} SO Selesai
                                    <span v-if="row.pending_orders > 0" class="text-amber-600 font-semibold">&bull; {{ row.pending_orders }} Menunggu</span>
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <span
                                :class="getStatusBadge(row).classes"
                                class="px-2.5 py-1 rounded-full text-[10px] font-black border"
                            >
                                {{ getStatusBadge(row).label }}
                            </span>
                            <button
                                @click="openEditModal(row)"
                                class="p-1.5 rounded-xl text-slate-400 hover:text-sky-600 hover:bg-sky-50 transition cursor-pointer"
                                title="Atur / Edit Target"
                            >
                                <Edit3 class="w-4 h-4" />
                            </button>
                            <button
                                v-if="row.target_id"
                                @click="deleteTarget(row)"
                                class="p-1.5 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                title="Hapus Target"
                            >
                                <Trash2 class="w-4 h-4" />
                            </button>
                        </div>
                    </div>

                    <!-- Rincian Target per Item Produk -->
                    <div v-if="row.item_targets && row.item_targets.length > 0" class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Target Spesifik per Item Produk</span>
                            <span v-if="row.total_estimated_incentive > 0" class="text-[10px] font-black px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1">
                                <Award class="w-3 h-3" />
                                Estimasi Insentif: {{ formatRupiah(row.total_estimated_incentive) }}
                            </span>
                        </div>

                        <div
                            v-for="it in row.item_targets"
                            :key="it.id"
                            class="bg-sky-50/40 border border-sky-100 rounded-2xl p-3 space-y-1.5"
                        >
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <span class="font-black text-slate-900 truncate">{{ it.product_name }}</span>
                                    <span class="text-[10px] font-bold text-sky-700 ml-1">({{ it.unit_name }})</span>
                                </div>
                                <span
                                    :class="it.is_achieved ? 'text-emerald-700 bg-emerald-50 border-emerald-200' : 'text-sky-700 bg-white border-sky-200'"
                                    class="text-[10px] font-black px-2 py-0.5 rounded-full border shrink-0"
                                >
                                    {{ it.percent }}%
                                </span>
                            </div>

                            <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                                <div
                                    :style="{ width: `${Math.min(100, it.percent)}%` }"
                                    :class="it.is_achieved ? 'bg-emerald-500' : 'bg-gradient-to-r from-cyan-400 to-sky-600'"
                                    class="h-full rounded-full transition-all duration-500"
                                ></div>
                            </div>

                            <div class="flex items-center justify-between text-[10px] text-slate-500">
                                <span>Terjual: <strong class="text-slate-900">{{ formatNumber(it.actual_qty) }}</strong> / {{ formatNumber(it.target_qty) }}</span>
                                <span v-if="it.incentive_per_unit > 0">
                                    Insentif: <strong class="text-slate-700">{{ formatRupiah(it.incentive_per_unit) }}/unit</strong>
                                    <span v-if="it.is_achieved" class="text-emerald-700 font-black ml-1">(+{{ formatRupiah(it.estimated_incentive) }})</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Fallback if no per-item targets set -->
                    <div v-else class="space-y-1.5 bg-slate-50/80 border border-slate-100 rounded-2xl p-3.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-slate-700 flex items-center gap-1.5">
                                <Package class="w-3.5 h-3.5 text-cyan-600" />
                                <span>Realisasi Kuantitas Global</span>
                            </span>
                            <span class="font-black text-cyan-700">{{ row.qty_percent }}%</span>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-slate-500">
                            <span>Terjual: <strong class="text-slate-900">{{ formatNumber(row.actual_qty) }} unit</strong></span>
                            <span v-if="row.target_qty > 0">Target: <strong class="text-slate-700">{{ formatNumber(row.target_qty) }} unit</strong></span>
                            <span v-else class="italic text-slate-400">Belum ada target item</span>
                        </div>
                    </div>

                    <p v-if="row.notes" class="text-[11px] text-slate-500 italic bg-sky-50/50 border border-sky-100 rounded-xl px-3 py-2">
                        Catatan: {{ row.notes }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Modal Atur / Edit Target Sales per Item -->
        <div v-if="isModalOpen" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white border border-slate-200 rounded-3xl w-full max-w-2xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-sky-50/60 shrink-0">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-sky-600 text-white flex items-center justify-center">
                            <Target class="w-4 h-4" />
                        </div>
                        <div>
                            <h3 class="text-sm font-black text-slate-900">Atur Target Sales per Item Produk</h3>
                            <p class="text-[10px] text-slate-500">Periode {{ monthLabel }}</p>
                        </div>
                    </div>
                    <button @click="isModalOpen = false" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-white cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <form @submit.prevent="submitTarget" class="p-6 space-y-4 text-xs overflow-y-auto">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Karyawan Sales</label>
                            <select
                                v-model="form.sales_id"
                                required
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-900 focus:outline-none focus:border-sky-500"
                            >
                                <option value="" disabled>-- Pilih Karyawan Sales --</option>
                                <option v-for="s in salesUsers" :key="s.id" :value="s.id">{{ s.name }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Periode Bulan</label>
                            <input
                                v-model="form.period_month"
                                type="month"
                                required
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-900 focus:outline-none focus:border-sky-500"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Catatan (Opsional)</label>
                        <input
                            v-model="form.notes"
                            type="text"
                            placeholder="Misal: Fokus galon & kardus area timur"
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs text-slate-900 focus:outline-none focus:border-sky-500"
                        />
                    </div>

                    <!-- Per-Item Target Builder -->
                    <div class="border-t border-slate-100 pt-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="text-xs font-black text-slate-900 uppercase tracking-wider">Target per Item Produk</h4>
                                <p class="text-[10px] text-slate-400">Insentif per unit dihitung otomatis saat realisasi &ge; target qty.</p>
                            </div>
                            <button
                                type="button"
                                @click="addItemRow"
                                class="px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 font-bold text-[11px] flex items-center gap-1 cursor-pointer"
                            >
                                <Plus class="w-3.5 h-3.5" />
                                <span>Tambah Item</span>
                            </button>
                        </div>

                        <div v-if="form.items.length === 0" class="text-center py-6 bg-slate-50 rounded-2xl border border-dashed border-slate-200 text-slate-400 text-xs">
                            Belum ada item target. Klik <strong>+ Tambah Item</strong> untuk menetapkan target per barang (misal Galon Aqua, Aqua Kardus).
                        </div>

                        <div
                            v-for="(item, idx) in form.items"
                            :key="idx"
                            class="bg-slate-50 border border-slate-200 rounded-2xl p-3 grid grid-cols-1 sm:grid-cols-12 gap-2 items-end"
                        >
                            <div class="sm:col-span-4">
                                <label class="block text-[10px] font-bold text-slate-500 mb-1">Produk</label>
                                <select
                                    v-model="item.product_id"
                                    @change="item.product_unit_id = ''"
                                    required
                                    class="w-full bg-white border border-slate-200 rounded-xl px-2.5 py-2 text-xs font-bold text-slate-900"
                                >
                                    <option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }}</option>
                                </select>
                            </div>

                            <div class="sm:col-span-3">
                                <label class="block text-[10px] font-bold text-slate-500 mb-1">Satuan</label>
                                <select
                                    v-model="item.product_unit_id"
                                    class="w-full bg-white border border-slate-200 rounded-xl px-2.5 py-2 text-xs font-semibold text-slate-800"
                                >
                                    <option value="">Semua Satuan</option>
                                    <option v-for="u in getProductUnits(item.product_id)" :key="u.id" :value="u.id">{{ u.unit_name }}</option>
                                </select>
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-[10px] font-bold text-slate-500 mb-1">Target Qty</label>
                                <input
                                    v-model.number="item.target_qty"
                                    type="number"
                                    min="1"
                                    required
                                    class="w-full bg-white border border-slate-200 rounded-xl px-2.5 py-2 text-xs font-black text-slate-900"
                                />
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-[10px] font-bold text-slate-500 mb-1">Insentif / Unit (Rp)</label>
                                <input
                                    v-model.number="item.incentive_per_unit"
                                    type="number"
                                    min="0"
                                    step="50"
                                    class="w-full bg-white border border-slate-200 rounded-xl px-2.5 py-2 text-xs font-bold text-sky-700"
                                />
                            </div>

                            <div class="sm:col-span-1 flex justify-end">
                                <button
                                    type="button"
                                    @click="removeItemRow(idx)"
                                    class="p-2 rounded-xl text-rose-500 hover:bg-rose-50 cursor-pointer"
                                    title="Hapus Baris"
                                >
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <button
                            type="button"
                            @click="isModalOpen = false"
                            class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-5 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-black flex items-center gap-1.5 cursor-pointer shadow-sm disabled:opacity-50"
                        >
                            <Save class="w-4 h-4" />
                            <span>Simpan Target</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </MainLayout>
</template>
