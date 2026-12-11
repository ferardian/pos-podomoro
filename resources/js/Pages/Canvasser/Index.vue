<script setup>
import { ref, computed, watch } from 'vue';
import { Head, useForm, usePage, router } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import { resolvePriceTiers, getTierLabel as _getTierLabel, getUnitPriceByTier, normalizeTierCode } from '@/utils/priceTiers';
import {
    Truck, ShoppingBag, Search, Plus, Minus, Trash2, Printer,
    CheckCircle2, UserPlus, MapPin, Package, Receipt, Wallet,
    MessageCircle, X, CreditCard, Banknote, Clock, RefreshCw, Target, Sparkles
} from 'lucide-vue-next';

const props = defineProps({
    activeLocation: Object,
    canvasserLocations: Array,
    products: Array,
    customers: Array,
    followUpSummary: Object,
    recentSales: Array,
    todaySummary: Object,
    myTarget: Object,
    user: Object,
    settings: Object,
});

const showFollowUpPanel = ref(false);
const buildWaFollowUpUrl = (cust) => {
    const storeName = props.settings?.store_name || 'PODO MORO MINERAL';
    const rawPhone = (cust.phone || '').replace(/[^0-9]/g, '');
    const waPhone = rawPhone.startsWith('0') ? '62' + rawPhone.slice(1) : rawPhone;
    const msg = `Halo *${cust.name}*, kami dari *${storeName}* ingin menanyakan apakah stok air minum / galon sudah perlu diisi kembali? Jika ada pesanan silakan kabari kami ya. Terima kasih!`;
    return waPhone
        ? `https://wa.me/${waPhone}?text=${encodeURIComponent(msg)}`
        : `https://wa.me/?text=${encodeURIComponent(msg)}`;
};

const page = usePage();
const PRICE_TIERS = computed(() => resolvePriceTiers(page.props.priceTiers));
const getTierLabel = (tier) => _getTierLabel(tier, page.props.allPriceTiers || page.props.priceTiers);
const selectedStrata = ref(PRICE_TIERS.value[0]?.id || 'ecer');

const activeTab = ref('pos'); // 'pos' | 'stock' | 'history'
const searchQuery = ref('');
const customerSearch = ref('');
const showCustomerDropdown = ref(false);
const selectedCustomerId = ref('');

const selectCustomer = (cust) => {
    selectedCustomerId.value = cust.id;
    customerSearch.value = '';
    showCustomerDropdown.value = false;
};

const clearCustomer = () => {
    selectedCustomerId.value = '';
    customerSearch.value = '';
    showCustomerDropdown.value = true;
};
const selectedLocationId = ref(props.activeLocation?.id || '');
const cart = ref([]); // { product, unit, qty, unit_price, subtotal }
const paymentType = ref('cash');
const paidAmount = ref(0);
const notes = ref('');

// Modal states
const showInvoiceModal = ref(false);
const activeInvoiceOrder = ref(null);
const printFormat = ref('thermal'); // 'thermal' | 'a4'
const showNewCustomerModal = ref(false);

const newCustomerForm = useForm({
    name: '',
    phone: '',
    address: '',
    tier: PRICE_TIERS.value[0]?.id || 'ecer',
    latitude: '',
    longitude: '',
});

const isSubmitting = ref(false);

const formatRupiah = (val) => {
    const num = Number(val) || 0;
    return 'Rp ' + num.toLocaleString('id-ID');
};

// Auto-buka modal cetak invoice setelah transaksi berhasil disimpan
watch(
    () => page.props.flash?.canvasser_invoice,
    (newInv) => {
        if (newInv) {
            activeInvoiceOrder.value = newInv;
            showInvoiceModal.value = true;
        }
    },
    { immediate: true }
);

const selectedCustomer = computed(() => {
    return (props.customers || []).find(c => Number(c.id) === Number(selectedCustomerId.value)) || null;
});

const filteredCustomers = computed(() => {
    const q = customerSearch.value.trim().toLowerCase();
    if (!q) return props.customers || [];
    return (props.customers || []).filter(c =>
        (c.name || '').toLowerCase().includes(q) ||
        (c.phone || '').toLowerCase().includes(q) ||
        (c.address || '').toLowerCase().includes(q)
    );
});

const filteredProducts = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    let list = props.products || [];
    if (q) {
        list = list.filter(p =>
            (p.name || '').toLowerCase().includes(q) ||
            (p.sku || '').toLowerCase().includes(q)
        );
    }
    // Urutkan produk yang punya stok di mobil kanvas di atas
    return [...list].sort((a, b) => (Number(b.canvasser_stock) || 0) - (Number(a.canvasser_stock) || 0));
});

const stockedProducts = computed(() => {
    return (props.products || []).filter(p => Number(p.canvasser_stock) > 0);
});

// Resolusi harga unit sesuai strata aktif (Ecer, Retail, Strata, dll)
const resolveUnitPrice = (unit, tierCode = null) => {
    const code = tierCode || selectedStrata.value || 'ecer';
    return getUnitPriceByTier(unit, code);
};

// Sinkronkan strata saat pelanggan diganti, jika strata pelanggan tersedia untuk role ini
watch(selectedCustomer, (cust) => {
    if (cust?.tier) {
        const normalized = normalizeTierCode(cust.tier);
        if (PRICE_TIERS.value.some(t => t.id === normalized)) {
            selectedStrata.value = normalized;
        }
    }
});

// Hitung ulang harga keranjang setiap kali strata harga diubah
watch(selectedStrata, (tierCode) => {
    cart.value.forEach(item => {
        item.unit_price = resolveUnitPrice(item.unit, tierCode);
        item.subtotal = Number(item.qty) * Number(item.unit_price);
    });
});

