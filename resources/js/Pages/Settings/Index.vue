<script setup>
import { ref, computed } from 'vue';
import { useForm, router, usePage, Head } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import { 
    Settings, Store, Phone, MapPin, Mail, FileText, 
    CreditCard, Printer, Save, CheckCircle2, ShieldAlert,
    Sparkles, Receipt, HelpCircle, Image, Upload, Trash2,
    RefreshCw, Lock, EyeOff, ShieldCheck, KeyRound, RotateCcw,
    Tag, Plus
} from 'lucide-vue-next';

const props = defineProps({
    settings: Object,
    roleMenuMatrix: Object,
});

const page = usePage();
const allPriceTiers = computed(() => page.props.allPriceTiers || []);

const isAddTierModalOpen = ref(false);
const newTierForm = useForm({
    name: '',
    code: '',
    description: '',
    visible_roles: ['admin', 'kasir', 'sales', 'sales_canvasser'],
});

const toggleNewTierRole = (role) => {
    if (role === 'admin') return;
    const idx = newTierForm.visible_roles.indexOf(role);
    if (idx > -1) newTierForm.visible_roles.splice(idx, 1);
    else newTierForm.visible_roles.push(role);
};

const submitNewTier = () => {
    newTierForm.post('/settings/price-tiers', {
        preserveScroll: true,
        onSuccess: () => {
            isAddTierModalOpen.value = false;
            newTierForm.reset();
            newTierForm.visible_roles = ['admin', 'kasir', 'sales', 'sales_canvasser'];
        },
    });
};

const toggleTierVisibility = (tier, role) => {
    if (role === 'admin') return;
    const current = Array.isArray(tier.visible_roles) ? [...tier.visible_roles] : ['admin'];
    const idx = current.indexOf(role);
    if (idx > -1) current.splice(idx, 1);
    else current.push(role);

    router.put(`/settings/price-tiers/${tier.id}`, {
        name: tier.name,
        description: tier.description,
        sort_order: tier.sort_order,
        is_active: tier.is_active,
        visible_roles: current,
    }, { preserveScroll: true });
};

const updateTierName = (tier) => {
    router.put(`/settings/price-tiers/${tier.id}`, {
        name: tier.name,
        description: tier.description,
        sort_order: tier.sort_order,
        is_active: tier.is_active,
        visible_roles: tier.visible_roles || ['admin'],
    }, { preserveScroll: true });
};

const deleteTier = (tier) => {
    if (!confirm(`Hapus strata harga "${tier.name}"?`)) return;
    router.delete(`/settings/price-tiers/${tier.id}`, { preserveScroll: true });
};

const menuPermForm = useForm({
    permissions: {
        kasir: [...(props.roleMenuMatrix?.permissions?.kasir || [])],
        gudang: [...(props.roleMenuMatrix?.permissions?.gudang || [])],
        sales: [...(props.roleMenuMatrix?.permissions?.sales || [])],
        sales_canvasser: [...(props.roleMenuMatrix?.permissions?.sales_canvasser || [])],
        driver: [...(props.roleMenuMatrix?.permissions?.driver || [])],
    },
});

const toggleMenuRole = (roleKey, menuKey) => {
    if (roleKey === 'admin') return;
    if (!menuPermForm.permissions[roleKey]) {
        menuPermForm.permissions[roleKey] = [];
    }
    const list = menuPermForm.permissions[roleKey];
    const idx = list.indexOf(menuKey);
    if (idx > -1) {
        list.splice(idx, 1);
    } else {
        list.push(menuKey);
    }
};

const hasMenuRole = (roleKey, menuKey) => {
    if (roleKey === 'admin') return true;
    return (menuPermForm.permissions[roleKey] || []).includes(menuKey);
};

const saveMenuPermissions = () => {
    menuPermForm.post('/settings/menu-permissions', {
        preserveScroll: true,
        onSuccess: () => {
            const nextVal = menuPermForm.permissions.kasir.includes('products') ? '1' : '0';
            form.kasir_can_access_products = nextVal;
        },
    });
};

const resetMenuPermissions = () => {
    if (!confirm('Kembalikan semua hak akses menu ke pengaturan default?')) return;
    router.post('/settings/menu-permissions/reset', {}, {
        preserveScroll: true,
        onSuccess: () => {
            window.location.reload();
        },
    });
};

const logoPreview = ref(props.settings.store_logo || '/images/logo.png');
const fileInput = ref(null);

