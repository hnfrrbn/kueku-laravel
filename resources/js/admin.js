import {
    buildBuyerStatusWhatsAppUrl,
    exportRevenueWorkbook,
    formatIndonesianDate,
    formatPhoneTo62,
    formatRupiah,
} from './utils';

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

const CATEGORY_ORDER = ['Brownies', 'Bolu Kukus', 'Bolu Pisang', 'Paket Hantaran'];

export function registerAdminComponent(Alpine) {
    Alpine.data('kuekuAdmin', (initialPayload) => ({
        summary: initialPayload.summary || {},
        reports: initialPayload.reports || {},
        kitchenPrep: initialPayload.kitchen_prep || {
            today: [],
            today_bundles: [],
            tomorrow: [],
            tomorrow_bundles: [],
            day_after_tomorrow: [],
            day_after_bundles: [],
        },
        slots: initialPayload.slots || [],
        orders: initialPayload.orders || [],
        products: initialPayload.products || [],
        promos: initialPayload.promos || [],
        settings: initialPayload.settings || {},

        selectedMonth: initialPayload.summary?.selected_month || '',
        slotDate: initialPayload.slot_date || initialPayload.summary?.today_date || '',
        loadingDashboard: false,
        busyOrderId: null,
        tableError: null,
        toastMessage: null,
        toastTimerId: null,

        // Filters on main order table
        quickMode: 'all',
        searchQuery: '',
        statusFilter: 'Semua',
        dateFilter: '',

        // Modals
        slotDetailModal: null,
        manualModalOpen: false,
        recapModalOpen: false,
        recapCopied: false,
        reportsModalOpen: false,
        reportsTab: 'Harian',
        printLabelOrder: null,
        menuModalOpen: false,
        menuTab: 'all',
        settingsModalOpen: false,

        // Manual order form
        manualForm: {
            customer_name: '',
            customer_phone: '',
            product_id: '',
            variant_id: '',
            topping_name: 'Original',
            quantity: 1,
            note: '',
            delivery_method: 'Ambil di Rumah',
            delivery_date: '',
            delivery_session: 'Pagi 08.00-11.00',
            address: 'Ambil langsung di Dapur Ibu Kueku',
            greeting_card: '',
            promo_code: '',
            payment_method: 'SeaBank',
            initial_status: 'diproses',
        },
        manualSubmitting: false,
        manualError: null,

        // Product CRUD modal state
        productFormOpen: false,
        editingProductId: null,
        productForm: {
            name: '',
            category: 'Brownies',
            description: '',
            portion_info: '± 10–20 potong (4–10 orang)',
            image: '/images/fudgy-brownies-sekat.jpg',
            badge: '',
            original_price: '',
            is_bundle: false,
            min_order: 1,
            daily_quota: 12,
            remaining_slot: 12,
            is_active: true,
            variants: [{ id: 'reguler', label: 'Reguler 20×10 cm', price: 68000, portion: '± 10 potong' }],
            toppings: [
                { name: 'Original', extra_price: 0 },
                { name: 'Keju Melimpah', extra_price: 12000 },
                { name: 'Almond Panggang', extra_price: 15000 },
                { name: 'Chocochips', extra_price: 10000 },
                { name: 'Mix', extra_price: 15000 },
            ],
        },
        productUploading: false,
        productSaving: false,
        productError: null,

        // Settings & Promo state
        settingsForm: {},
        settingsSaving: false,
        settingsMsg: null,
        qrisUploading: false,
        promoForm: {
            code: '',
            description: '',
            type: 'percent',
            value: 10,
            min_purchase: 0,
            max_discount: '',
        },
        promoSaving: false,
        promoError: null,
        passwordForm: {
            current_password: '',
            new_password: '',
        },
        passwordMsg: null,
        passwordError: null,

        init() {
            this.resetSettingsForm();

            window.addEventListener('afterprint', () => {
                document.body.classList.remove(
                    'printing-kueku-label',
                    'printing-kueku-recap',
                    'printing-kueku-monthly-report'
                );
            });

            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    this.slotDetailModal = null;
                    this.manualModalOpen = false;
                    this.recapModalOpen = false;
                    this.reportsModalOpen = false;
                    this.printLabelOrder = null;
                    if (this.productFormOpen) {
                        this.productFormOpen = false;
                    } else {
                        this.menuModalOpen = false;
                    }
                    this.settingsModalOpen = false;
                }
            });
        },

        showToast(msg) {
            this.toastMessage = msg;
            if (this.toastTimerId) {
                window.clearTimeout(this.toastTimerId);
            }
            this.toastTimerId = window.setTimeout(() => {
                this.toastMessage = null;
            }, 3000);
        },

        formatRupiah(value) {
            return formatRupiah(value);
        },

        formatDate(isoDate) {
            return formatIndonesianDate(isoDate);
        },

        buyerWaUrl(order) {
            return buildBuyerStatusWhatsAppUrl(order);
        },

        slotWaUrl(detail) {
            const phone62 = formatPhoneTo62(detail.customer_phone);
            const msg = `Halo Kak ${detail.customer_name}, terkait pesanan #${detail.order_code} di Kueku Dapur Ibu ya kak.`;
            return `https://wa.me/${phone62}?text=${encodeURIComponent(msg)}`;
        },

        async refreshDashboard() {
            this.loadingDashboard = true;
            try {
                const params = new URLSearchParams({
                    month: this.selectedMonth || '',
                    slot_date: this.slotDate || '',
                });
                const res = await fetch(`/admin/api/dashboard?${params.toString()}`, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });
                if (res.status === 401) {
                    window.location.href = '/admin/login';
                    return;
                }
                if (!res.ok) {
                    return;
                }
                const data = await res.json();
                this.summary = data.summary || this.summary;
                this.reports = data.reports || this.reports;
                this.kitchenPrep = data.kitchen_prep || this.kitchenPrep;
                this.slots = data.slots || [];
                this.orders = data.orders || [];
                this.products = data.products || [];
                this.promos = data.promos || [];
                this.settings = data.settings || this.settings;
                if (data.slot_date) {
                    this.slotDate = data.slot_date;
                }
                if (data.summary?.selected_month) {
                    this.selectedMonth = data.summary.selected_month;
                }
            } finally {
                this.loadingDashboard = false;
            }
        },

        async changeMonth(monthVal) {
            if (!monthVal) {
                return;
            }
            this.selectedMonth = monthVal;
            await this.refreshDashboard();
        },

        async changeSlotDate(dateVal) {
            if (!dateVal) {
                return;
            }
            this.slotDate = dateVal;
            await this.refreshDashboard();
        },

        // --- Computed Lists ---
        get slotCategories() {
            const grouped = [];
            for (const cat of CATEGORY_ORDER) {
                const items = this.slots.filter((s) => s.category === cat);
                if (items.length > 0) {
                    grouped.push({ category: cat, items });
                }
            }
            const extraCats = Array.from(
                new Set(this.slots.map((s) => s.category).filter((c) => !CATEGORY_ORDER.includes(c)))
            ).sort();
            for (const cat of extraCats) {
                const items = this.slots.filter((s) => s.category === cat);
                if (items.length > 0) {
                    grouped.push({ category: cat, items });
                }
            }
            return grouped;
        },

        get pendingOrders() {
            return this.orders.filter((o) => o.status === 'menunggu_bayar');
        },

        get todayOrdersCount() {
            const todayIso = this.summary?.today_date || '';
            return this.orders.filter((o) => o.delivery_date === todayIso).length;
        },

        get filteredOrders() {
            const todayIso = this.summary?.today_date || '';
            const q = this.searchQuery.trim().toLowerCase();

            return this.orders.filter((order) => {
                if (this.quickMode === 'today' && order.delivery_date !== todayIso) {
                    return false;
                }
                if (this.statusFilter !== 'Semua' && order.status !== this.statusFilter) {
                    return false;
                }
                if (this.dateFilter && order.delivery_date !== this.dateFilter) {
                    return false;
                }
                if (q) {
                    const hit =
                        String(order.order_code || '').toLowerCase().includes(q)
                        || String(order.customer_name || '').toLowerCase().includes(q)
                        || String(order.customer_phone || '').toLowerCase().includes(q);
                    if (!hit) {
                        return false;
                    }
                }
                return true;
            });
        },

        resetOrderFilters() {
            this.quickMode = 'all';
            this.searchQuery = '';
            this.statusFilter = 'Semua';
            this.dateFilter = '';
        },

        // --- Order Actions ---
        async changeOrderStatus(order, nextStatus) {
            if (
                nextStatus === 'dibatalkan'
                && !window.confirm(`Batalkan pesanan #${order.order_code} (${order.customer_name})? Sisa slot kue otomatis dikembalikan.`)
            ) {
                return;
            }
            this.busyOrderId = order.id;
            this.tableError = null;
            try {
                const res = await fetch(`/admin/api/orders/${order.id}/status`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({ status: nextStatus }),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.tableError = data.error || data.message || 'Gagal memperbarui status pesanan.';
                    return;
                }
                await this.refreshDashboard();
                this.showToast(`Pesanan #${order.order_code} diperbarui.`);
            } catch {
                this.tableError = 'Gagal terhubung ke server saat memperbarui pesanan.';
            } finally {
                this.busyOrderId = null;
            }
        },

        async deleteOrder(order) {
            if (
                !window.confirm(`Hapus permanen pesanan #${order.order_code} (${order.customer_name})? Jika belum selesai/batal, sisa slot akan dikembalikan.`)
            ) {
                return;
            }
            this.busyOrderId = order.id;
            this.tableError = null;
            try {
                const res = await fetch(`/admin/api/orders/${order.id}`, {
                    method: 'DELETE',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                });
                if (!res.ok) {
                    this.tableError = 'Gagal menghapus pesanan.';
                    return;
                }
                await this.refreshDashboard();
                this.showToast(`Pesanan #${order.order_code} dihapus.`);
            } finally {
                this.busyOrderId = null;
            }
        },

        // --- Manual Order Modal ---
        openManualOrderModal(productId = null, targetDate = null) {
            const activeAvailable = this.products.filter((p) => p.is_active && p.remaining_slot > 0);
            const chosen = this.products.find((p) => p.id === Number(productId))
                || activeAvailable[0]
                || this.products[0]
                || null;

            this.manualForm = {
                customer_name: '',
                customer_phone: '',
                product_id: chosen ? chosen.id : '',
                variant_id: chosen?.variants?.[0]?.id || '',
                topping_name: chosen?.toppings?.[0]?.name || 'Original',
                quantity: 1,
                note: '',
                delivery_method: 'Ambil di Rumah',
                delivery_date: targetDate || this.slotDate || this.summary?.today_date || '',
                delivery_session: 'Pagi 08.00-11.00',
                address: 'Ambil langsung di Dapur Ibu Kueku',
                greeting_card: '',
                promo_code: '',
                payment_method: 'SeaBank',
                initial_status: 'diproses',
            };
            this.manualError = null;
            this.manualModalOpen = true;
        },

        get manualSelectedProduct() {
            return this.products.find((p) => Number(p.id) === Number(this.manualForm.product_id)) || null;
        },

        get manualSelectedVariant() {
            const prod = this.manualSelectedProduct;
            if (!prod) {
                return null;
            }
            return prod.variants?.find((v) => v.id === this.manualForm.variant_id) || prod.variants?.[0] || null;
        },

        get manualSelectedTopping() {
            const prod = this.manualSelectedProduct;
            if (!prod) {
                return { name: 'Original', extra_price: 0 };
            }
            return prod.toppings?.find((t) => t.name === this.manualForm.topping_name) || prod.toppings?.[0] || { name: 'Original', extra_price: 0 };
        },

        get manualEstimatedTotal() {
            const unit = Number(this.manualSelectedVariant?.price || 0) + Number(this.manualSelectedTopping?.extra_price || 0);
            const subtotal = unit * Math.max(1, Number(this.manualForm.quantity || 1));
            const fee = (this.manualForm.delivery_method === 'Kurir Instan' && subtotal < Number(this.settings.free_shipping_min ?? 250000))
                ? Number(this.settings.courier_fee ?? 15000)
                : 0;
            return subtotal + fee;
        },

        onManualProductChange() {
            const prod = this.manualSelectedProduct;
            this.manualForm.variant_id = prod?.variants?.[0]?.id || '';
            this.manualForm.topping_name = prod?.toppings?.[0]?.name || 'Original';
            this.manualForm.quantity = 1;
        },

        onManualDeliveryMethodChange() {
            if (this.manualForm.delivery_method === 'Ambil di Rumah') {
                if (!this.manualForm.address.trim()) {
                    this.manualForm.address = 'Ambil langsung di Dapur Ibu Kueku';
                }
            } else if (this.manualForm.address === 'Ambil langsung di Dapur Ibu Kueku') {
                this.manualForm.address = '';
            }
        },

        async submitManualOrder() {
            this.manualError = null;
            const prod = this.manualSelectedProduct;
            const variant = this.manualSelectedVariant;
            if (!prod || !variant) {
                this.manualError = 'Pilih menu kue terlebih dahulu.';
                return;
            }
            if (!this.manualForm.customer_name.trim() || !this.manualForm.customer_phone.trim()) {
                this.manualError = 'Nama pemesan dan nomor WhatsApp wajib diisi.';
                return;
            }
            if (this.manualForm.quantity < 1 || this.manualForm.quantity > prod.remaining_slot) {
                this.manualError = `Jumlah kue harus antara 1 sampai ${prod.remaining_slot} slot tersisa.`;
                return;
            }

            this.manualSubmitting = true;
            try {
                const res = await fetch('/admin/api/orders', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({
                        customer_name: this.manualForm.customer_name.trim(),
                        customer_phone: this.manualForm.customer_phone.trim(),
                        delivery_method: this.manualForm.delivery_method,
                        delivery_date: this.manualForm.delivery_date,
                        delivery_session: this.manualForm.delivery_session,
                        address: this.manualForm.address.trim() || 'Ambil langsung di Dapur Ibu Kueku',
                        greeting_card: this.manualForm.greeting_card.trim(),
                        promo_code: this.manualForm.promo_code.trim() || null,
                        payment_method: this.manualForm.payment_method,
                        initial_status: this.manualForm.initial_status,
                        items: [
                            {
                                product_id: prod.id,
                                variant_id: variant.id,
                                variant_name: variant.label,
                                topping_name: this.manualSelectedTopping.name,
                                note: this.manualForm.note.trim(),
                                quantity: Number(this.manualForm.quantity),
                            },
                        ],
                    }),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.manualError = data.error || data.message || 'Gagal menyimpan pesanan manual.';
                    return;
                }
                this.manualModalOpen = false;
                await this.refreshDashboard();
                this.showToast(`Pesanan manual #${data.order.order_code} berhasil dibuat.`);
            } catch {
                this.manualError = 'Terjadi gangguan jaringan saat membuat pesanan manual.';
            } finally {
                this.manualSubmitting = false;
            }
        },

        // --- Slot Detail, Print Label, Kitchen Recap, Excel Export ---
        openSlotDetail(productName, slotNumber, detail) {
            this.slotDetailModal = { productName, slotNumber, detail };
        },

        openPrintLabel(order) {
            this.printLabelOrder = order;
        },

        triggerPrintLabel() {
            document.body.classList.add('printing-kueku-label');
            window.print();
            window.setTimeout(() => {
                document.body.classList.remove('printing-kueku-label');
            }, 600);
        },

        openReportsModal(tab) {
            this.reportsTab = tab;
            this.reportsModalOpen = true;
        },

        downloadExcel() {
            exportRevenueWorkbook(this.reports);
        },

        exportMonthlyPdf() {
            document.body.classList.add('printing-kueku-monthly-report');
            window.print();
            window.setTimeout(() => {
                document.body.classList.remove('printing-kueku-monthly-report');
            }, 600);
        },

        triggerPrintRecap() {
            document.body.classList.add('printing-kueku-recap');
            window.print();
            window.setTimeout(() => {
                document.body.classList.remove('printing-kueku-recap');
            }, 600);
        },

        get singleProductsCount() {
            return this.products.filter((p) => !p.is_bundle).length;
        },

        get bundleProductsCount() {
            return this.products.filter((p) => p.is_bundle).length;
        },

        get filteredMenuProducts() {
            if (this.menuTab === 'single') {
                return this.products.filter((p) => !p.is_bundle);
            }
            if (this.menuTab === 'bundle') {
                return this.products.filter((p) => p.is_bundle);
            }
            return this.products;
        },

        get selectedMonthDailyRows() {
            const prefix = this.selectedMonth || '';
            return (this.reports?.daily || []).filter((row) => !prefix || String(row.date || '').startsWith(prefix));
        },

        get selectedMonthOrderRows() {
            const prefix = this.selectedMonth || '';
            return (this.reports?.all_orders || []).filter((row) => !prefix || String(row.order_date || '').startsWith(prefix));
        },

        async copyKitchenRecap() {
            const formatList = (items, bundles) => {
                const lines = [];
                if (!items || items.length === 0) {
                    lines.push('• Belum ada kue terjadwal');
                } else {
                    for (const i of items) {
                        const fromPkg = i.from_bundle_quantity > 0 ? ` (+${i.from_bundle_quantity} dr Paket)` : '';
                        lines.push(`• ${i.total_quantity}× ${i.product_name} (${i.variant_name} - ${i.topping_name})${fromPkg} [Pagi: ${i.morning_quantity}, Sore: ${i.afternoon_quantity}]`);
                    }
                }
                if (bundles && bundles.length > 0) {
                    lines.push('  Paket Hemat Dikemas:');
                    for (const b of bundles) {
                        lines.push(`   - ${b.total_quantity}× ${b.product_name} (${b.variant_name})`);
                    }
                }
                return lines;
            };
            const text = [
                '*REKAP PRODUKSI DAPUR IBU KUEKU*',
                '',
                `Hari Ini (${this.summary.today_date_label || '-'}):`,
                ...formatList(this.kitchenPrep.today, this.kitchenPrep.today_bundles),
                '',
                `Besok (${this.summary.tomorrow_date_label || '-'}):`,
                ...formatList(this.kitchenPrep.tomorrow, this.kitchenPrep.tomorrow_bundles),
            ].join('\n');

            try {
                await navigator.clipboard.writeText(text);
                this.recapCopied = true;
                window.setTimeout(() => {
                    this.recapCopied = false;
                }, 2200);
            } catch {
                // Ignore
            }
        },

        // --- Product Management ---
        openCreateProductForm(asBundle = false) {
            this.editingProductId = null;
            this.productError = null;
            this.productForm = {
                name: '',
                category: asBundle ? 'Paket Hantaran' : 'Brownies',
                description: '',
                portion_info: asBundle ? '± 22–37 potong (6–16 orang)' : '± 10–20 potong (4–10 orang)',
                image: asBundle ? '/images/paket-duet-hantaran.jpg' : '/images/fudgy-brownies-sekat.jpg',
                badge: asBundle ? 'Paket Hemat' : '',
                original_price: '',
                is_bundle: Boolean(asBundle),
                min_order: 1,
                daily_quota: asBundle ? 8 : 12,
                remaining_slot: asBundle ? 8 : 12,
                is_active: true,
                variants: [{ id: 'reguler', label: asBundle ? 'Paket Reguler' : 'Reguler 20×10 cm', price: asBundle ? 125000 : 68000, portion: '± 10 potong' }],
                toppings: [
                    { name: 'Original', extra_price: 0 },
                    { name: 'Keju Melimpah', extra_price: 12000 },
                    { name: 'Almond Panggang', extra_price: 15000 },
                    { name: 'Chocochips', extra_price: 10000 },
                    { name: 'Mix', extra_price: 15000 },
                ],
            };
            this.productFormOpen = true;
        },

        openEditProductForm(product) {
            this.editingProductId = product.id;
            this.productError = null;
            this.productForm = {
                name: product.name,
                category: product.category,
                description: product.description,
                portion_info: product.portion_info || '',
                image: product.image || '/images/fudgy-brownies-sekat.jpg',
                badge: product.badge || '',
                original_price: product.original_price || '',
                is_bundle: Boolean(product.is_bundle),
                min_order: product.min_order || 1,
                daily_quota: product.daily_quota || 12,
                remaining_slot: product.remaining_slot ?? 0,
                is_active: Boolean(product.is_active),
                variants: JSON.parse(JSON.stringify(product.variants || [])),
                toppings: JSON.parse(JSON.stringify(product.toppings || [])),
            };
            this.productFormOpen = true;
        },

        addProductVariant() {
            this.productForm.variants.push({
                id: 'varian-' + (this.productForm.variants.length + 1),
                label: '',
                price: 65000,
                portion: '',
            });
        },

        removeProductVariant(idx) {
            if (this.productForm.variants.length > 1) {
                this.productForm.variants.splice(idx, 1);
            }
        },

        addProductTopping() {
            this.productForm.toppings.push({ name: '', extra_price: 10000 });
        },

        removeProductTopping(idx) {
            if (this.productForm.toppings.length > 1) {
                this.productForm.toppings.splice(idx, 1);
            }
        },

        async uploadProductPhoto(event) {
            const file = event.target.files?.[0];
            if (!file) {
                return;
            }
            this.productUploading = true;
            this.productError = null;
            try {
                const fd = new FormData();
                fd.append('image', file);
                const res = await fetch('/admin/api/products/upload-image', {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: fd,
                });
                const data = await res.json();
                if (!res.ok) {
                    this.productError = data.message || 'Gagal mengunggah gambar produk.';
                    return;
                }
                this.productForm.image = data.url;
            } finally {
                this.productUploading = false;
                event.target.value = '';
            }
        },

        async saveProduct() {
            this.productSaving = true;
            this.productError = null;
            try {
                const payload = {
                    name: this.productForm.name,
                    category: this.productForm.category,
                    description: this.productForm.description,
                    portion_info: this.productForm.portion_info,
                    image: this.productForm.image,
                    badge: this.productForm.badge,
                    original_price: this.productForm.original_price ? Number(this.productForm.original_price) : null,
                    is_bundle: Boolean(this.productForm.is_bundle),
                    min_order: Number(this.productForm.min_order || 1),
                    daily_quota: Number(this.productForm.daily_quota || 12),
                    remaining_slot: Number(this.productForm.remaining_slot ?? 0),
                    is_active: Boolean(this.productForm.is_active),
                    variants: this.productForm.variants.map((v) => ({
                        id: v.id || '',
                        label: v.label,
                        price: Number(v.price),
                        portion: v.portion || '',
                    })),
                    toppings: this.productForm.toppings.map((t) => ({
                        name: t.name,
                        extra_price: Number(t.extra_price || 0),
                    })),
                };

                const url = this.editingProductId
                    ? `/admin/api/products/${this.editingProductId}`
                    : '/admin/api/products';
                const method = this.editingProductId ? 'PUT' : 'POST';

                const res = await fetch(url, {
                    method,
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (!res.ok) {
                    const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                    this.productError = firstErr || data.message || 'Gagal menyimpan menu kue.';
                    return;
                }
                this.productFormOpen = false;
                await this.refreshDashboard();
                this.showToast(`Menu "${data.product.name}" berhasil disimpan.`);
            } catch {
                this.productError = 'Gagal terhubung ke server.';
            } finally {
                this.productSaving = false;
            }
        },

        async toggleProductActive(product) {
            const res = await fetch(`/admin/api/products/${product.id}/toggle`, {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            });
            if (res.ok) {
                await this.refreshDashboard();
            }
        },

        async deleteProduct(product) {
            if (!window.confirm(`Hapus permanen menu "${product.name}"?`)) {
                return;
            }
            const res = await fetch(`/admin/api/products/${product.id}`, {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            });
            if (res.ok) {
                await this.refreshDashboard();
                this.showToast(`Menu "${product.name}" dihapus.`);
            }
        },

        // --- Settings & Promos ---
        resetSettingsForm() {
            this.settingsForm = {
                whatsapp_number: this.settings.whatsapp_number || '081384665386',
                bank_name: this.settings.bank_name || 'SeaBank',
                bank_account: this.settings.bank_account || '901448990161',
                bank_holder: this.settings.bank_holder || 'Hanif R (Dapur Kueku)',
                qris_merchant_name: this.settings.qris_merchant_name || 'Kueku Dapur Ibu',
                qris_nmid: this.settings.qris_nmid || 'ID1026618653335',
                qris_image: this.settings.qris_image || '/images/qris-kueku.jpeg',
                po_cutoff_hour: this.settings.po_cutoff_hour || '20:00',
                free_shipping_min: this.settings.free_shipping_min ?? 250000,
                courier_fee: this.settings.courier_fee ?? 15000,
            };
        },

        openSettingsModal() {
            this.resetSettingsForm();
            this.settingsMsg = null;
            this.promoError = null;
            this.passwordMsg = null;
            this.passwordError = null;
            this.settingsModalOpen = true;
        },

        async saveSettings() {
            this.settingsSaving = true;
            this.settingsMsg = null;
            try {
                const res = await fetch('/admin/api/settings', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify(this.settingsForm),
                });
                const data = await res.json();
                if (res.ok) {
                    this.settings = data.settings;
                    this.resetSettingsForm();
                    this.settingsMsg = 'Pengaturan toko berhasil disimpan.';
                    await this.refreshDashboard();
                }
            } finally {
                this.settingsSaving = false;
            }
        },

        async uploadQrisImage(event) {
            const file = event.target.files?.[0];
            if (!file) {
                return;
            }
            this.qrisUploading = true;
            try {
                const fd = new FormData();
                fd.append('qris', file);
                const res = await fetch('/admin/api/settings/qris', {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: fd,
                });
                const data = await res.json();
                if (res.ok && data.settings) {
                    this.settings = data.settings;
                    this.resetSettingsForm();
                    this.settingsMsg = 'Gambar QRIS baru berhasil diunggah.';
                }
            } finally {
                this.qrisUploading = false;
                event.target.value = '';
            }
        },

        async createPromo() {
            this.promoError = null;
            if (!this.promoForm.code.trim() || !this.promoForm.description.trim()) {
                this.promoError = 'Kode dan deskripsi promo wajib diisi.';
                return;
            }
            this.promoSaving = true;
            try {
                const res = await fetch('/admin/api/promos', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({
                        code: this.promoForm.code.trim().toUpperCase(),
                        description: this.promoForm.description.trim(),
                        type: this.promoForm.type,
                        value: Number(this.promoForm.value),
                        min_purchase: Number(this.promoForm.min_purchase || 0),
                        max_discount: this.promoForm.max_discount ? Number(this.promoForm.max_discount) : null,
                    }),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.promoError = data.error || data.message || 'Gagal menambah kode promo.';
                    return;
                }
                this.promoForm = {
                    code: '',
                    description: '',
                    type: 'percent',
                    value: 10,
                    min_purchase: 0,
                    max_discount: '',
                };
                await this.refreshDashboard();
                this.showToast(`Promo ${data.promo.code} ditambahkan.`);
            } finally {
                this.promoSaving = false;
            }
        },

        async togglePromo(promo) {
            const res = await fetch(`/admin/api/promos/${promo.id}/toggle`, {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            });
            if (res.ok) {
                await this.refreshDashboard();
            }
        },

        async deletePromo(promo) {
            if (!window.confirm(`Hapus kode promo ${promo.code}?`)) {
                return;
            }
            const res = await fetch(`/admin/api/promos/${promo.id}`, {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            });
            if (res.ok) {
                await this.refreshDashboard();
            }
        },

        async changePassword() {
            this.passwordMsg = null;
            this.passwordError = null;
            const res = await fetch('/admin/api/change-password', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify(this.passwordForm),
            });
            const data = await res.json();
            if (!res.ok) {
                const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                this.passwordError = data.error || firstErr || 'Gagal mengganti kata sandi.';
                return;
            }
            this.passwordForm = { current_password: '', new_password: '' };
            this.passwordMsg = 'Kata sandi admin berhasil diperbarui.';
        },
    }));
}