const addToCart = (product) => {
    const availableStock = Number(product.canvasser_stock) || 0;
    if (availableStock <= 0) {
        alert(`Stok "${product.name}" di mobil kanvas kosong. Silakan lakukan mutasi stok dari gudang terlebih dahulu.`);
        return;
    }

    const defaultUnit = product.units?.find(u => u.is_default) || product.units?.[0];
    if (!defaultUnit) {
        alert(`Produk "${product.name}" belum memiliki satuan.`);
        return;
    }

    const unitPrice = resolveUnitPrice(defaultUnit, selectedStrata.value);

    const existing = cart.value.find(
        c => c.product.id === product.id && c.unit.id === defaultUnit.id
    );

    const conv = Number(defaultUnit.conversion_ratio) || 1;
    const currentUsedBase = cart.value
        .filter(c => c.product.id === product.id)
        .reduce((sum, c) => sum + Number(c.qty) * (Number(c.unit.conversion_ratio) || 1), 0);

    if (currentUsedBase + conv > availableStock) {
        alert(`Stok di mobil hanya tersisa ${availableStock} unit dasar.`);
        return;
    }

    if (existing) {
        existing.qty = Number(existing.qty) + 1;
        existing.subtotal = existing.qty * existing.unit_price;
    } else {
        cart.value.push({
            product,
            unit: defaultUnit,
            qty: 1,
            unit_price: unitPrice,
            subtotal: unitPrice,
        });
    }
};

const changeCartUnit = (item, unitId) => {
    const newUnit = item.product.units?.find(u => Number(u.id) === Number(unitId));
    if (!newUnit) return;
    item.unit = newUnit;
    item.unit_price = resolveUnitPrice(newUnit, selectedStrata.value);
    item.subtotal = Number(item.qty) * item.unit_price;
};

const updateCartQty = (idx, delta) => {
    const item = cart.value[idx];
    if (!item) return;
    const nextQty = Number(item.qty) + delta;
    if (nextQty <= 0) {
        cart.value.splice(idx, 1);
        return;
    }

    const availableStock = Number(item.product.canvasser_stock) || 0;
    const otherUsedBase = cart.value
        .filter((c, i) => i !== idx && c.product.id === item.product.id)
        .reduce((sum, c) => sum + Number(c.qty) * (Number(c.unit.conversion_ratio) || 1), 0);
    const nextBase = nextQty * (Number(item.unit.conversion_ratio) || 1);

    if (otherUsedBase + nextBase > availableStock) {
        alert(`Melebihi stok di mobil kanvas (tersisa ${availableStock}).`);
        return;
    }

    item.qty = nextQty;
    item.subtotal = nextQty * Number(item.unit_price);
};

const setCartQty = (idx, rawVal) => {
    const item = cart.value[idx];
    if (!item) return;
    const parsed = parseFloat(rawVal);
    if (isNaN(parsed) || parsed <= 0) {
        cart.value.splice(idx, 1);
        return;
    }

    const nextQty = Number(parsed.toFixed(2));
    const availableStock = Number(item.product.canvasser_stock) || 0;
    const otherUsedBase = cart.value
        .filter((c, i) => i !== idx && c.product.id === item.product.id)
        .reduce((sum, c) => sum + Number(c.qty) * (Number(c.unit.conversion_ratio) || 1), 0);
    const nextBase = nextQty * (Number(item.unit.conversion_ratio) || 1);

    if (otherUsedBase + nextBase > availableStock) {
        alert(`Melebihi stok di mobil kanvas (tersisa ${availableStock}).`);
        return;
    }

    item.qty = nextQty;
    item.subtotal = nextQty * Number(item.unit_price);
};

const removeCartItem = (idx) => {
    cart.value.splice(idx, 1);
};

const cartTotal = computed(() => {
    return cart.value.reduce((sum, item) => sum + Number(item.subtotal || 0), 0);
});

watch(cartTotal, (val) => {
    if (paymentType.value !== 'tempo') {
        paidAmount.value = val;
    }
});

watch(paymentType, (val) => {
    if (val === 'tempo') {
        paidAmount.value = 0;
    } else {
        paidAmount.value = cartTotal.value;
    }
});

const submitSale = () => {
    if (!props.activeLocation?.id) {
        alert('Lokasi mobil kanvas belum tersedia. Hubungi Admin.');
        return;
    }
    if (!selectedCustomerId.value) {
        alert('Pilih pelanggan terlebih dahulu.');
        return;
    }
    if (cart.value.length === 0) {
        alert('Keranjang masih kosong.');
        return;
    }

    isSubmitting.value = true;
    router.post('/canvasser/sell', {
        customer_id: selectedCustomerId.value,
        location_id: props.activeLocation.id,
        payment_type: paymentType.value,
        paid_amount: paymentType.value === 'tempo' ? Number(paidAmount.value || 0) : cartTotal.value,
        notes: notes.value,
        items: cart.value.map(c => ({
            product_id: c.product.id,
            product_unit_id: c.unit.id,
            qty: Number(c.qty),
            unit_price: Number(c.unit_price),
            subtotal: Number(c.subtotal),
        })),
    }, {
        preserveScroll: true,
        onSuccess: () => {
            cart.value = [];
            notes.value = '';
            paymentType.value = 'cash';
            paidAmount.value = 0;
        },
        onFinish: () => {
            isSubmitting.value = false;
        },
    });
};

const switchCanvasserLocation = () => {
    if (!selectedLocationId.value) return;
    router.get('/canvasser', { location_id: selectedLocationId.value }, { preserveState: false });
};

const detectGps = () => {
    if (!navigator.geolocation) {
        alert('Browser tidak mendukung GPS.');
        return;
    }
    navigator.geolocation.getCurrentPosition(
        (pos) => {
            newCustomerForm.latitude = pos.coords.latitude.toFixed(7);
            newCustomerForm.longitude = pos.coords.longitude.toFixed(7);
        },
        () => {
            alert('Gagal mengambil koordinat GPS. Pastikan izin lokasi aktif.');
        }
    );
};

const submitNewCustomer = () => {
    newCustomerForm.post('/customers', {
        preserveScroll: true,
        onSuccess: () => {
            showNewCustomerModal.value = false;
            newCustomerForm.reset();
        },
    });
};

const openInvoiceModal = (order) => {
    activeInvoiceOrder.value = order;
    showInvoiceModal.value = true;
};

