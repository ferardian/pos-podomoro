<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import { buildGoogleMapsRouteUrl } from '@/utils/maps';
import {
    Truck, CheckCircle2, MapPin, Phone, User, Package, Wallet,
    Clock, Camera, X, Check, LogOut, FileText, AlertCircle, Navigation
} from 'lucide-vue-next';

const props = defineProps({
    activeDeliveries: Array,
    completedDeliveries: Array,
    user: Object,
});

const currentTab = ref('active'); // 'active' | 'completed'
const selectedOrder = ref(null);
const isConfirmModalOpen = ref(false);
const proofPreview = ref(null);

const confirmForm = useForm({
    payment_type: 'cash',
    paid_amount: 0,
    delivery_notes: '',
    delivery_proof: null,
});

const formatRupiah = (val) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(val || 0);
};

const formatDate = (val) => {
    if (!val) return '-';
    return new Date(val).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

const getStatusBadge = (status) => {
    switch (status) {
        case 'confirmed': return { label: 'Disiapkan Gudang', classes: 'bg-sky-50 text-sky-700 border-sky-200' };
        case 'packed': return { label: 'Siap Kirim', classes: 'bg-blue-50 text-blue-700 border-blue-200' };
        case 'delivered': return { label: 'Dalam Pengiriman', classes: 'bg-cyan-50 text-cyan-700 border-cyan-200' };
        case 'completed': return { label: 'Diterima & Lunas/Faktur', classes: 'bg-emerald-50 text-emerald-700 border-emerald-200' };
        default: return { label: status, classes: 'bg-slate-100 text-slate-600 border-slate-200' };
    }
};

const openConfirmModal = (order) => {
    selectedOrder.value = order;
    confirmForm.payment_type = order.payment_type || 'cash';
    confirmForm.paid_amount = order.payment_type === 'tempo' ? 0 : Number(order.total_amount || 0);
    confirmForm.delivery_notes = '';
    confirmForm.delivery_proof = null;
    proofPreview.value = null;
    isConfirmModalOpen.value = true;
};

const onPaymentTypeChange = (type) => {
    confirmForm.payment_type = type;
    if (type === 'tempo') {
        confirmForm.paid_amount = 0;
    } else {
        confirmForm.paid_amount = Number(selectedOrder.value?.total_amount || 0);
    }
};

const onProofSelected = (e) => {
    const file = e.target.files?.[0];
    if (file) {
        confirmForm.delivery_proof = file;
        const reader = new FileReader();
        reader.onload = (ev) => {
            proofPreview.value = ev.target?.result;
        };
        reader.readAsDataURL(file);
    }
};

const submitConfirmation = () => {
    if (!selectedOrder.value) return;
    confirmForm.post(`/sales-orders/${selectedOrder.value.id}/confirm-delivery`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            isConfirmModalOpen.value = false;
            selectedOrder.value = null;
        },
    });
};
</script>

