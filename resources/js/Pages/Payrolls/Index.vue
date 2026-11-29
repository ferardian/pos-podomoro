<script setup>
import { ref, computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import {
    Banknote, Users, Calendar, Calculator, Edit3, Trash2, CheckCircle2,
    Printer, Wallet, Settings, X, Save, Award, Plus
} from 'lucide-vue-next';

const props = defineProps({
    month: String,
    employees: Array,
    payrolls: Array,
    salesProgress: Object,
    cashboxes: Array,
    settings: Object,
    user: Object,
});

const selectedMonth = ref(props.month);
const activeTab = ref('slips'); // 'slips' | 'configs'

const isConfigModalOpen = ref(false);
const selectedEmployee = ref(null);
const configForm = useForm({
    user_id: '',
    base_salary: 0,
    meal_allowance: 0,
    transport_allowance: 0,
    notes: '',
});

const isEditModalOpen = ref(false);
const editingPayroll = ref(null);
const editForm = useForm({
    base_salary: 0,
    meal_allowance: 0,
    transport_allowance: 0,
    sales_incentive: 0,
    other_bonus: 0,
    deductions: 0,
    notes: '',
});

const isPayModalOpen = ref(false);
const payingPayroll = ref(null);
const payForm = useForm({
    cashbox_id: props.cashboxes?.[0]?.id || '',
    record_cash_out: true,
});

const isSlipModalOpen = ref(false);
const slipPayroll = ref(null);

const formatRupiah = (val) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(val || 0);
};

const monthLabel = computed(() => {
    if (!selectedMonth.value) return '';
    const [y, m] = selectedMonth.value.split('-');
    const d = new Date(Number(y), Number(m) - 1, 1);
    return d.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
});

const totalPayrollAmount = computed(() => {
    return (props.payrolls || []).reduce((sum, p) => sum + Number(p.total_salary || 0), 0);
});

const totalSalesIncentive = computed(() => {
    return (props.payrolls || []).reduce((sum, p) => sum + Number(p.sales_incentive || 0), 0);
});

const paidCount = computed(() => {
    return (props.payrolls || []).filter(p => p.status === 'paid').length;
});

const changeMonth = () => {
    router.get('/payrolls', { month: selectedMonth.value }, { preserveState: true, replace: true });
};

const generateAllPayrolls = () => {
    router.post('/payrolls/generate', { month: selectedMonth.value }, { preserveScroll: true });
};

const openConfigModal = (emp) => {
    selectedEmployee.value = emp;
    configForm.user_id = emp.id;
    configForm.base_salary = Number(emp.salary_config?.base_salary || 0);
    configForm.meal_allowance = Number(emp.salary_config?.meal_allowance || 0);
    configForm.transport_allowance = Number(emp.salary_config?.transport_allowance || 0);
    configForm.notes = emp.salary_config?.notes || '';
    isConfigModalOpen.value = true;
};

const submitConfig = () => {
    configForm.post('/payrolls/config', {
        preserveScroll: true,
        onSuccess: () => {
            isConfigModalOpen.value = false;
        },
    });
};

const openEditModal = (payroll) => {
    editingPayroll.value = payroll;
    editForm.base_salary = Number(payroll.base_salary || 0);
    editForm.meal_allowance = Number(payroll.meal_allowance || 0);
    editForm.transport_allowance = Number(payroll.transport_allowance || 0);
    editForm.sales_incentive = Number(payroll.sales_incentive || 0);
    editForm.other_bonus = Number(payroll.other_bonus || 0);
    editForm.deductions = Number(payroll.deductions || 0);
    editForm.notes = payroll.notes || '';
    isEditModalOpen.value = true;
};