const form = useForm({
    store_name: props.settings.store_name || '',
    store_tagline: props.settings.store_tagline || '',
    store_address: props.settings.store_address || '',
    store_phone: props.settings.store_phone || '',
    store_email: props.settings.store_email || '',
    receipt_footer: props.settings.receipt_footer || '',
    invoice_terms: props.settings.invoice_terms || '',
    bank_info: props.settings.bank_info || '',
    default_print_format: props.settings.default_print_format || 'thermal',
    logo: null,
    remove_logo: false,
    kasir_can_access_products: (props.settings.kasir_can_access_products === '1' || props.settings.kasir_can_access_products === 1) ? '1' : '0',
    kasir_can_see_cost_price: (props.settings.kasir_can_see_cost_price === '1' || props.settings.kasir_can_see_cost_price === 1) ? '1' : '0',
});

const printFormats = [
    { id: 'thermal', title: 'Struk Nota Thermal (58/80mm)', desc: 'Printer kasir roll mini eceran/POS' },
    { id: 'dot_matrix', title: 'Faktur Print Dot Matrix', desc: 'Kertas continuous form rangkap 9.5 x 5.5 inch (Epson LX/LQ-310)' },
    { id: 'invoice', title: 'Invoice Standar (Kertas A4)', desc: 'Tagihan formal PDF / Printer biasa' },
];

const onLogoChange = (e) => {
    const file = e.target.files[0];
    if (file) {
        form.logo = file;
        form.remove_logo = false;
        logoPreview.value = URL.createObjectURL(file);
    }
};