<template>
    <MainLayout>
        <Head title="Pengiriman Driver - Konfirmasi Terima & Pembayaran" />

        <div class="p-4 sm:p-6 w-full space-y-5">
            <!-- Header Banner -->
            <div class="bg-gradient-to-r from-sky-800 via-blue-700 to-cyan-700 rounded-3xl p-5 sm:p-6 text-white shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-white/15 backdrop-blur-md flex items-center justify-center shrink-0">
                        <Truck class="w-6 h-6 text-cyan-200" />
                    </div>
                    <div>
                        <h1 class="text-lg sm:text-xl font-black tracking-tight">Pengiriman & Serah Terima Barang</h1>
                        <p class="text-xs text-sky-100/90">
                            Konfirmasi barang sudah diterima customer & catat pembayaran langsung dari lapangan.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 bg-white/15 backdrop-blur-md rounded-2xl p-1 shrink-0 self-start sm:self-auto">
                    <button
                        @click="currentTab = 'active'"
                        :class="currentTab === 'active' ? 'bg-white text-sky-900 font-black shadow-xs' : 'text-white/90 hover:text-white font-bold'"
                        class="px-3.5 py-2 rounded-xl text-xs transition cursor-pointer"
                    >
                        Perlu Dikirim ({{ activeDeliveries?.length || 0 }})
                    </button>
                    <button
                        @click="currentTab = 'completed'"
                        :class="currentTab === 'completed' ? 'bg-white text-sky-900 font-black shadow-xs' : 'text-white/90 hover:text-white font-bold'"
                        class="px-3.5 py-2 rounded-xl text-xs transition cursor-pointer"
                    >
                        Selesai ({{ completedDeliveries?.length || 0 }})
                    </button>
                </div>
            </div>

            <!-- Active Deliveries -->
            <div v-if="currentTab === 'active'" class="space-y-3.5">
                <div v-if="!activeDeliveries || activeDeliveries.length === 0" class="bg-white border border-slate-200 rounded-3xl p-12 text-center space-y-2">
                    <Truck class="w-10 h-10 text-slate-300 mx-auto" />
                    <p class="text-sm font-bold text-slate-700">Tidak ada antrean pengiriman saat ini</p>
                    <p class="text-xs text-slate-400">Pesanan yang sudah disiapkan gudang atau ditugaskan ke Anda akan muncul di sini.</p>
                </div>

                <div
                    v-for="order in activeDeliveries"
                    :key="order.id"
                    class="bg-white border border-slate-200 hover:border-sky-300 rounded-3xl p-5 shadow-xs space-y-4 transition"
                >
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <span class="font-mono text-xs font-black text-sky-700 bg-sky-50 border border-sky-200 px-2.5 py-1 rounded-xl">
                                {{ order.so_number }}
                            </span>
                            <span :class="getStatusBadge(order.status).classes" class="text-[10px] font-black px-2.5 py-1 rounded-full border">
                                {{ getStatusBadge(order.status).label }}
                            </span>
                            <span class="text-[11px] text-slate-400 font-semibold flex items-center gap-1">
                                <Clock class="w-3.5 h-3.5" />
                                Kirim: {{ formatDate(order.delivery_date || order.order_date) }}
                            </span>
                        </div>
                        <span class="text-base font-black text-slate-900">{{ formatRupiah(order.total_amount) }}</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div class="bg-slate-50 border border-slate-100 rounded-2xl p-3 space-y-1">
                            <p class="font-black text-slate-900 flex items-center gap-1.5">
                                <User class="w-3.5 h-3.5 text-sky-600" />
                                <span>{{ order.customer?.name || 'Pelanggan' }}</span>
                            </p>
                            <p v-if="order.customer?.phone" class="text-[11px] text-slate-600 flex items-center gap-1.5">
                                <Phone class="w-3 h-3 text-slate-400" />
                                <span>{{ order.customer.phone }}</span>
                            </p>
                            <p v-if="order.customer?.address" class="text-[11px] text-slate-600 flex items-start gap-1.5">
                                <MapPin class="w-3 h-3 text-slate-400 mt-0.5 shrink-0" />
                                <span>{{ order.customer.address }}</span>
                            </p>
                            <div v-if="buildGoogleMapsRouteUrl(order.customer)" class="pt-1">
                                <a
                                    :href="buildGoogleMapsRouteUrl(order.customer)"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-[11px] font-black transition"
                                >
                                    <Navigation class="w-3.5 h-3.5" />
                                    <span>Buka Rute Google Maps</span>
                                </a>
                            </div>
                        </div>

                        <div class="bg-slate-50 border border-slate-100 rounded-2xl p-3 space-y-1">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Daftar Barang</p>
                            <div v-for="item in order.items" :key="item.id" class="flex justify-between text-[11px]">
                                <span class="text-slate-700 font-semibold truncate pr-2">
                                    {{ item.product?.name }} ({{ item.qty }} {{ item.unit?.unit_name }})
                                </span>
                                <span v-if="item.status === 'out_of_stock'" class="text-rose-600 font-bold shrink-0">Kosong</span>
                                <span v-else class="font-bold text-slate-900 shrink-0">{{ formatRupiah(item.subtotal) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-1">
                        <p class="text-[11px] text-slate-500">
                            Sales: <strong class="text-slate-800">{{ order.sales?.name || '-' }}</strong>
                            &bull; Driver: <strong class="text-sky-700">{{ order.driver?.name || 'Belum ditugaskan' }}</strong>
                        </p>

                        <button
                            @click="openConfirmModal(order)"
                            type="button"
                            class="px-4 py-2.5 rounded-2xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-black flex items-center justify-center gap-2 transition shadow-sm cursor-pointer active:scale-95"
                        >
                            <CheckCircle2 class="w-4 h-4" />
                            <span>Konfirmasi Diterima & Bayar</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Completed Deliveries -->
            <div v-else class="space-y-3">
                <div v-if="!completedDeliveries || completedDeliveries.length === 0" class="bg-white border border-slate-200 rounded-3xl p-12 text-center space-y-2">
                    <CheckCircle2 class="w-10 h-10 text-slate-300 mx-auto" />
                    <p class="text-sm font-bold text-slate-700">Belum ada riwayat pengiriman selesai</p>
                </div>

                <div
                    v-for="order in completedDeliveries"
                    :key="order.id"
                    class="bg-white border border-slate-200 rounded-3xl p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                >
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-mono text-xs font-black text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-lg">
                                {{ order.so_number }}
                            </span>
                            <span class="text-xs font-bold text-slate-900">{{ order.customer?.name }}</span>
                            <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200">
                                {{ order.payment_type }}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500">
                            Dikonfirmasi oleh: <strong>{{ order.delivered_by_user?.name || order.driver?.name || '-' }}</strong>
                            &bull; {{ order.delivered_at ? new Date(order.delivered_at).toLocaleString('id-ID') : formatDate(order.updated_at) }}
                        </p>
                        <p v-if="order.delivery_notes" class="text-[11px] text-slate-500 italic">Catatan: {{ order.delivery_notes }}</p>
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <a
                            v-if="order.delivery_proof_path"
                            :href="order.delivery_proof_path"
                            target="_blank"
                            class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold"
                        >
                            Lihat Bukti Foto
                        </a>
                        <div class="text-right">
                            <p class="text-sm font-black text-slate-900">{{ formatRupiah(order.total_amount) }}</p>
                            <p class="text-[10px] text-emerald-700 font-bold">Dibayar: {{ formatRupiah(order.paid_amount) }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Konfirmasi Diterima & Pembayaran -->
        <div v-if="isConfirmModalOpen && selectedOrder" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white border border-slate-200 rounded-3xl w-full max-w-md shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-sky-50/70">
                    <div>
                        <h3 class="text-sm font-black text-slate-900">Konfirmasi Terima & Pembayaran</h3>
                        <p class="text-[11px] text-sky-700 font-bold">{{ selectedOrder.so_number }} &bull; {{ selectedOrder.customer?.name }}</p>
                    </div>
                    <button @click="isConfirmModalOpen = false" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <form @submit.prevent="submitConfirmation" class="p-5 space-y-4 overflow-y-auto text-xs">
                    <div class="bg-sky-50 border border-sky-200 rounded-2xl p-3.5 flex items-center justify-between">
                        <span class="font-bold text-slate-700">Total Tagihan Nota</span>
                        <span class="text-base font-black text-sky-800">{{ formatRupiah(selectedOrder.total_amount) }}</span>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Metode Pembayaran Customer</label>
                        <div class="grid grid-cols-3 gap-2">
                            <button
                                v-for="m in [
                                    { id: 'cash', label: 'Cash / Tunai' },
                                    { id: 'transfer', label: 'Transfer' },
                                    { id: 'tempo', label: 'Tempo / Bon' }
                                ]"
                                :key="m.id"
                                type="button"
                                @click="onPaymentTypeChange(m.id)"
                                :class="confirmForm.payment_type === m.id ? 'bg-sky-600 text-white border-sky-600 font-black' : 'bg-slate-50 text-slate-700 border-slate-200 font-bold'"
                                class="py-2.5 px-2 rounded-xl border text-center transition cursor-pointer"
                            >
                                {{ m.label }}
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">
                            {{ confirmForm.payment_type === 'tempo' ? 'Nominal DP / Bayar Sebagian (Rp)' : 'Nominal Diterima (Rp)' }}
                        </label>
                        <input
                            v-model.number="confirmForm.paid_amount"
                            type="number"
                            min="0"
                            :max="selectedOrder.total_amount"
                            :readonly="confirmForm.payment_type !== 'tempo'"
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm font-black text-slate-900 focus:outline-none focus:border-sky-500"
                        />
                        <p v-if="confirmForm.payment_type === 'tempo'" class="text-[10px] text-amber-700 mt-1 font-semibold">
                            Sisa {{ formatRupiah(Math.max(0, selectedOrder.total_amount - (confirmForm.paid_amount || 0))) }} akan dicatat sebagai Piutang Pelanggan.
                        </p>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Foto Bukti Terima / Nota (Opsional)</label>
                        <label class="flex items-center justify-center gap-2 p-3 border-2 border-dashed border-sky-200 hover:border-sky-400 rounded-2xl bg-sky-50/40 cursor-pointer transition">
                            <Camera class="w-4 h-4 text-sky-600" />
                            <span class="font-bold text-sky-700">{{ confirmForm.delivery_proof ? confirmForm.delivery_proof.name : 'Ambil Foto / Pilih Gambar' }}</span>
                            <input type="file" accept="image/*" capture="environment" @change="onProofSelected" class="hidden" />
                        </label>
                        <img v-if="proofPreview" :src="proofPreview" alt="Preview Bukti" class="mt-2 h-28 w-full object-cover rounded-xl border border-slate-200" />
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Catatan Pengiriman (Opsional)</label>
                        <input
                            v-model="confirmForm.delivery_notes"
                            type="text"
                            placeholder="Misal: Diterima oleh Pak Budi, galon kosong kembali 10"
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs text-slate-900 focus:outline-none focus:border-sky-500"
                        />
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2">
                        <button
                            type="button"
                            @click="isConfirmModalOpen = false"
                            class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="confirmForm.processing"
                            class="px-5 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-black flex items-center gap-1.5 cursor-pointer shadow-sm disabled:opacity-50"
                        >
                            <Check class="w-4 h-4" />
                            <span>{{ confirmForm.processing ? 'Menyimpan...' : 'Selesaikan & Catat' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </MainLayout>
</template>