const submitEditPayroll = () => {
    if (!editingPayroll.value) return;
    editForm.put(`/payrolls/${editingPayroll.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            isEditModalOpen.value = false;
        },
    });
};

const openPayModal = (payroll) => {
    payingPayroll.value = payroll;
    payForm.cashbox_id = props.cashboxes?.[0]?.id || '';
    payForm.record_cash_out = true;
    isPayModalOpen.value = true;
};

const submitPay = () => {
    if (!payingPayroll.value) return;
    payForm.post(`/payrolls/${payingPayroll.value.id}/pay`, {
        preserveScroll: true,
        onSuccess: () => {
            isPayModalOpen.value = false;
        },
    });
};

const deletePayroll = (payroll) => {
    if (!confirm(`Hapus draft slip gaji ${payroll.user?.name}?`)) return;
    router.delete(`/payrolls/${payroll.id}`, { preserveScroll: true });
};

const openSlipModal = (payroll) => {
    slipPayroll.value = payroll;
    isSlipModalOpen.value = true;
};

const printSlip = () => {
    window.print();
};
</script>

<template>
    <MainLayout>
        <Head title="Penggajian Karyawan (Payroll)" />

        <div class="p-6 max-w-7xl mx-auto space-y-6">
            <!-- Header -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white border border-slate-200 rounded-3xl p-5 shadow-xs">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-sky-50 border border-sky-200 text-sky-600 flex items-center justify-center shrink-0">
                        <Banknote class="w-6 h-6" />
                    </div>
                    <div>
                        <h1 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">Penggajian Karyawan (Payroll)</h1>
                        <p class="text-xs text-slate-500">
                            Skema: <strong class="text-sky-700">Gaji Pokok + (Uang Makan + Transport) + Insentif Target Penjualan</strong>.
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
                        @click="generateAllPayrolls"
                        type="button"
                        class="px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-black flex items-center gap-1.5 transition shadow-sm cursor-pointer active:scale-95"
                    >
                        <Calculator class="w-4 h-4" />
                        <span>Hitung / Generate Draft Gaji</span>
                    </button>
                </div>
            </div>

            <!-- Summary KPIs -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-xs space-y-1.5">
                    <span class="text-[11px] font-bold text-slate-500">Total Gaji Periode {{ monthLabel }}</span>
                    <h3 class="text-xl font-black text-slate-900">{{ formatRupiah(totalPayrollAmount) }}</h3>
                    <p class="text-[10px] text-slate-400">{{ payrolls?.length || 0 }} slip gaji terbuat</p>
                </div>

                <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-xs space-y-1.5">
                    <span class="text-[11px] font-bold text-slate-500">Total Insentif Target Sales</span>
                    <h3 class="text-xl font-black text-sky-700">{{ formatRupiah(totalSalesIncentive) }}</h3>
                    <p class="text-[10px] text-slate-400">Otomatis dari realisasi SO Selesai &ge; target</p>
                </div>

                <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-xs space-y-1.5">
                    <span class="text-[11px] font-bold text-slate-500">Status Pembayaran</span>
                    <h3 class="text-xl font-black text-emerald-700">{{ paidCount }} <span class="text-xs font-bold text-slate-400">/ {{ payrolls?.length || 0 }} Lunas</span></h3>
                    <p class="text-[10px] text-slate-400">Slip lunas tidak berubah saat tarif diupdate</p>
                </div>
            </div>

            <!-- Tabs -->
            <div class="flex items-center gap-2 border-b border-slate-200 pb-2">
                <button
                    @click="activeTab = 'slips'"
                    :class="activeTab === 'slips' ? 'bg-sky-600 text-white font-black shadow-xs' : 'bg-white text-slate-600 hover:text-slate-900 border border-slate-200 font-bold'"
                    class="px-4 py-2 rounded-xl text-xs transition cursor-pointer flex items-center gap-1.5"
                >
                    <Banknote class="w-4 h-4" />
                    <span>Slip Gaji Bulanan ({{ payrolls?.length || 0 }})</span>
                </button>
                <button
                    @click="activeTab = 'configs'"
                    :class="activeTab === 'configs' ? 'bg-sky-600 text-white font-black shadow-xs' : 'bg-white text-slate-600 hover:text-slate-900 border border-slate-200 font-bold'"
                    class="px-4 py-2 rounded-xl text-xs transition cursor-pointer flex items-center gap-1.5"
                >
                    <Settings class="w-4 h-4" />
                    <span>Pengaturan Gaji Pokok &amp; Tunjangan ({{ employees?.length || 0 }})</span>
                </button>
            </div>

            <!-- TAB 1: SLIP GAJI BULANAN -->
            <div v-if="activeTab === 'slips'" class="space-y-4">
                <div v-if="!payrolls || payrolls.length === 0" class="bg-white border border-slate-200 rounded-3xl p-12 text-center space-y-3">
                    <Calculator class="w-10 h-10 text-slate-300 mx-auto" />
                    <p class="text-sm font-bold text-slate-700">Belum ada draft slip gaji untuk {{ monthLabel }}</p>
                    <p class="text-xs text-slate-400">
                        Atur dulu gaji pokok &amp; tunjangan di tab <strong>Pengaturan Gaji Pokok &amp; Tunjangan</strong>, lalu klik <strong>Hitung / Generate Draft Gaji</strong>.
                    </p>
                </div>

                <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div
                        v-for="p in payrolls"
                        :key="p.id"
                        class="bg-white border border-slate-200 hover:border-sky-300 rounded-3xl p-5 shadow-xs space-y-4 transition"
                    >
                        <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h3 class="text-sm font-black text-slate-900">{{ p.user?.name }}</h3>
                                    <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200">
                                        {{ p.user?.role }}
                                    </span>
                                    <span
                                        :class="p.status === 'paid' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200'"
                                        class="text-[10px] font-black px-2 py-0.5 rounded-full border"
                                    >
                                        {{ p.status === 'paid' ? 'Lunas' : 'Draft' }}
                                    </span>
                                </div>
                                <p class="text-[10px] font-mono text-slate-400 mt-0.5">{{ p.payroll_number }}</p>
                            </div>

                            <div class="text-right">
                                <p class="text-[10px] text-slate-400 font-bold uppercase">Total Terima</p>
                                <p class="text-base font-black text-sky-700">{{ formatRupiah(p.total_salary) }}</p>
                            </div>
                        </div>

                        <!-- Rincian Komponen -->
                        <div class="grid grid-cols-2 gap-2 text-xs bg-slate-50 border border-slate-100 rounded-2xl p-3.5">
                            <div class="flex justify-between">
                                <span class="text-slate-500">Gaji Pokok:</span>
                                <strong class="text-slate-900">{{ formatRupiah(p.base_salary) }}</strong>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Uang Makan:</span>
                                <strong class="text-slate-900">{{ formatRupiah(p.meal_allowance) }}</strong>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Transport:</span>
                                <strong class="text-slate-900">{{ formatRupiah(p.transport_allowance) }}</strong>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Insentif Target:</span>
                                <strong class="text-emerald-700">{{ formatRupiah(p.sales_incentive) }}</strong>
                            </div>
                            <div v-if="Number(p.other_bonus) > 0" class="flex justify-between">
                                <span class="text-slate-500">Bonus Lain:</span>
                                <strong class="text-sky-700">+{{ formatRupiah(p.other_bonus) }}</strong>
                            </div>
                            <div v-if="Number(p.deductions) > 0" class="flex justify-between">
                                <span class="text-slate-500">Potongan:</span>
                                <strong class="text-rose-600">-{{ formatRupiah(p.deductions) }}</strong>
                            </div>
                        </div>

                        <!-- Rincian Insentif per Item (jika ada) -->
                        <div v-if="p.incentive_details && p.incentive_details.length > 0" class="space-y-1">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Rincian Insentif Target Sales:</p>
                            <div
                                v-for="(it, idx) in p.incentive_details"
                                :key="idx"
                                class="flex items-center justify-between text-[11px] px-2.5 py-1.5 rounded-xl bg-sky-50/60 border border-sky-100"
                            >
                                <span class="text-slate-700 font-semibold truncate pr-2">
                                    {{ it.product_name }} ({{ it.actual_qty }}/{{ it.target_qty }} {{ it.unit_name }})
                                </span>
                                <span v-if="it.is_achieved" class="font-black text-emerald-700 shrink-0">
                                    +{{ formatRupiah(it.estimated_incentive) }}
                                </span>
                                <span v-else class="text-[10px] font-bold text-slate-400 shrink-0">Belum capai target</span>
                            </div>
                        </div>

                        <p v-if="p.notes" class="text-[11px] text-slate-500 italic">Catatan: {{ p.notes }}</p>

                        <!-- Actions -->
                        <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            <button
                                @click="openSlipModal(p)"
                                type="button"
                                class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold flex items-center gap-1 cursor-pointer"
                            >
                                <Printer class="w-3.5 h-3.5" />
                                <span>Cetak Slip</span>
                            </button>

                            <template v-if="p.status !== 'paid'">
                                <button
                                    @click="openEditModal(p)"
                                    type="button"
                                    class="px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-xs font-bold flex items-center gap-1 cursor-pointer"
                                >
                                    <Edit3 class="w-3.5 h-3.5" />
                                    <span>Edit</span>
                                </button>
                                <button
                                    @click="deletePayroll(p)"
                                    type="button"
                                    class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold flex items-center gap-1 cursor-pointer"
                                >
                                    <Trash2 class="w-3.5 h-3.5" />
                                    <span>Hapus</span>
                                </button>
                                <button
                                    @click="openPayModal(p)"
                                    type="button"
                                    class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black flex items-center gap-1 cursor-pointer shadow-xs"
                                >
                                    <CheckCircle2 class="w-3.5 h-3.5" />
                                    <span>Bayar Gaji</span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 2: PENGATURAN GAJI POKOK & TUNJANGAN -->
            <div v-else class="bg-white border border-slate-200 rounded-3xl overflow-hidden shadow-xs">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
                            <tr>
                                <th class="py-3.5 px-4 font-black">Karyawan</th>
                                <th class="py-3.5 px-4 font-black">Role</th>
                                <th class="py-3.5 px-4 font-black text-right">Gaji Pokok</th>
                                <th class="py-3.5 px-4 font-black text-right">Uang Makan</th>
                                <th class="py-3.5 px-4 font-black text-right">Transport</th>
                                <th class="py-3.5 px-4 font-black text-right">Est. Insentif ({{ monthLabel }})</th>
                                <th class="py-3.5 px-4 font-black text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="emp in employees" :key="emp.id" class="hover:bg-sky-50/30 transition">
                                <td class="py-3 px-4 font-bold text-slate-900">{{ emp.name }}</td>
                                <td class="py-3 px-4">
                                    <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200">{{ emp.role }}</span>
                                </td>
                                <td class="py-3 px-4 text-right font-bold text-slate-900">{{ formatRupiah(emp.salary_config?.base_salary || 0) }}</td>
                                <td class="py-3 px-4 text-right font-semibold text-slate-700">{{ formatRupiah(emp.salary_config?.meal_allowance || 0) }}</td>
                                <td class="py-3 px-4 text-right font-semibold text-slate-700">{{ formatRupiah(emp.salary_config?.transport_allowance || 0) }}</td>
                                <td class="py-3 px-4 text-right font-black text-emerald-700">
                                    {{ formatRupiah(salesProgress?.[emp.id]?.total_estimated_incentive || 0) }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <button
                                        @click="openConfigModal(emp)"
                                        type="button"
                                        class="px-3 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-[11px] font-bold cursor-pointer"
                                    >
                                        Atur Gaji
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modal Pengaturan Gaji Pokok & Tunjangan -->
        <div v-if="isConfigModalOpen && selectedEmployee" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white border border-slate-200 rounded-3xl w-full max-w-md shadow-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-sky-50/60">
                    <div>
                        <h3 class="text-sm font-black text-slate-900">Pengaturan Gaji: {{ selectedEmployee.name }}</h3>
                        <p class="text-[10px] text-slate-500 uppercase font-bold">{{ selectedEmployee.role }}</p>
                    </div>
                    <button @click="isConfigModalOpen = false" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 cursor-pointer"><X class="w-4 h-4" /></button>
                </div>

                <form @submit.prevent="submitConfig" class="p-6 space-y-3.5 text-xs">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Gaji Pokok Bulanan (Rp)</label>
                        <input v-model.number="configForm.base_salary" type="number" min="0" step="10000" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 font-black text-slate-900 focus:outline-none focus:border-sky-500" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Uang Makan / Bulan (Rp)</label>
                            <input v-model.number="configForm.meal_allowance" type="number" min="0" step="5000" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 font-bold text-slate-900 focus:outline-none focus:border-sky-500" />
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Transport / Bulan (Rp)</label>
                            <input v-model.number="configForm.transport_allowance" type="number" min="0" step="5000" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 font-bold text-slate-900 focus:outline-none focus:border-sky-500" />
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Catatan (Opsional)</label>
                        <input v-model="configForm.notes" type="text" placeholder="Misal: Penyesuaian kenaikan gaji 2026" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-slate-900 focus:outline-none focus:border-sky-500" />
                    </div>
                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" @click="isConfigModalOpen = false" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                        <button type="submit" :disabled="configForm.processing" class="px-5 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-black flex items-center gap-1.5 cursor-pointer">
                            <Save class="w-4 h-4" />
                            <span>Simpan Pengaturan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit / Koreksi Draft Slip Gaji -->
        <div v-if="isEditModalOpen && editingPayroll" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white border border-slate-200 rounded-3xl w-full max-w-md shadow-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-sky-50/60">
                    <div>
                        <h3 class="text-sm font-black text-slate-900">Koreksi Slip Gaji: {{ editingPayroll.user?.name }}</h3>
                        <p class="text-[10px] font-mono text-slate-500">{{ editingPayroll.payroll_number }}</p>
                    </div>
                    <button @click="isEditModalOpen = false" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 cursor-pointer"><X class="w-4 h-4" /></button>
                </div>

                <form @submit.prevent="submitEditPayroll" class="p-6 space-y-3 text-xs">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Gaji Pokok (Rp)</label>
                            <input v-model.number="editForm.base_salary" type="number" min="0" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-bold" />
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Insentif Target (Rp)</label>
                            <input v-model.number="editForm.sales_incentive" type="number" min="0" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-bold text-emerald-700" />
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Uang Makan (Rp)</label>
                            <input v-model.number="editForm.meal_allowance" type="number" min="0" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-bold" />
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Transport (Rp)</label>
                            <input v-model.number="editForm.transport_allowance" type="number" min="0" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-bold" />
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Bonus Tambahan (Rp)</label>
                            <input v-model.number="editForm.other_bonus" type="number" min="0" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-bold text-sky-700" />
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Potongan / Kasbon (Rp)</label>
                            <input v-model.number="editForm.deductions" type="number" min="0" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-bold text-rose-600" />
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Catatan</label>
                        <input v-model="editForm.notes" type="text" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2" />
                    </div>
                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" @click="isEditModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                        <button type="submit" :disabled="editForm.processing" class="px-5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-black cursor-pointer">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Bayar Gaji -->
        <div v-if="isPayModalOpen && payingPayroll" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white border border-slate-200 rounded-3xl w-full max-w-md shadow-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-emerald-50/60">
                    <div>
                        <h3 class="text-sm font-black text-slate-900">Bayar Gaji: {{ payingPayroll.user?.name }}</h3>
                        <p class="text-[11px] font-black text-emerald-700">{{ formatRupiah(payingPayroll.total_salary) }}</p>
                    </div>
                    <button @click="isPayModalOpen = false" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 cursor-pointer"><X class="w-4 h-4" /></button>
                </div>

                <form @submit.prevent="submitPay" class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Pilih Sumber Kas / Cashbox</label>
                        <select v-model="payForm.cashbox_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 font-bold text-slate-900">
                            <option v-for="cb in cashboxes" :key="cb.id" :value="cb.id">
                                {{ cb.name }} (Saldo: {{ formatRupiah(cb.balance) }})
                            </option>
                        </select>
                    </div>

                    <label class="flex items-center gap-2.5 p-3 rounded-2xl bg-slate-50 border border-slate-200 cursor-pointer">
                        <input type="checkbox" v-model="payForm.record_cash_out" class="rounded text-sky-600" />
                        <span class="font-semibold text-slate-700">Catat otomatis sebagai Pengeluaran di Buku Kas &amp; Cashbox</span>
                    </label>

                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" @click="isPayModalOpen = false" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                        <button type="submit" :disabled="payForm.processing" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black cursor-pointer">
                            Konfirmasi Bayar Lunas
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Cetak Slip Gaji -->
        <div v-if="isSlipModalOpen && slipPayroll" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white border border-slate-200 rounded-3xl w-full max-w-lg shadow-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between no-print">
                    <h3 class="text-sm font-black text-slate-900">Preview Slip Gaji</h3>
                    <div class="flex items-center gap-2">
                        <button @click="printSlip" type="button" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-black flex items-center gap-1.5 cursor-pointer">
                            <Printer class="w-4 h-4" />
                            <span>Cetak</span>
                        </button>
                        <button @click="isSlipModalOpen = false" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 cursor-pointer"><X class="w-4 h-4" /></button>
                    </div>
                </div>

                <div id="printable-document" class="p-6 space-y-4 text-xs text-slate-900">
                    <div class="border-b-2 border-slate-900 pb-3 flex justify-between items-start">
                        <div>
                            <h2 class="text-base font-black uppercase">{{ settings?.store_name || 'PODO MORO MINERAL' }}</h2>
                            <p class="text-[10px] text-slate-500">{{ settings?.store_address }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs font-black uppercase">SLIP GAJI KARYAWAN</p>
                            <p class="text-[10px] font-mono">{{ slipPayroll.payroll_number }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-[11px] bg-slate-50 p-3 rounded-xl border border-slate-200">
                        <div>Nama: <strong>{{ slipPayroll.user?.name }}</strong></div>
                        <div>Jabatan: <strong class="uppercase">{{ slipPayroll.user?.role }}</strong></div>
                        <div>Periode: <strong>{{ slipPayroll.period_month }}</strong></div>
                        <div>Status: <strong class="uppercase">{{ slipPayroll.status === 'paid' ? 'LUNAS' : 'DRAFT' }}</strong></div>
                    </div>

                    <div class="space-y-1.5 border-b border-slate-200 pb-3">
                        <div class="flex justify-between"><span>Gaji Pokok</span><strong>{{ formatRupiah(slipPayroll.base_salary) }}</strong></div>
                        <div class="flex justify-between"><span>Uang Makan</span><strong>{{ formatRupiah(slipPayroll.meal_allowance) }}</strong></div>
                        <div class="flex justify-between"><span>Uang Transport</span><strong>{{ formatRupiah(slipPayroll.transport_allowance) }}</strong></div>
                        <div class="flex justify-between"><span>Insentif Target Penjualan</span><strong>{{ formatRupiah(slipPayroll.sales_incentive) }}</strong></div>
                        <div v-if="Number(slipPayroll.other_bonus) > 0" class="flex justify-between"><span>Bonus Tambahan</span><strong>{{ formatRupiah(slipPayroll.other_bonus) }}</strong></div>
                        <div v-if="Number(slipPayroll.deductions) > 0" class="flex justify-between text-rose-600"><span>Potongan</span><strong>-{{ formatRupiah(slipPayroll.deductions) }}</strong></div>
                    </div>

                    <div v-if="slipPayroll.incentive_details && slipPayroll.incentive_details.length > 0" class="space-y-1">
                        <p class="text-[10px] font-bold uppercase text-slate-500">Rincian Pencapaian Target Item:</p>
                        <div v-for="(it, idx) in slipPayroll.incentive_details" :key="idx" class="flex justify-between text-[10px]">
                            <span>{{ it.product_name }} ({{ it.actual_qty }}/{{ it.target_qty }} {{ it.unit_name }} @ {{ formatRupiah(it.incentive_per_unit) }})</span>
                            <strong>{{ it.is_achieved ? formatRupiah(it.estimated_incentive) : 'Rp 0 (Tidak capai target)' }}</strong>
                        </div>
                    </div>

                    <div class="bg-slate-900 text-white rounded-xl p-3 flex justify-between items-center text-sm font-black">
                        <span>TOTAL GAJI DITERIMA</span>
                        <span>{{ formatRupiah(slipPayroll.total_salary) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </MainLayout>
</template>