const buildInvoicePrintHtml = (order, format) => {
    const storeName = props.settings?.store_name || 'PODO MORO MINERAL';
    const storeTagline = props.settings?.store_tagline || 'Distributor Air Minum Galon & Kemasan';
    const storeAddress = props.settings?.store_address || 'Jl. Raya Utama No. 88';
    const storePhone = props.settings?.store_phone ? `Telp/WA: ${props.settings.store_phone}` : '';
    const storeLogo = props.settings?.store_logo || '/images/logo.png';
    const receiptFooter = props.settings?.receipt_footer || 'Terima kasih atas kepercayaan Anda!';
    const bankInfo = props.settings?.bank_info || '';
    const invNum = order.transaction?.invoice_number || order.so_number;
    const custName = order.customer?.name || 'Pelanggan';
    const salesName = order.sales?.name || props.user?.name || 'Sales Canvasser';
    const locName = order.location?.name || props.activeLocation?.name || 'Mobil Kanvas';
    const dateStr = order.created_at ? new Date(order.created_at).toLocaleString('id-ID') : new Date().toLocaleString('id-ID');
    const paid = Number(order.paid_amount ?? order.transaction?.paid_amount ?? 0);
    const total = Number(order.total_amount || 0);
    const remaining = Math.max(0, total - paid);
    const payLabel = order.payment_type === 'cash' ? 'TUNAI' : (order.payment_type === 'transfer' ? 'TRANSFER' : 'TEMPO / PIUTANG');

    if (format === 'thermal') {
        const itemsHtml = (order.items || []).map(it => `
            <div style="margin-bottom: 6px;">
                <div style="font-weight: bold;">${it.product?.name || 'Produk'}</div>
                <div style="display: flex; justify-content: space-between; font-size: 11px;">
                    <span>${it.qty} ${it.unit?.unit_name || ''} x ${formatRupiah(it.unit_price)}</span>
                    <span style="font-weight: bold;">${formatRupiah(it.subtotal)}</span>
                </div>
            </div>
        `).join('');

        return `<!DOCTYPE html>
        <html lang="id"><head><meta charset="utf-8"><title>Struk ${invNum}</title>
        <style>
            @page { size: 58mm auto; margin: 2mm; }
            body { font-family: 'Courier New', monospace; font-size: 11px; width: 54mm; margin: 0 auto; color: #000; }
            .line { border-top: 1px dashed #000; margin: 6px 0; }
        </style></head><body>
            <div style="text-align: center;">
                <div style="font-weight: 900; font-size: 13px; text-transform: uppercase;">${storeName}</div>
                <div style="font-size: 10px;">${storeTagline}</div>
                <div style="font-size: 9px;">${storeAddress} ${storePhone}</div>
            </div>
            <div class="line"></div>
            <div style="font-size: 10px;">
                <div>No: <strong>${invNum}</strong></div>
                <div>Tgl: ${dateStr}</div>
                <div>Plg: <strong>${custName}</strong></div>
                <div>Sales: ${salesName} (${locName})</div>
            </div>
            <div class="line"></div>
            ${itemsHtml}
            <div class="line"></div>
            <div style="display: flex; justify-content: space-between; font-weight: bold; font-size: 12px;">
                <span>TOTAL</span><span>${formatRupiah(total)}</span>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 11px;">
                <span>BAYAR (${payLabel})</span><span>${formatRupiah(paid)}</span>
            </div>
            ${remaining > 0 ? `<div style="display: flex; justify-content: space-between; font-size: 11px; font-weight: bold;"><span>SISA PIUTANG</span><span>${formatRupiah(remaining)}</span></div>` : ''}
            ${order.notes ? `<div style="font-size: 10px; margin-top: 4px;">Ket: ${order.notes}</div>` : ''}
            <div class="line"></div>
            <div style="text-align: center; font-size: 10px;">${receiptFooter}</div>
        </body></html>`;
    }

    const rowsHtml = (order.items || []).map((it, idx) => `
        <tr style="border-bottom: 1px solid #cbd5e1;">
            <td style="padding: 8px; text-align: center;">${idx + 1}</td>
            <td style="padding: 8px;"><strong>${it.product?.name || 'Produk'}</strong></td>
            <td style="padding: 8px; text-align: center;">${it.qty} ${it.unit?.unit_name || ''}</td>
            <td style="padding: 8px; text-align: right;">${formatRupiah(it.unit_price)}</td>
            <td style="padding: 8px; text-align: right; font-weight: bold;">${formatRupiah(it.subtotal)}</td>
        </tr>
    `).join('');

    return `<!DOCTYPE html>
    <html lang="id"><head><meta charset="utf-8"><title>Invoice ${invNum}</title>
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        body { font-family: ui-sans-serif, system-ui, sans-serif; font-size: 12px; color: #0f172a; margin: 0; padding: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f1f5f9; border-top: 1px solid #cbd5e1; border-bottom: 2px solid #94a3b8; padding: 8px; text-align: left; font-size: 10px; text-transform: uppercase; }
    </style></head><body>
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 14px;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <img src="${storeLogo}" style="width: 50px; height: 50px; object-fit: contain;" />
                <div>
                    <h1 style="margin: 0; font-size: 16px; font-weight: 900;">${storeName}</h1>
                    <div style="font-size: 11px; font-weight: bold; color: #0369a1;">${storeTagline}</div>
                    <div style="font-size: 10px; color: #475569;">${storeAddress} ${storePhone}</div>
                </div>
            </div>
            <div style="text-align: right;">
                <span style="background: #0369a1; color: #fff; font-weight: 900; padding: 4px 12px; border-radius: 6px; font-size: 11px;">INVOICE CANVASSER</span>
                <div style="font-family: monospace; font-weight: bold; margin-top: 6px;">No: ${invNum}</div>
                <div style="font-size: 10px; color: #475569;">${dateStr}</div>
            </div>
        </div>
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 14px; margin-bottom: 14px; display: flex; justify-content: space-between;">
            <div>
                <div style="font-size: 10px; color: #64748b; font-weight: bold;">KEPADA PELANGGAN:</div>
                <div style="font-weight: 900; font-size: 13px;">${custName}</div>
                <div style="font-size: 11px; color: #475569;">${order.customer?.address || ''}</div>
            </div>
            <div style="text-align: right;">
                <div style="font-size: 10px; color: #64748b; font-weight: bold;">SALES / ARMADA:</div>
                <div style="font-weight: bold;">${salesName}</div>
                <div style="font-size: 11px; color: #0369a1;">${locName}</div>
            </div>
        </div>
        <table>
            <thead><tr><th style="text-align: center;">No</th><th>Nama Barang</th><th style="text-align: center;">Qty</th><th style="text-align: right;">Harga</th><th style="text-align: right;">Subtotal</th></tr></thead>
            <tbody>${rowsHtml}</tbody>
        </table>
        <div style="margin-top: 16px; display: flex; justify-content: space-between; align-items: flex-start;">
            <div style="font-size: 11px; color: #475569; max-width: 55%;">
                ${bankInfo ? `<div style="font-weight: bold; color: #0f172a; margin-bottom: 2px;">Info Pembayaran:</div><div style="white-space: pre-line;">${bankInfo}</div>` : ''}
                ${order.notes ? `<div style="margin-top: 6px;">Catatan: ${order.notes}</div>` : ''}
            </div>
            <div style="text-align: right; min-width: 220px; background: #f8fafc; padding: 10px 14px; border-radius: 8px; border: 1px solid #e2e8f0;">
                <div>Total: <strong style="font-size: 15px;">${formatRupiah(total)}</strong></div>
                <div>Dibayar (${payLabel}): <strong>${formatRupiah(paid)}</strong></div>
                ${remaining > 0 ? `<div style="color: #b91c1c;">Sisa Piutang: <strong>${formatRupiah(remaining)}</strong></div>` : '<div style="color: #047857; font-weight: bold;">STATUS: LUNAS</div>'}
            </div>
        </div>
    </body></html>`;
};