const resetToDefaultLogo = () => {
    form.logo = null;
    form.remove_logo = true;
    logoPreview.value = '/images/logo.png';
    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

const triggerFileInput = () => {
    fileInput.value?.click();
};

const submit = () => {
    form.post('/settings', {
        forceFormData: true,
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Pengaturan Toko & Cetak" />
    <MainLayout>
        <div class="p-4 sm:p-6 lg:p-8 w-full space-y-6">
            <!-- Header Banner -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-black tracking-tight text-slate-900 flex items-center gap-2.5">
                        <Settings class="w-6 h-6 text-sky-500" />
                        <span>Pengaturan Toko & Format Cetak</span>
                    </h1>
                    <p class="text-xs text-slate-500 mt-1 font-medium">
                        Kelola profil identitas depo & usaha distribusi air galon, logo usaha, nomor kontak, rekening bank, serta catatan kaki nota kasir & faktur dot matrix.
                    </p>
                </div>

                <button 
                    @click="submit"
                    :disabled="form.processing"
                    class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs flex items-center gap-2 shadow-md hover:shadow-lg transition cursor-pointer active:scale-95 disabled:opacity-50 shrink-0"
                >
                    <Save class="w-4 h-4 text-sky-400" />
                    <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}</span>
                </button>
            </div>

            <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Main Form Settings (Left 2 Cols) -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- SECTION 1: Identitas Toko & Logo -->
                    <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-xs space-y-4">
                        <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                            <div class="w-8 h-8 rounded-xl bg-sky-100 text-sky-800 flex items-center justify-center font-black">
                                <Store class="w-4 h-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-black text-slate-900">Identitas & Logo Toko</h3>
                                <p class="text-[11px] text-slate-400">Informasi dan logo yang muncul pada sidebar, kop nota struk, dan faktur penjualan.</p>
                            </div>
                        </div>

                        <!-- Logo Upload Card -->
                        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 flex flex-col sm:flex-row items-center gap-4">
                            <div class="relative group w-20 h-20 bg-white border border-slate-200 rounded-2xl p-2 flex items-center justify-center shadow-xs shrink-0 overflow-hidden">
                                <img :src="logoPreview" alt="Logo Toko" class="w-full h-full object-contain" />
                            </div>
                            <div class="space-y-2 flex-1 text-center sm:text-left">
                                <div>
                                    <h4 class="text-xs font-bold text-slate-900">Logo Usaha Toko</h4>
                                    <p class="text-[11px] text-slate-500">Format JPG, PNG, WEBP, atau SVG (Maks. 2MB). Disarankan rasio 1:1.</p>
                                </div>
                                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
                                    <input 
                                        ref="fileInput" 
                                        type="file" 
                                        accept="image/png,image/jpeg,image/jpg,image/webp,image/svg+xml" 
                                        class="hidden" 
                                        @change="onLogoChange" 
                                    />
                                    <button 
                                        type="button" 
                                        @click="triggerFileInput"
                                        class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 transition cursor-pointer shadow-xs"
                                    >
                                        <Upload class="w-3.5 h-3.5 text-sky-400" />
                                        <span>Ganti Logo Toko</span>
                                    </button>
                                    <button 
                                        v-if="form.logo || props.settings.store_logo" 
                                        type="button" 
                                        @click="resetToDefaultLogo"
                                        class="px-3 py-1.5 bg-slate-200 hover:bg-rose-50 hover:text-rose-700 text-slate-700 font-bold rounded-xl text-xs flex items-center gap-1.5 transition cursor-pointer"
                                        title="Kembalikan ke logo default"
                                    >
                                        <RefreshCw class="w-3.5 h-3.5" />
                                        <span>Reset ke Default</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3.5 text-xs">
                            <div>
                                <label class="block text-slate-700 font-bold mb-1">Nama Toko</label>
                                <input 
                                    v-model="form.store_name" 
                                    type="text" 
                                    required
                                    placeholder="Contoh: PODO MORO MINERAL"
                                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-900 font-bold focus:outline-none focus:border-sky-500 focus:bg-white transition"
                                />
                            </div>

                            <div>
                                <label class="block text-slate-700 font-bold mb-1">Slogan / Tagline Usaha</label>
                                <input 
                                    v-model="form.store_tagline" 
                                    type="text" 
                                    placeholder="Contoh: Distribusi Air Minum Galon, Botol & Air Kemasan Higienis"
                                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-900 focus:outline-none focus:border-sky-500 focus:bg-white transition"
                                />
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label class="block text-slate-700 font-bold mb-1">Nomor Telepon / WhatsApp</label>
                                    <input 
                                        v-model="form.store_phone" 
                                        type="text" 
                                        required
                                        placeholder="Contoh: 0812-3456-7890"
                                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-900 focus:outline-none focus:border-sky-500 focus:bg-white transition"
                                    />
                                </div>
                                <div>
                                    <label class="block text-slate-700 font-bold mb-1">Email Toko (Opsional)</label>
                                    <input 
                                        v-model="form.store_email" 
                                        type="email" 
                                        placeholder="Contoh: podomoromineral@gmail.com"
                                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-slate-900 focus:outline-none focus:border-sky-500 focus:bg-white transition"
                                    />
                                </div>
                            </div>

                            <div>
                                <label class="block text-slate-700 font-bold mb-1">Alamat Lengkap Toko</label>
                                <textarea 
                                    v-model="form.store_address" 
                                    rows="2" 
                                    required
                                    placeholder="Contoh: Jl. Raya Utama No. 88, Depo Air Minum Podo Moro"
                                    class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-slate-900 focus:outline-none focus:border-sky-500 focus:bg-white transition text-xs"
                                ></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 2: Rekening Bank Pembayaran -->
                    <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-xs space-y-4">
                        <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                            <div class="w-8 h-8 rounded-xl bg-blue-100 text-blue-800 flex items-center justify-center font-black">
                                <CreditCard class="w-4 h-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-black text-slate-900">Rekening Pembayaran Bank (Transfer & Tempo)</h3>
                                <p class="text-[11px] text-slate-400">Dicantumkan pada lembar Invoice A4 dan Faktur Penjualan Dot Matrix.</p>
                            </div>
                        </div>

                        <div class="text-xs space-y-1">
                            <label class="block text-slate-700 font-bold mb-1">Daftar Rekening Bank (Bisa beberapa baris)</label>
                            <textarea 
                                v-model="form.bank_info" 
                                rows="3" 
                                placeholder="BCA: 8830-123-456 a.n. PODO MORO MINERAL&#10;MANDIRI: 137-00-9876543-2 a.n. PODO MORO MINERAL"
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-slate-900 font-mono text-xs focus:outline-none focus:border-sky-500 focus:bg-white transition"
                            ></textarea>
                            <p class="text-[10px] text-slate-400">Tips: Buat 1 baris per rekening untuk keterbacaan yang rapi saat dicetak.</p>
                        </div>
                    </div>

                    <!-- SECTION 3: Catatan Kaki & Syarat Ketentuan Nota -->
                    <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-xs space-y-4">
                        <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                            <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-black">
                                <FileText class="w-4 h-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-black text-slate-900">Catatan Kaki Nota & Syarat Faktur</h3>
                                <p class="text-[11px] text-slate-400">Pesan penutup struk thermal dan klausul hukum/ketentuan retur faktur.</p>
                            </div>
                        </div>

                        <div class="space-y-4 text-xs">
                            <div>
                                <label class="block text-slate-700 font-bold mb-1">Catatan Kaki Struk Thermal (Receipt Footer)</label>
                                <textarea 
                                    v-model="form.receipt_footer" 
                                    rows="3" 
                                    placeholder="Contoh: Terima kasih atas kunjungan Anda!&#10;Barang yang sudah dibeli dapat ditukar maksimal 3 hari..."
                                    class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-slate-900 text-xs focus:outline-none focus:border-sky-500 focus:bg-white transition"
                                ></textarea>
                            </div>

                            <div>
                                <label class="block text-slate-700 font-bold mb-1">Syarat & Ketentuan Faktur Dot Matrix / Invoice A4</label>
                                <textarea 
                                    v-model="form.invoice_terms" 
                                    rows="4" 
                                    placeholder="1. Pembayaran tempo wajib dilunasi sebelum tanggal jatuh tempo.&#10;2. Barang yang sudah diterima dalam kondisi baik..."
                                    class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-slate-900 text-xs focus:outline-none focus:border-sky-500 focus:bg-white transition"
                                ></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 3: Hak Akses & Privasi Akun Kasir -->
                    <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-xs space-y-5">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center font-black">
                                    <ShieldCheck class="w-4 h-4" />
                                </div>
                                <div>
                                    <h3 class="text-sm font-black text-slate-900">Hak Akses & Privasi Akun Kasir</h3>
                                    <p class="text-[11px] text-slate-400">Batasi menu & informasi sensitif untuk peran kasir.</p>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-100">
                                Keamanan
                            </span>
                        </div>

                        <div class="space-y-4">
                            <!-- Toggle 1: Akses Menu Master Produk -->
                            <div class="p-4 rounded-2xl border transition" :class="form.kasir_can_access_products === '1' ? 'border-sky-300 bg-sky-50/40' : 'border-slate-200 bg-slate-50/50'">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2">
                                            <Lock class="w-4 h-4 text-slate-600" />
                                            <span class="text-xs font-bold text-slate-900">Beri Akses Master Produk & Stok</span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 leading-relaxed">
                                            Bila dinonaktifkan (default), akun Kasir tidak dapat melihat menu Master Produk di navigasi dan dilarang mengakses halaman produk secara langsung.
                                        </p>
                                    </div>
                                    <button 
                                        type="button" 
                                        @click="form.kasir_can_access_products = (form.kasir_can_access_products === '1' ? '0' : '1')"
                                        :class="form.kasir_can_access_products === '1' ? 'bg-sky-500 text-white' : 'bg-slate-200 text-slate-600'"
                                        class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none"
                                    >
                                        <span 
                                            :class="form.kasir_can_access_products === '1' ? 'translate-x-5' : 'translate-x-0'"
                                            class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                                        />
                                    </button>
                                </div>
                            </div>

                            <!-- Toggle 2: Visibilitas HPP (Harga Pokok Penjualan / Modal) -->
                            <div class="p-4 rounded-2xl border transition" :class="form.kasir_can_see_cost_price === '1' ? 'border-sky-300 bg-sky-50/40' : 'border-slate-200 bg-slate-50/50'">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2">
                                            <EyeOff class="w-4 h-4 text-slate-600" />
                                            <span class="text-xs font-bold text-slate-900">Izinkan Kasir Melihat HPP (Harga Modal)</span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 leading-relaxed">
                                            Bila dinonaktifkan (default), kolom HPP / Modal disembunyikan dan di-strip secara aman dari respon server, sehingga Kasir tidak dapat mengetahui harga modal toko.
                                        </p>
                                    </div>
                                    <button 
                                        type="button" 
                                        @click="form.kasir_can_see_cost_price = (form.kasir_can_see_cost_price === '1' ? '0' : '1')"
                                        :class="form.kasir_can_see_cost_price === '1' ? 'bg-sky-500 text-white' : 'bg-slate-200 text-slate-600'"
                                        class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none"
                                    >
                                        <span 
                                            :class="form.kasir_can_see_cost_price === '1' ? 'translate-x-5' : 'translate-x-0'"
                                            class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                                        />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Format Cetak & Live Simulation -->
                <div class="space-y-6">
                    <!-- Format Cetak Default Selector -->
                    <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-xs space-y-4">
                        <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                            <div class="w-8 h-8 rounded-xl bg-purple-100 text-purple-800 flex items-center justify-center font-black">
                                <Printer class="w-4 h-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-black text-slate-900">Format Cetak Utama</h3>
                                <p class="text-[11px] text-slate-400">Pilihan printer kasir standar saat transaksi selesai.</p>
                            </div>
                        </div>

                        <div class="space-y-2.5">
                            <label 
                                v-for="fmt in printFormats" 
                                :key="fmt.id"
                                :class="[
                                    form.default_print_format === fmt.id ? 'border-sky-500 bg-sky-50/60 ring-2 ring-sky-500/20' : 'border-slate-200 hover:border-slate-300 bg-slate-50/50',
                                    'p-3.5 rounded-2xl border flex items-start gap-3 cursor-pointer transition'
                                ]"
                                @click="form.default_print_format = fmt.id"
                            >
                                <input 
                                    type="radio" 
                                    :value="fmt.id" 
                                    v-model="form.default_print_format" 
                                    class="mt-0.5 text-sky-600 focus:ring-sky-500" 
                                />
                                <div>
                                    <p class="text-xs font-bold text-slate-900">{{ fmt.title }}</p>
                                    <p class="text-[10px] text-slate-500">{{ fmt.desc }}</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Live Simulation Preview of Thermal Footer -->
                    <div class="bg-slate-900 text-white rounded-3xl p-5 shadow-xl space-y-3">
                        <div class="flex items-center justify-between text-xs border-b border-slate-800 pb-2">
                            <span class="text-[11px] font-bold text-sky-400 flex items-center gap-1.5">
                                <Receipt class="w-3.5 h-3.5" />
                                <span>Simulasi Tampilan Struk</span>
                            </span>
                            <span class="text-[9px] font-mono text-slate-400 uppercase">Live Preview</span>
                        </div>

                        <div class="bg-white text-slate-900 rounded-xl p-4 font-mono text-[10px] space-y-2 shadow-inner border border-slate-300">
                            <div class="text-center border-b border-dashed border-slate-300 pb-2">
                                <p class="font-black text-xs uppercase">{{ form.store_name || 'NAMA TOKO' }}</p>
                                <p class="text-[8px] text-slate-500">{{ form.store_tagline || 'Tagline Toko' }}</p>
                                <p class="text-[8px] text-slate-500 mt-0.5">{{ form.store_address }}</p>
                                <p class="text-[8px] text-slate-700 font-bold">Telp: {{ form.store_phone }}</p>
                            </div>

                            <div class="space-y-1 py-1 text-[9px]">
                                <div class="flex justify-between">
                                    <span>2x Galon Podo Moro 19L</span>
                                    <span class="font-bold">Rp 14.500</span>
                                </div>
                                <div class="flex justify-between">
                                    <span>1x Air Botol 600ml (Dus)</span>
                                    <span class="font-bold">Rp 76.000</span>
                                </div>
                                <div class="flex justify-between border-t border-slate-200 pt-1 font-bold">
                                    <span>TOTAL</span>
                                    <span>Rp 90.500</span>
                                </div>
                            </div>

                            <div class="text-center border-t border-dashed border-slate-300 pt-2 text-[8px] text-slate-600 whitespace-pre-line leading-tight">
                                {{ form.receipt_footer || 'Catatan kaki nota thermal' }}
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <!-- Manajemen Hak Akses Menu per Role (Dinamis) -->
            <div v-if="roleMenuMatrix" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-xs space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-sky-50 border border-sky-200 text-sky-600 flex items-center justify-center shrink-0">
                            <KeyRound class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-sm font-black text-slate-900">Manajemen Menu & Hak Akses per Role</h3>
                            <p class="text-[11px] text-slate-500">
                                Atur menu yang tampil di sidebar dan boleh diakses oleh masing-masing role secara dinamis. Perubahan langsung berlaku di navigasi maupun proteksi URL.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            type="button"
                            @click="resetMenuPermissions"
                            class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold flex items-center gap-1.5 transition cursor-pointer"
                        >
                            <RotateCcw class="w-3.5 h-3.5" />
                            <span>Reset Default</span>
                        </button>
                        <button
                            type="button"
                            @click="saveMenuPermissions"
                            :disabled="menuPermForm.processing"
                            class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-black flex items-center gap-1.5 transition shadow-sm cursor-pointer disabled:opacity-50"
                        >
                            <Save class="w-3.5 h-3.5" />
                            <span>Simpan Hak Akses Menu</span>
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/80 text-slate-600">
                                <th class="text-left font-black py-3 px-4 rounded-tl-xl">Nama Menu / Modul</th>
                                <th
                                    v-for="role in roleMenuMatrix.roles"
                                    :key="role.key"
                                    class="text-center font-black py-3 px-3 min-w-[110px]"
                                >
                                    <span>{{ role.label }}</span>
                                    <span v-if="role.locked" class="block text-[9px] font-semibold text-sky-600">Full Akses</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="menu in roleMenuMatrix.menus"
                                :key="menu.key"
                                class="hover:bg-sky-50/30 transition"
                            >
                                <td class="py-2.5 px-4">
                                    <p class="font-bold text-slate-900">{{ menu.label }}</p>
                                    <p class="text-[10px] text-slate-400 font-mono">{{ menu.href }}</p>
                                </td>
                                <td
                                    v-for="role in roleMenuMatrix.roles"
                                    :key="role.key"
                                    class="py-2.5 px-3 text-center"
                                >
                                    <button
                                        type="button"
                                        :disabled="role.locked"
                                        @click="toggleMenuRole(role.key, menu.key)"
                                        :class="[
                                            hasMenuRole(role.key, menu.key)
                                                ? (role.locked ? 'bg-sky-200 text-sky-800 cursor-not-allowed' : 'bg-sky-600 hover:bg-sky-700 text-white cursor-pointer')
                                                : 'bg-slate-200 hover:bg-slate-300 text-slate-500 cursor-pointer',
                                            'w-7 h-7 rounded-lg inline-flex items-center justify-center transition font-black text-xs shadow-2xs'
                                        ]"
                                        :title="role.locked ? 'Admin selalu memiliki akses penuh' : `Toggle akses ${menu.label} untuk ${role.label}`"
                                    >
                                        <CheckCircle2 v-if="hasMenuRole(role.key, menu.key)" class="w-4 h-4" />
                                        <span v-else class="text-[10px]">&mdash;</span>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Manajemen Strata Harga & Visibilitas per Role (Dinamis) -->
            <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-xs space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-sky-50 border border-sky-200 text-sky-600 flex items-center justify-center shrink-0">
                            <Tag class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-sm font-black text-slate-900">Manajemen Strata Harga &amp; Visibilitas Role</h3>
                            <p class="text-[11px] text-slate-500">
                                Atur daftar kategori/strata harga secara dinamis serta tentukan role mana saja yang bisa melihat/memilih strata tersebut (misal Reseller 1–4 hanya untuk Owner/Admin).
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="isAddTierModalOpen = true"
                        class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-black flex items-center gap-1.5 transition shadow-sm cursor-pointer shrink-0"
                    >
                        <Plus class="w-4 h-4" />
                        <span>Tambah Strata Harga</span>
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/80 text-slate-600">
                                <th class="text-left font-black py-3 px-4">Nama Strata Harga</th>
                                <th class="text-left font-black py-3 px-3">Kode</th>
                                <th class="text-center font-black py-3 px-3">Owner / Admin</th>
                                <th class="text-center font-black py-3 px-3">Kasir</th>
                                <th class="text-center font-black py-3 px-3">Sales TO</th>
                                <th class="text-center font-black py-3 px-3">Sales Canvasser</th>
                                <th class="text-center font-black py-3 px-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="tier in allPriceTiers" :key="tier.id" class="hover:bg-sky-50/30 transition">
                                <td class="py-2.5 px-4">
                                    <div class="flex items-center gap-2">
                                        <input
                                            v-model="tier.name"
                                            type="text"
                                            class="bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-900 focus:outline-none focus:border-sky-500 w-48"
                                        />
                                        <button
                                            type="button"
                                            @click="updateTierName(tier)"
                                            class="px-2.5 py-1.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-[10px] font-bold cursor-pointer"
                                            title="Simpan perubahan nama"
                                        >
                                            Simpan
                                        </button>
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 font-mono text-[11px] text-slate-500">{{ tier.code }}</td>
                                <td class="py-2.5 px-3 text-center">
                                    <span class="w-7 h-7 rounded-lg inline-flex items-center justify-center bg-sky-200 text-sky-800 cursor-not-allowed" title="Owner / Admin selalu melihat semua strata">
                                        <CheckCircle2 class="w-4 h-4" />
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    <button
                                        type="button"
                                        @click="toggleTierVisibility(tier, 'kasir')"
                                        :class="(tier.visible_roles || []).includes('kasir') ? 'bg-sky-600 hover:bg-sky-700 text-white' : 'bg-slate-200 hover:bg-slate-300 text-slate-500'"
                                        class="w-7 h-7 rounded-lg inline-flex items-center justify-center transition cursor-pointer"
                                    >
                                        <CheckCircle2 v-if="(tier.visible_roles || []).includes('kasir')" class="w-4 h-4" />
                                        <span v-else class="text-[10px]">&mdash;</span>
                                    </button>
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    <button
                                        type="button"
                                        @click="toggleTierVisibility(tier, 'sales')"
                                        :class="(tier.visible_roles || []).includes('sales') ? 'bg-sky-600 hover:bg-sky-700 text-white' : 'bg-slate-200 hover:bg-slate-300 text-slate-500'"
                                        class="w-7 h-7 rounded-lg inline-flex items-center justify-center transition cursor-pointer"
                                    >
                                        <CheckCircle2 v-if="(tier.visible_roles || []).includes('sales')" class="w-4 h-4" />
                                        <span v-else class="text-[10px]">&mdash;</span>
                                    </button>
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    <button
                                        type="button"
                                        @click="toggleTierVisibility(tier, 'sales_canvasser')"
                                        :class="(tier.visible_roles || []).includes('sales_canvasser') ? 'bg-sky-600 hover:bg-sky-700 text-white' : 'bg-slate-200 hover:bg-slate-300 text-slate-500'"
                                        class="w-7 h-7 rounded-lg inline-flex items-center justify-center transition cursor-pointer"
                                    >
                                        <CheckCircle2 v-if="(tier.visible_roles || []).includes('sales_canvasser')" class="w-4 h-4" />
                                        <span v-else class="text-[10px]">&mdash;</span>
                                    </button>
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    <button
                                        v-if="tier.code !== 'ecer'"
                                        type="button"
                                        @click="deleteTier(tier)"
                                        class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50 cursor-pointer"
                                        title="Hapus Strata"
                                    >
                                        <Trash2 class="w-4 h-4" />
                                    </button>
                                    <span v-else class="text-[10px] text-slate-400">Default</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modal Tambah Strata Harga Baru -->
        <div v-if="isAddTierModalOpen" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white border border-slate-200 rounded-3xl w-full max-w-md shadow-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-sky-50/60">
                    <h3 class="text-sm font-black text-slate-900">Tambah Strata Harga Baru</h3>
                    <button @click="isAddTierModalOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer text-xs font-bold">Tutup</button>
                </div>

                <form @submit.prevent="submitNewTier" class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nama Strata Harga</label>
                        <input v-model="newTierForm.name" required placeholder="Misal: Reseller 5 / Agen Khusus" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 font-bold text-slate-900 focus:outline-none focus:border-sky-500" />
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kode Unik (Opsional)</label>
                        <input v-model="newTierForm.code" placeholder="Otomatis jika dikosongkan" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 font-mono text-slate-900 focus:outline-none focus:border-sky-500" />
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Tampil di Role Mana Saja?</label>
                        <div class="flex flex-wrap gap-2">
                            <span class="px-3 py-1.5 rounded-xl bg-sky-100 text-sky-800 font-bold border border-sky-200">Owner / Admin (Selalu)</span>
                            <button
                                v-for="r in ['kasir', 'sales', 'sales_canvasser']"
                                :key="r"
                                type="button"
                                @click="toggleNewTierRole(r)"
                                :class="newTierForm.visible_roles.includes(r) ? 'bg-sky-600 text-white border-sky-600 font-black' : 'bg-slate-100 text-slate-600 border-slate-200 font-bold'"
                                class="px-3 py-1.5 rounded-xl border uppercase cursor-pointer transition"
                            >
                                {{ r }}
                            </button>
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" @click="isAddTierModalOpen = false" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                        <button type="submit" :disabled="newTierForm.processing" class="px-5 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-black cursor-pointer">
                            Simpan Strata
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </MainLayout>
</template>
