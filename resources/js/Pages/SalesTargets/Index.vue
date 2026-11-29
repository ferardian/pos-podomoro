<script setup>
import { ref, computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import {
    Target, Users, Wallet, Package, Trophy, Copy, Plus, Edit3, Trash2,
    CheckCircle2, TrendingUp, AlertCircle, Calendar, X, Save
} from 'lucide-vue-next';

const props = defineProps({
    month: String,
    targets: Array,
    salesUsers: Array,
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
    isModalOpen.value = true;
};

const openEditModal = (row) => {
    form.sales_id = row.sales_id;
    form.period_month = selectedMonth.value;
    form.target_revenue = row.target_revenue || 0;
    form.target_qty = row.target_qty || 0;
    form.notes = row.notes || '';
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
                            Monitoring pencapaian omset (Rp) dan kuantitas (Galon/Dus) dari Sales Order berstatus <strong class="text-sky-700">Selesai (Completed)</strong>.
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
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-xs space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold text-slate-500">Total Target Omset Tim</span>
                        <div class="w-8 h-8 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                            <Wallet class="w-4 h-4" />
                        </div>
                    </div>
                    <h3 class="text-lg sm:text-xl font-black text-slate-900 truncate">{{ formatRupiah(summary.total_target_revenue) }}</h3>
                    <p class="text-[10px] text-slate-400">Periode {{ monthLabel }}</p>
                </div>

                <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-xs space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold text-slate-500">Realisasi Omset Tim</span>
                        <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                            <TrendingUp class="w-4 h-4" />
                        </div>
                    </div>
                    <h3 class="text-lg sm:text-xl font-black text-sky-700 truncate">{{ formatRupiah(summary.total_actual_revenue) }}</h3>
                    <p class="text-[10px] font-bold text-slate-500">Capaian: <span class="text-sky-700">{{ summary.team_revenue_percent }}%</span></p>
                </div>

                <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-xs space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold text-slate-500">Realisasi Kuantitas</span>
                        <div class="w-8 h-8 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center">
                            <Package class="w-4 h-4" />
                        </div>
                    </div>
                    <h3 class="text-lg sm:text-xl font-black text-slate-900">
                        {{ formatNumber(summary.total_actual_qty) }}
                        <span class="text-xs font-bold text-slate-400">/ {{ formatNumber(summary.total_target_qty) }} unit</span>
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

                    <!-- Progress 1: Target Omset (Rp) -->
                    <div class="space-y-1.5 bg-slate-50/80 border border-slate-100 rounded-2xl p-3.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-slate-700 flex items-center gap-1.5">
                                <Wallet class="w-3.5 h-3.5 text-sky-600" />
                                <span>Target Omset</span>
                            </span>
                            <span class="font-black text-sky-700">{{ row.revenue_percent }}%</span>
                        </div>
                        <div class="w-full h-2.5 bg-slate-200 rounded-full overflow-hidden">
                            <div
                                :style="{ width: `${Math.min(100, row.revenue_percent)}%` }"
                                :class="row.revenue_percent >= 100 ? 'bg-emerald-500' : 'bg-gradient-to-r from-sky-500 to-blue-600'"
                                class="h-full rounded-full transition-all duration-500"
                            ></div>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-slate-500 pt-0.5">
                            <span>Tercapai: <strong class="text-slate-900">{{ formatRupiah(row.actual_revenue) }}</strong></span>
                            <span v-if="row.target_revenue > 0">Target: <strong class="text-slate-700">{{ formatRupiah(row.target_revenue) }}</strong></span>
                            <span v-else class="italic text-slate-400">Target belum diisi</span>
                        </div>
                    </div>

                    <!-- Progress 2: Target Kuantitas (Galon / Dus) -->
                    <div class="space-y-1.5 bg-slate-50/80 border border-slate-100 rounded-2xl p-3.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-slate-700 flex items-center gap-1.5">
                                <Package class="w-3.5 h-3.5 text-cyan-600" />
                                <span>Target Kuantitas (Galon / Dus)</span>
                            </span>
                            <span class="font-black text-cyan-700">{{ row.qty_percent }}%</span>
                        </div>
                        <div class="w-full h-2.5 bg-slate-200 rounded-full overflow-hidden">
                            <div
                                :style="{ width: `${Math.min(100, row.qty_percent)}%` }"
                                :class="row.qty_percent >= 100 ? 'bg-emerald-500' : 'bg-gradient-to-r from-cyan-400 to-sky-600'"
                                class="h-full rounded-full transition-all duration-500"
                            ></div>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-slate-500 pt-0.5">
                            <span>Terjual: <strong class="text-slate-900">{{ formatNumber(row.actual_qty) }} unit</strong></span>
                            <span v-if="row.target_qty > 0">Target: <strong class="text-slate-700">{{ formatNumber(row.target_qty) }} unit</strong></span>
                            <span v-else class="italic text-slate-400">Target belum diisi</span>
                        </div>
                    </div>

                    <p v-if="row.notes" class="text-[11px] text-slate-500 italic bg-sky-50/50 border border-sky-100 rounded-xl px-3 py-2">
                        Catatan: {{ row.notes }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Modal Atur / Edit Target Sales -->
        <div v-if="isModalOpen" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white border border-slate-200 rounded-3xl w-full max-w-md shadow-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-sky-50/60">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-sky-600 text-white flex items-center justify-center">
                            <Target class="w-4 h-4" />
                        </div>
                        <div>
                            <h3 class="text-sm font-black text-slate-900">Atur Target Sales</h3>
                            <p class="text-[10px] text-slate-500">Periode {{ monthLabel }}</p>
                        </div>
                    </div>
                    <button @click="isModalOpen = false" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-white cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <form @submit.prevent="submitTarget" class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Karyawan Sales</label>
                        <select
                            v-model="form.sales_id"
                            required
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-900 focus:outline-none focus:border-sky-500"
                        >
                            <option value="" disabled>-- Pilih Karyawan Sales --</option>
                            <option v-for="s in salesUsers" :key="s.id" :value="s.id">
                                {{ s.name }}
                            </option>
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

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Target Omset (Rp)</label>
                            <input
                                v-model.number="form.target_revenue"
                                type="number"
                                min="0"
                                step="1000"
                                required
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold text-slate-900 focus:outline-none focus:border-sky-500"
                            />
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Target Qty (Galon/Dus)</label>
                            <input
                                v-model.number="form.target_qty"
                                type="number"
                                min="0"
                                step="1"
                                required
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold text-slate-900 focus:outline-none focus:border-sky-500"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Catatan (Opsional)</label>
                        <input
                            v-model="form.notes"
                            type="text"
                            placeholder="Misal: Fokus area timur & pelanggan baru"
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs text-slate-900 focus:outline-none focus:border-sky-500"
                        />
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2">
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