const executePrint = () => {
    if (!activeInvoiceOrder.value) return;
    const html = buildInvoicePrintHtml(activeInvoiceOrder.value, printFormat.value);
    const win = window.open('', '_blank', 'width=800,height=700');
    if (!win) {
        alert('Popup diblokir browser. Izinkan popup untuk mencetak invoice.');
        return;
    }
    win.document.open();
    win.document.write(html);
    win.document.close();
    win.focus();
    setTimeout(() => {
        win.print();
    }, 300);
};

const shareWhatsApp = (order) => {
    const storeName = props.settings?.store_name || 'PODO MORO MINERAL';
    const invNum = order.transaction?.invoice_number || order.so_number;
    const lines = [
        `*${storeName}*`,
        `Invoice Penjualan: *${invNum}*`,
        `Pelanggan: ${order.customer?.name || '-'}`,
        `---`,
        ...(order.items || []).map(it => `• ${it.product?.name} (${it.qty} ${it.unit?.unit_name || ''}) = ${formatRupiah(it.subtotal)}`),
        `---`,
        `*Total: ${formatRupiah(order.total_amount)}*`,
        `Bayar (${(order.payment_type || '').toUpperCase()}): ${formatRupiah(order.paid_amount ?? order.total_amount)}`,
        `Terima kasih!`,
    ];
    const phone = (order.customer?.phone || '').replace(/[^0-9]/g, '');
    const waPhone = phone.startsWith('0') ? '62' + phone.slice(1) : phone;
    const url = waPhone
        ? `https://wa.me/${waPhone}?text=${encodeURIComponent(lines.join('\n'))}`
        : `https://wa.me/?text=${encodeURIComponent(lines.join('\n'))}`;
    window.open(url, '_blank');
};
</script>

<template>
    <Head title="Sales Canvasser (POS Lapangan)" />

    <MainLayout>
        <div class="p-4 sm:p-6 space-y-5 max-w-7xl mx-auto">
            <!-- Header Banner -->
            <div class="bg-gradient-to-r from-sky-800 via-blue-700 to-cyan-700 rounded-3xl p-5 sm:p-6 text-white shadow-lg flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-white/15 backdrop-blur-md flex items-center justify-center shrink-0">
                        <Truck class="w-6 h-6 text-cyan-200" />
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-xl sm:text-2xl font-black tracking-tight">Sales Canvasser POS</h1>
                            <span v-if="activeLocation" class="px-2.5 py-0.5 rounded-full bg-cyan-400/20 border border-cyan-300/30 text-cyan-100 text-xs font-bold">
                                {{ activeLocation.name }}
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm text-sky-100/90 mt-0.5">
                            Jual langsung dari stok mobil kanvas &amp; cetak invoice di tempat.
                        </p>
                    </div>
                </div>

                <!-- Switcher lokasi khusus Admin -->
                <div v-if="user?.role === 'admin' && canvasserLocations?.length > 0" class="flex items-center gap-2">
                    <select
                        v-model="selectedLocationId"
                        @change="switchCanvasserLocation"
                        class="px-3 py-2 rounded-xl bg-white/15 border border-white/25 text-white text-xs font-bold focus:outline-none"
                    >
                        <option v-for="loc in canvasserLocations" :key="loc.id" :value="loc.id" class="text-slate-900">
                            {{ loc.name }}
                        </option>
                    </select>
                </div>
            </div>

            <!-- Target Progress Ringkas -->
            <div v-if="myTarget" class="bg-white rounded-2xl border border-sky-100 p-4 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                        <Target class="w-5 h-5" />
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-500 uppercase">Target Omset Bulan Ini</p>
                        <p class="text-sm font-black text-slate-900">
                            {{ formatRupiah(myTarget.achieved_amount) }} / {{ formatRupiah(myTarget.target_amount) }}
                            <span class="text-sky-600 ml-1">({{ myTarget.progress_percent }}%)</span>
                        </p>
                    </div>
                </div>
                <div class="w-full sm:w-48 h-2.5 bg-slate-100 rounded-full overflow-hidden">
                    <div
                        class="h-full bg-gradient-to-r from-sky-500 to-cyan-500 rounded-full transition-all"
                        :style="{ width: Math.min(100, myTarget.progress_percent || 0) + '%' }"
                    ></div>
                </div>
            </div>

            <!-- Reminder Follow-Up Toko Tidak Order 2-3 Minggu -->
            <div v-if="followUpSummary && followUpSummary.total_need_followup > 0" class="bg-amber-50 border border-amber-200 rounded-2xl p-3.5 space-y-2.5">
                <button
                    type="button"
                    @click="showFollowUpPanel = !showFollowUpPanel"
                    class="w-full flex items-center justify-between text-left cursor-pointer"
                >
                    <div class="flex items-center gap-2.5">
                        <Clock class="w-4 h-4 text-amber-700 shrink-0" />
                        <div>
                            <p class="text-xs font-black text-amber-950">
                                Reminder Follow-Up: {{ followUpSummary.total_need_followup }} Toko Belum Order (2–3 Minggu)
                            </p>
                            <p class="text-[10px] text-amber-800">
                                &ge;3 Minggu: {{ followUpSummary.count_3_weeks_plus }} &bull; 2 Minggu: {{ followUpSummary.count_2_weeks }} &bull; Belum Order: {{ followUpSummary.count_never_ordered }}
                            </p>
                        </div>
                    </div>
                    <span class="text-[11px] font-black text-amber-800 px-2.5 py-1 rounded-xl bg-amber-100">
                        {{ showFollowUpPanel ? 'Tutup' : 'Lihat Daftar' }}
                    </span>
                </button>

                <div v-if="showFollowUpPanel" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 max-h-60 overflow-y-auto pt-2 border-t border-amber-200/70">
                    <div
                        v-for="cust in followUpSummary.customers"
                        :key="cust.id"
                        class="bg-white rounded-xl p-2.5 border border-amber-100 flex items-center justify-between gap-2"
                    >
                        <div class="min-w-0">
                            <p class="text-xs font-black text-slate-900 truncate">{{ cust.name }}</p>
                            <p class="text-[10px] text-slate-500">
                                {{ cust.follow_up_status === 'never' ? 'Belum pernah order' : `Order terakhir ${cust.days_since_last_order} hari lalu` }}
                                &bull; <strong class="text-indigo-700">Sales: {{ cust.sales?.name || 'Belum Dipetakan' }}</strong>
                            </p>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <a
                                :href="buildWaFollowUpUrl(cust)"
                                target="_blank"
                                class="px-2 py-1 rounded-lg bg-emerald-600 text-white text-[10px] font-bold flex items-center gap-1"
                            >
                                <MessageCircle class="w-3 h-3" /> WA
                            </a>
                            <button
                                type="button"
                                @click="selectedCustomerId = cust.id; activeTab = 'pos'; showFollowUpPanel = false;"
                                class="px-2 py-1 rounded-lg bg-sky-600 text-white text-[10px] font-bold cursor-pointer"
                            >
                                Pilih
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab Navigasi -->
            <div class="flex flex-wrap gap-2 bg-white p-1.5 rounded-2xl border border-slate-200 shadow-xs">
                <button
                    @click="activeTab = 'pos'"
                    :class="activeTab === 'pos' ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50'"
                    class="flex-1 min-w-[140px] py-2.5 px-4 rounded-xl text-xs sm:text-sm font-bold flex items-center justify-center gap-2 transition cursor-pointer"
                >
                    <ShoppingBag class="w-4 h-4" />
                    <span>Jual di Tempat</span>
                </button>
                <button
                    @click="activeTab = 'stock'"
                    :class="activeTab === 'stock' ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50'"
                    class="flex-1 min-w-[140px] py-2.5 px-4 rounded-xl text-xs sm:text-sm font-bold flex items-center justify-center gap-2 transition cursor-pointer"
                >
                    <Package class="w-4 h-4" />
                    <span>Stok Mobil ({{ stockedProducts.length }})</span>
                </button>
                <button
                    @click="activeTab = 'history'"
                    :class="activeTab === 'history' ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50'"
                    class="flex-1 min-w-[140px] py-2.5 px-4 rounded-xl text-xs sm:text-sm font-bold flex items-center justify-center gap-2 transition cursor-pointer"
                >
                    <Receipt class="w-4 h-4" />
                    <span>Setoran &amp; Riwayat ({{ todaySummary?.transaction_count || 0 }})</span>
                </button>
            </div>

            <!-- TAB 1: JUAL DI TEMPAT (CANVASSER POS) -->
            <div v-if="activeTab === 'pos'" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <!-- Kiri: Pilih Pelanggan & Daftar Produk Mobil -->
                <div class="lg:col-span-7 space-y-4">
                    <!-- Pilih Pelanggan -->
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-black text-slate-700 uppercase tracking-wider">1. Pelanggan / Toko Tujuan</label>
                            <button
                                @click="showNewCustomerModal = true"
                                class="text-xs font-bold text-sky-600 hover:text-sky-700 flex items-center gap-1 cursor-pointer"
                            >
                                <UserPlus class="w-3.5 h-3.5" />
                                <span>+ Pelanggan Baru</span>
                            </button>
                        </div>

                        <div class="relative">
                            <div class="relative">
                                <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                                <input
                                    v-model="customerSearch"
                                    type="text"
                                    @focus="showCustomerDropdown = true"
                                    @input="showCustomerDropdown = true"
                                    :placeholder="selectedCustomer ? `Terpilih: ${selectedCustomer.name} (ketik untuk ganti...)` : 'Ketik nama, no. HP, atau alamat pelanggan...'"
                                    class="w-full pl-9 pr-9 py-2.5 text-xs font-medium rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:border-sky-500"
                                />
                                <button
                                    v-if="customerSearch || selectedCustomer"
                                    type="button"
                                    @click="clearCustomer"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer"
                                    title="Hapus pilihan"
                                >
                                    <X class="w-3.5 h-3.5" />
                                </button>
                            </div>

                            <!-- Hasil Pencarian Pelanggan Langsung -->
                            <div
                                v-if="showCustomerDropdown"
                                class="mt-1.5 w-full bg-white border border-slate-200 rounded-2xl shadow-lg max-h-60 overflow-y-auto divide-y divide-slate-100 z-20"
                            >
                                <div v-if="filteredCustomers.length === 0" class="p-3 text-center text-xs text-slate-400">
                                    Pelanggan "{{ customerSearch }}" tidak ditemukan.
                                </div>
                                <button
                                    v-for="cust in filteredCustomers"
                                    :key="cust.id"
                                    type="button"
                                    @click="selectCustomer(cust)"
                                    class="w-full text-left px-3.5 py-2.5 hover:bg-sky-50 transition flex items-center justify-between gap-2 cursor-pointer"
                                    :class="Number(selectedCustomerId) === Number(cust.id) ? 'bg-sky-50/80' : ''"
                                >
                                    <div class="min-w-0">
                                        <p class="text-xs font-black text-slate-900 truncate">{{ cust.name }}</p>
                                        <p class="text-[10px] text-slate-500 truncate">
                                            {{ cust.phone || 'Tanpa HP' }}
                                            <span v-if="cust.address"> &bull; {{ cust.address }}</span>
                                            <span v-if="cust.sales?.name" class="text-indigo-700 font-bold"> &bull; Sales: {{ cust.sales.name }}</span>
                                        </p>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 text-[10px] font-bold shrink-0">
                                        {{ getTierLabel(cust.tier) }}
                                    </span>
                                </button>
                            </div>
                        </div>

                        <div v-if="selectedCustomer" class="text-[11px] bg-sky-50 text-sky-900 px-3 py-2 rounded-xl flex flex-wrap items-center justify-between gap-2">
                            <span>
                                <strong>{{ selectedCustomer.name }}</strong> &bull; Strata: <span class="uppercase font-bold">{{ getTierLabel(selectedCustomer.tier) }}</span>
                                <span v-if="selectedCustomer.address"> &bull; {{ selectedCustomer.address }}</span>
                            </span>
                            <a
                                v-if="selectedCustomer.latitude && selectedCustomer.longitude"
                                :href="`https://www.google.com/maps/dir/?api=1&destination=${selectedCustomer.latitude},${selectedCustomer.longitude}`"
                                target="_blank"
                                class="inline-flex items-center gap-1 font-bold text-sky-700 underline"
                            >
                                <MapPin class="w-3 h-3" /> Rute Maps
                            </a>
                        </div>
                    </div>

                    <!-- Pilih Strata Harga (Ecer, Retail, Strata) -->
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-black text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                                <Sparkles class="w-3.5 h-3.5 text-sky-600" />
                                <span>Pilih Strata Harga Pembelian</span>
                            </span>
                            <span class="text-[10px] font-bold text-sky-700 bg-sky-50 border border-sky-200 px-2 py-0.5 rounded-full">
                                Aktif: {{ getTierLabel(selectedStrata) }}
                            </span>
                        </div>
                        <div class="grid grid-cols-3 sm:grid-cols-4 gap-2">
                            <button
                                v-for="t in PRICE_TIERS"
                                :key="t.id"
                                type="button"
                                @click="selectedStrata = t.id"
                                :class="selectedStrata === t.id ? `${t.activeClass} shadow-sm` : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                                class="py-2 px-2.5 rounded-xl border text-xs font-bold text-center transition cursor-pointer"
                            >
                                {{ t.label }}
                            </button>
                        </div>
                    </div>

                    <!-- Daftar Produk -->
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <label class="text-xs font-black text-slate-700 uppercase tracking-wider">2. Barang di Mobil Kanvas</label>
                            <div class="relative w-full sm:w-64">
                                <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                                <input
                                    v-model="searchQuery"
                                    type="text"
                                    placeholder="Cari produk..."
                                    class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-[460px] overflow-y-auto pr-1">
                            <button
                                v-for="prod in filteredProducts"
                                :key="prod.id"
                                @click="addToCart(prod)"
                                :disabled="Number(prod.canvasser_stock) <= 0"
                                class="text-left p-3 rounded-2xl border transition flex flex-col justify-between gap-2 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                                :class="Number(prod.canvasser_stock) > 0 ? 'border-slate-200 hover:border-sky-400 hover:bg-sky-50/40' : 'border-slate-100 bg-slate-50'"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-xs font-black text-slate-900 leading-snug">{{ prod.name }}</p>
                                        <p class="text-[10px] text-slate-400 font-mono">{{ prod.sku }}</p>
                                    </div>
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[10px] font-black shrink-0"
                                        :class="Number(prod.canvasser_stock) > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-500'"
                                    >
                                        Stok: {{ Number(prod.canvasser_stock) || 0 }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between pt-1 border-t border-slate-100">
                                    <span class="text-xs font-black text-sky-700">
                                        {{ formatRupiah(resolveUnitPrice(prod.units?.find(u => u.is_default) || prod.units?.[0], selectedStrata)) }}
                                    </span>
                                    <span class="text-[10px] font-bold text-sky-600 flex items-center gap-0.5">
                                        <Plus class="w-3 h-3" /> Tambah
                                    </span>
                                </div>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Kanan: Keranjang & Checkout -->
                <div class="lg:col-span-5">
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-4 sticky top-4">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <h2 class="text-sm font-black text-slate-900 flex items-center gap-2">
                                <ShoppingBag class="w-4 h-4 text-sky-600" />
                                <span>Keranjang Penjualan ({{ cart.length }})</span>
                            </h2>
                            <button
                                v-if="cart.length > 0"
                                @click="cart = []"
                                class="text-[11px] font-bold text-rose-600 hover:underline cursor-pointer"
                            >
                                Kosongkan
                            </button>
                        </div>

                        <div v-if="cart.length === 0" class="py-10 text-center text-slate-400 text-xs">
                            Klik barang di sebelah kiri untuk menambahkan ke keranjang.
                        </div>

                        <div v-else class="space-y-2.5 max-h-64 overflow-y-auto pr-1">
                            <div
                                v-for="(item, idx) in cart"
                                :key="idx"
                                class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <p class="text-xs font-black text-slate-900">{{ item.product.name }}</p>
                                    <button @click="removeCartItem(idx)" class="text-rose-500 hover:text-rose-700 cursor-pointer">
                                        <Trash2 class="w-3.5 h-3.5" />
                                    </button>
                                </div>

                                <div class="flex items-center justify-between gap-2">
                                    <select
                                        :value="item.unit.id"
                                        @change="changeCartUnit(item, $event.target.value)"
                                        class="px-2 py-1 text-[11px] font-bold rounded-lg border border-slate-200 bg-white"
                                    >
                                        <option v-for="u in item.product.units" :key="u.id" :value="u.id">
                                            {{ u.unit_name }} ({{ formatRupiah(resolveUnitPrice(u, selectedStrata)) }})
                                        </option>
                                    </select>

                                    <div class="flex items-center gap-1.5">
                                        <button
                                            @click="updateCartQty(idx, -1)"
                                            class="w-7 h-7 rounded-lg bg-white border border-slate-200 flex items-center justify-center hover:bg-slate-100 cursor-pointer"
                                        >
                                            <Minus class="w-3.5 h-3.5" />
                                        </button>
                                        <input
                                            type="number"
                                            min="0"
                                            step="any"
                                            inputmode="decimal"
                                            :value="item.qty"
                                            @focus="$event.target.select()"
                                            @change="setCartQty(idx, $event.target.value)"
                                            class="w-14 text-center text-xs font-black bg-white border border-slate-200 rounded-lg py-1 px-1 focus:outline-none focus:border-sky-500 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                                        />
                                        <button
                                            @click="updateCartQty(idx, 1)"
                                            class="w-7 h-7 rounded-lg bg-white border border-slate-200 flex items-center justify-center hover:bg-slate-100 cursor-pointer"
                                        >
                                            <Plus class="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                </div>

                                <div class="text-right text-xs font-black text-sky-700">
                                    {{ formatRupiah(item.subtotal) }}
                                </div>
                            </div>
                        </div>

                        <!-- Pembayaran -->
                        <div class="border-t border-slate-100 pt-3 space-y-3">
                            <div>
                                <label class="text-[11px] font-black text-slate-600 uppercase block mb-1.5">Metode Pembayaran</label>
                                <div class="grid grid-cols-3 gap-2">
                                    <button
                                        @click="paymentType = 'cash'"
                                        :class="paymentType === 'cash' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-700 border-slate-200'"
                                        class="py-2 px-2 rounded-xl border text-xs font-bold flex items-center justify-center gap-1 cursor-pointer"
                                    >
                                        <Banknote class="w-3.5 h-3.5" /> Tunai
                                    </button>
                                    <button
                                        @click="paymentType = 'transfer'"
                                        :class="paymentType === 'transfer' ? 'bg-sky-600 text-white border-sky-600' : 'bg-white text-slate-700 border-slate-200'"
                                        class="py-2 px-2 rounded-xl border text-xs font-bold flex items-center justify-center gap-1 cursor-pointer"
                                    >
                                        <CreditCard class="w-3.5 h-3.5" /> Transfer
                                    </button>
                                    <button
                                        @click="paymentType = 'tempo'"
                                        :class="paymentType === 'tempo' ? 'bg-amber-600 text-white border-amber-600' : 'bg-white text-slate-700 border-slate-200'"
                                        class="py-2 px-2 rounded-xl border text-xs font-bold flex items-center justify-center gap-1 cursor-pointer"
                                    >
                                        <Clock class="w-3.5 h-3.5" /> Tempo
                                    </button>
                                </div>
                            </div>

                            <div v-if="paymentType === 'tempo'">
                                <label class="text-[11px] font-bold text-slate-600 block mb-1">DP / Dibayar Sekarang (Rp)</label>
                                <input
                                    v-model.number="paidAmount"
                                    type="number"
                                    min="0"
                                    :max="cartTotal"
                                    class="w-full px-3 py-2 text-xs font-bold rounded-xl border border-slate-200"
                                />
                            </div>

                            <div>
                                <label class="text-[11px] font-bold text-slate-600 block mb-1">Catatan (Misal: Tukar Galon Kosong)</label>
                                <input
                                    v-model="notes"
                                    type="text"
                                    placeholder="Opsional..."
                                    class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200"
                                />
                            </div>

                            <div class="flex items-center justify-between bg-sky-50 p-3 rounded-xl">
                                <span class="text-xs font-bold text-sky-900">TOTAL TAGIHAN</span>
                                <span class="text-lg font-black text-sky-700">{{ formatRupiah(cartTotal) }}</span>
                            </div>

                            <button
                                @click="submitSale"
                                :disabled="isSubmitting || cart.length === 0 || !selectedCustomerId"
                                class="w-full py-3 rounded-2xl bg-gradient-to-r from-sky-600 to-blue-600 hover:from-sky-700 hover:to-blue-700 text-white font-black text-sm shadow-md flex items-center justify-center gap-2 transition cursor-pointer disabled:opacity-50"
                            >
                                <CheckCircle2 class="w-4 h-4" />
                                <span>{{ isSubmitting ? 'Menyimpan...' : 'Proses & Cetak Invoice' }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 2: STOK MOBIL KANVAS -->
            <div v-if="activeTab === 'stock'" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-black text-slate-900">Stok Barang di {{ activeLocation?.name || 'Mobil Kanvas' }}</h2>
                        <p class="text-xs text-slate-500">Untuk menambah muatan atau mengembalikan sisa barang, gunakan menu <strong>Mutasi &amp; Transfer Stok</strong>.</p>
                    </div>
                </div>

                <div v-if="stockedProducts.length === 0" class="py-12 text-center text-slate-400 text-sm">
                    Belum ada stok barang di mobil kanvas ini.
                </div>

                <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <div
                        v-for="p in stockedProducts"
                        :key="p.id"
                        class="p-4 rounded-2xl border border-slate-200 bg-slate-50/50 flex items-center justify-between"
                    >
                        <div>
                            <p class="text-sm font-black text-slate-900">{{ p.name }}</p>
                            <p class="text-[11px] font-mono text-slate-400">{{ p.sku }}</p>
                        </div>
                        <div class="text-right">
                            <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-black">
                                {{ Number(p.canvasser_stock) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 3: SETORAN & RIWAYAT HARI INI -->
            <div v-if="activeTab === 'history'" class="space-y-4">
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                        <p class="text-[11px] font-bold text-slate-400 uppercase">Omset Hari Ini</p>
                        <p class="text-lg font-black text-slate-900 mt-1">{{ formatRupiah(todaySummary?.total_omset) }}</p>
                    </div>
                    <div class="bg-white p-4 rounded-2xl border border-emerald-200 shadow-xs">
                        <p class="text-[11px] font-bold text-emerald-600 uppercase">Tunai (Setor Kas)</p>
                        <p class="text-lg font-black text-emerald-700 mt-1">{{ formatRupiah(todaySummary?.total_cash) }}</p>
                    </div>
                    <div class="bg-white p-4 rounded-2xl border border-sky-200 shadow-xs">
                        <p class="text-[11px] font-bold text-sky-600 uppercase">Transfer</p>
                        <p class="text-lg font-black text-sky-700 mt-1">{{ formatRupiah(todaySummary?.total_transfer) }}</p>
                    </div>
                    <div class="bg-white p-4 rounded-2xl border border-amber-200 shadow-xs">
                        <p class="text-[11px] font-bold text-amber-600 uppercase">Tempo / Piutang</p>
                        <p class="text-lg font-black text-amber-700 mt-1">{{ formatRupiah(todaySummary?.total_tempo) }}</p>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3">
                    <h2 class="text-sm font-black text-slate-900">Riwayat Penjualan Canvasser</h2>
                    <div v-if="!recentSales?.length" class="py-10 text-center text-slate-400 text-xs">
                        Belum ada transaksi penjualan canvasser.
                    </div>
                    <div v-else class="space-y-2.5">
                        <div
                            v-for="ord in recentSales"
                            :key="ord.id"
                            class="p-3.5 rounded-2xl border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                        >
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-black text-sky-700">{{ ord.transaction?.invoice_number || ord.so_number }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-slate-100 text-slate-700">
                                        {{ ord.payment_type }}
                                    </span>
                                </div>
                                <p class="text-sm font-black text-slate-900 mt-0.5">{{ ord.customer?.name }}</p>
                                <p class="text-[11px] text-slate-500">
                                    {{ new Date(ord.created_at).toLocaleString('id-ID') }} &bull;
                                    {{ (ord.items || []).map(i => `${i.product?.name} (${i.qty})`).join(', ') }}
                                </p>
                            </div>
                            <div class="flex items-center justify-between sm:justify-end gap-2">
                                <span class="text-sm font-black text-slate-900 mr-2">{{ formatRupiah(ord.total_amount) }}</span>
                                <button
                                    @click="openInvoiceModal(ord)"
                                    class="px-3 py-1.5 rounded-xl bg-sky-50 text-sky-700 hover:bg-sky-100 text-xs font-bold flex items-center gap-1 cursor-pointer"
                                >
                                    <Printer class="w-3.5 h-3.5" /> Cetak
                                </button>
                                <button
                                    @click="shareWhatsApp(ord)"
                                    class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-bold flex items-center gap-1 cursor-pointer"
                                >
                                    <MessageCircle class="w-3.5 h-3.5" /> WA
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL CETAK INVOICE LAPANGAN -->
        <div v-if="showInvoiceModal && activeInvoiceOrder" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-slate-900">Cetak Invoice Penjualan</h3>
                    <button @click="showInvoiceModal = false" class="p-1.5 rounded-full hover:bg-slate-100 cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 space-y-1">
                    <p class="font-black">Transaksi Berhasil Disimpan!</p>
                    <p>No. Invoice: <strong class="font-mono">{{ activeInvoiceOrder.transaction?.invoice_number || activeInvoiceOrder.so_number }}</strong></p>
                    <p>Pelanggan: <strong>{{ activeInvoiceOrder.customer?.name }}</strong></p>
                    <p>Total: <strong>{{ formatRupiah(activeInvoiceOrder.total_amount) }}</strong></p>
                </div>

                <div class="space-y-2">
                    <label class="text-xs font-bold text-slate-600 block">Pilih Format Cetak:</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            @click="printFormat = 'thermal'"
                            :class="printFormat === 'thermal' ? 'bg-sky-600 text-white border-sky-600' : 'bg-white text-slate-700 border-slate-200'"
                            class="py-2.5 px-3 rounded-xl border text-xs font-bold cursor-pointer"
                        >
                            Thermal 58mm (Bluetooth)
                        </button>
                        <button
                            @click="printFormat = 'a4'"
                            :class="printFormat === 'a4' ? 'bg-sky-600 text-white border-sky-600' : 'bg-white text-slate-700 border-slate-200'"
                            class="py-2.5 px-3 rounded-xl border text-xs font-bold cursor-pointer"
                        >
                            Invoice A4 / PDF
                        </button>
                    </div>
                </div>

                <div class="flex gap-2 pt-2">
                    <button
                        @click="executePrint"
                        class="flex-1 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-black flex items-center justify-center gap-1.5 cursor-pointer"
                    >
                        <Printer class="w-4 h-4" /> Cetak Sekarang
                    </button>
                    <button
                        @click="shareWhatsApp(activeInvoiceOrder)"
                        class="py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black flex items-center justify-center gap-1.5 cursor-pointer"
                    >
                        <MessageCircle class="w-4 h-4" /> Kirim WA
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL TAMBAH PELANGGAN BARU -->
        <div v-if="showNewCustomerModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-slate-900">Tambah Pelanggan Baru</h3>
                    <button @click="showNewCustomerModal = false" class="p-1.5 rounded-full hover:bg-slate-100 cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <form @submit.prevent="submitNewCustomer" class="space-y-3">
                    <div>
                        <label class="text-xs font-bold text-slate-600 block mb-1">Nama Toko / Pelanggan *</label>
                        <input v-model="newCustomerForm.name" required type="text" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200" />
                    </div>
                    <div>
                        <label class="text-xs font-bold text-slate-600 block mb-1">No. HP / WhatsApp</label>
                        <input v-model="newCustomerForm.phone" type="text" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200" />
                    </div>
                    <div>
                        <label class="text-xs font-bold text-slate-600 block mb-1">Alamat</label>
                        <textarea v-model="newCustomerForm.address" rows="2" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200"></textarea>
                    </div>
                    <div>
                        <label class="text-xs font-bold text-slate-600 block mb-1">Strata Harga</label>
                        <select v-model="newCustomerForm.tier" class="w-full px-3 py-2 text-xs font-bold rounded-xl border border-slate-200">
                            <option v-for="t in PRICE_TIERS" :key="t.id" :value="t.id">{{ t.label }}</option>
                        </select>
                    </div>
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-slate-600">Koordinat GPS (Opsional)</label>
                            <button type="button" @click="detectGps" class="text-[11px] font-bold text-sky-600 hover:underline flex items-center gap-1 cursor-pointer">
                                <MapPin class="w-3 h-3" /> Ambil Lokasi Saat Ini
                            </button>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <input v-model="newCustomerForm.latitude" type="text" placeholder="Latitude" class="px-3 py-2 text-xs rounded-xl border border-slate-200" />
                            <input v-model="newCustomerForm.longitude" type="text" placeholder="Longitude" class="px-3 py-2 text-xs rounded-xl border border-slate-200" />
                        </div>
                    </div>

                    <button
                        type="submit"
                        :disabled="newCustomerForm.processing"
                        class="w-full py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-black cursor-pointer"
                    >
                        {{ newCustomerForm.processing ? 'Menyimpan...' : 'Simpan Pelanggan' }}
                    </button>
                </form>
            </div>
        </div>
    </MainLayout>
</template>
