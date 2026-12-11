import {
    buildGeneralWhatsAppUrl,
    buildOrderWhatsAppUrl,
    formatIndonesianDate,
    formatRupiah,
    getPoCutoffState,
} from './utils';

const CART_STORAGE_KEY = 'kueku_laravel_cart_v1';
const LAST_CUSTOMER_KEY = 'kueku_last_customer_v1';
const PAYMENT_WINDOW_MS = 30 * 60 * 1000;

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

export function registerStorefrontComponent(Alpine) {
    Alpine.data('kuekuStorefront', (config) => ({
        products: config.products || [],
        settings: config.settings || {},
        poCutoff: config.poCutoff || {},
        activeCategory: 'Semua',
        categories: ['Semua', 'Brownies', 'Bolu Kukus', 'Bolu Pisang', 'Paket Hantaran'],
        mobileMenuOpen: false,
        openFaqIndex: 0,

        // Cart state
        cart: [],
        cartOpen: false,
        lastCustomer: null,
        autoFilledNotice: false,

        // Checkout form state
        customerName: '',
        customerPhone: '',
        deliveryMethod: 'Kurir Instan',
        deliveryDate: '',
        deliverySession: 'Pagi 08.00-11.00',
        address: '',
        greetingCard: '',
        checkoutPaymentMethod: 'QRIS',
        submittingOrder: false,
        checkoutError: null,

        // Promo state
        promoInput: '',
        appliedPromo: null,
        promoDiscount: 0,
        promoLoading: false,
        promoError: null,

        // Variant modal state
        variantModalOpen: false,
        selectedProduct: null,
        selectedVariantId: '',
        selectedToppingName: 'Original',
        modalQuantity: 1,
        modalNote: '',

        // Payment modal state
        paymentModalOpen: false,
        activeOrder: null,
        paymentTab: 'qris',
        qrisImageError: false,
        hasConfirmedWa: false,
        remainingMs: PAYMENT_WINDOW_MS,
        paymentConfirmError: null,
        copiedKey: null,
        countdownTimerId: null,
        expiryDispatchedFor: null,

        // Track order modal state
        trackModalOpen: false,
        trackQuery: '',
        trackLoading: false,
        trackError: null,
        trackedOrder: null,

        // Toast state
        toastMessage: null,
        toastTimerId: null,

        init() {
            this.loadCart();
            this.loadLastCustomer();
            this.syncPoCutoff();

            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    this.variantModalOpen = false;
                    this.cartOpen = false;
                    this.paymentModalOpen = false;
                    this.trackModalOpen = false;
                    this.mobileMenuOpen = false;
                }
            });

            window.setInterval(() => {
                this.refreshProducts();
            }, 25000);

            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) {
                    this.refreshProducts();
                }
            });
        },

        get bundles() {
            return this.products.filter((p) => p.is_bundle);
        },

        get regularProducts() {
            return this.products.filter((p) => !p.is_bundle);
        },

        get filteredCatalog() {
            if (this.activeCategory === 'Semua') {
                return this.products.filter((p) => !p.is_bundle);
            }
            return this.products.filter((p) => p.category === this.activeCategory);
        },

        get totalCartItems() {
            return this.cart.reduce((sum, item) => sum + Number(item.quantity || 0), 0);
        },

        get cartSubtotal() {
            return this.cart.reduce((sum, item) => sum + Number(item.unit_price) * Number(item.quantity), 0);
        },

        get freeShippingMin() {
            return Number(this.settings.free_shipping_min ?? 250000);
        },

        get courierFee() {
            return Number(this.settings.courier_fee ?? 15000);
        },

        get freeShippingProgress() {
            if (this.freeShippingMin <= 0) {
                return 100;
            }
            return Math.min(100, Math.round((this.cartSubtotal / this.freeShippingMin) * 100));
        },

        get remainingForFreeShipping() {
            return Math.max(0, this.freeShippingMin - this.cartSubtotal);
        },

        get qualifiesFreeShipping() {
            return this.cartSubtotal >= this.freeShippingMin;
        },

        get shippingCost() {
            if (this.deliveryMethod === 'Ambil di Rumah' || this.qualifiesFreeShipping || this.cart.length === 0) {
                return 0;
            }
            return this.courierFee;
        },

        get finalTotal() {
            return Math.max(0, this.cartSubtotal - this.promoDiscount + this.shippingCost);
        },

        get liveCutoff() {
            const clientState = getPoCutoffState(this.settings.po_cutoff_hour || '20:00');
            if (this.poCutoff?.min_delivery_date && this.poCutoff.min_delivery_date > clientState.minDeliveryDate) {
                return {
                    isAfterCutoff: Boolean(this.poCutoff.is_after_cutoff),
                    cutoffDisplay: (this.poCutoff.cutoff_hour_display || '20:00').replace(':', '.'),
                    minDeliveryDate: this.poCutoff.min_delivery_date,
                };
            }
            return clientState;
        },

        syncPoCutoff() {
            const minDate = this.liveCutoff.minDeliveryDate;
            if (!this.deliveryDate || this.deliveryDate < minDate) {
                this.deliveryDate = minDate;
            }
        },

        get generalWaUrl() {
            return buildGeneralWhatsAppUrl(
                'Halo Ibu Kueku! Saya ingin konsultasi pemesanan kue, paket hantaran, atau lokasi pickup.',
                this.settings.whatsapp_62 || this.settings.whatsapp_number
            );
        },

        formatRupiah(value) {
            return formatRupiah(value);
        },

        formatDate(isoDate) {
            return formatIndonesianDate(isoDate);
        },

        showToast(message) {
            this.toastMessage = message;
            if (this.toastTimerId) {
                window.clearTimeout(this.toastTimerId);
            }
            this.toastTimerId = window.setTimeout(() => {
                this.toastMessage = null;
            }, 3200);
        },

        async refreshProducts() {
            try {
                const res = await fetch('/api/products', {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });
                if (!res.ok) {
                    return;
                }
                const data = await res.json();
                if (Array.isArray(data.products)) {
                    this.products = data.products;
                    if (this.selectedProduct) {
                        const fresh = this.products.find((p) => p.id === this.selectedProduct.id);
                        if (fresh) {
                            this.selectedProduct = fresh;
                            this.clampModalQuantity();
                        }
                    }
                }
                if (data.settings) {
                    this.settings = data.settings;
                }
                if (data.po_cutoff) {
                    this.poCutoff = data.po_cutoff;
                    this.syncPoCutoff();
                }
            } catch {
                // Keep existing state on network blip
            }
        },

        // --- Variant Modal Helpers ---
        getProductQtyInCart(productId) {
            return this.cart
                .filter((item) => item.product_id === productId)
                .reduce((sum, item) => sum + Number(item.quantity || 0), 0);
        },

        openProductModal(product) {
            const live = this.products.find((p) => p.id === product.id) || product;
            this.selectedProduct = live;
            this.selectedVariantId = live.variants?.[0]?.id || '';
            this.selectedToppingName = live.toppings?.[0]?.name || 'Original';
            this.modalNote = '';
            const minOrder = Math.max(1, Number(live.min_order || 1));
            this.modalQuantity = minOrder;
            this.clampModalQuantity();
            this.variantModalOpen = true;
        },

        closeVariantModal() {
            this.variantModalOpen = false;
        },

        get currentVariant() {
            if (!this.selectedProduct) {
                return null;
            }
            return (
                this.selectedProduct.variants?.find((v) => v.id === this.selectedVariantId)
                || this.selectedProduct.variants?.[0]
                || null
            );
        },

        get currentTopping() {
            if (!this.selectedProduct) {
                return { name: 'Original', extra_price: 0 };
            }
            return (
                this.selectedProduct.toppings?.find((t) => t.name === this.selectedToppingName)
                || this.selectedProduct.toppings?.[0]
                || { name: 'Original', extra_price: 0 }
            );
        },

        get modalMinOrder() {
            return Math.max(1, Number(this.selectedProduct?.min_order || 1));
        },

        get modalRemainingSlot() {
            return Math.max(0, Number(this.selectedProduct?.remaining_slot ?? 0));
        },

        get modalAlreadyInCart() {
            if (!this.selectedProduct) {
                return 0;
            }
            return this.getProductQtyInCart(this.selectedProduct.id);
        },

        get modalMaxAddable() {
            return Math.max(0, this.modalRemainingSlot - this.modalAlreadyInCart);
        },

        get modalCanAdd() {
            return (
                Boolean(this.selectedProduct?.is_active)
                && this.modalRemainingSlot > 0
                && this.modalMaxAddable >= this.modalMinOrder
            );
        },

        get modalUnitPrice() {
            return Number(this.currentVariant?.price || 0) + Number(this.currentTopping?.extra_price || 0);
        },

        get modalLineTotal() {
            return this.modalUnitPrice * this.modalQuantity;
        },

        clampModalQuantity() {
            const minOrder = this.modalMinOrder;
            const maxAddable = this.modalMaxAddable;
            if (maxAddable < minOrder) {
                this.modalQuantity = minOrder;
                return;
            }
            this.modalQuantity = Math.min(Math.max(this.modalQuantity, minOrder), maxAddable);
        },

        decrementModalQty() {
            if (this.modalQuantity > this.modalMinOrder) {
                this.modalQuantity--;
            }
        },

        incrementModalQty() {
            if (this.modalQuantity < this.modalMaxAddable) {
                this.modalQuantity++;
            }
        },

        addSelectedToCart() {
            if (!this.modalCanAdd || !this.selectedProduct || !this.currentVariant || !this.currentTopping) {
                return;
            }
            const qty = Math.min(Math.max(this.modalQuantity, this.modalMinOrder), this.modalMaxAddable);
            const cleanNote = this.modalNote.trim();
            const cartItemId = `${this.selectedProduct.id}__${this.currentVariant.id}__${this.currentTopping.name}__${cleanNote}`;
            const existing = this.cart.find((item) => item.cart_item_id === cartItemId);

            if (existing) {
                existing.quantity += qty;
            } else {
                this.cart.push({
                    cart_item_id: cartItemId,
                    product_id: this.selectedProduct.id,
                    product_name: this.selectedProduct.name,
                    product_image: this.selectedProduct.image,
                    category: this.selectedProduct.category,
                    variant_id: this.currentVariant.id,
                    variant_name: this.currentVariant.label,
                    topping_name: this.currentTopping.name,
                    note: cleanNote,
                    unit_price: this.modalUnitPrice,
                    quantity: qty,
                    min_order: this.modalMinOrder,
                });
            }

            this.saveCart();
            this.revalidateActivePromo();
            this.variantModalOpen = false;
            this.showToast(`${qty}× ${this.selectedProduct.name} masuk keranjang.`);
        },

        // --- Cart & Checkout ---
        loadCart() {
            try {
                const raw = window.localStorage.getItem(CART_STORAGE_KEY);
                const parsed = raw ? JSON.parse(raw) : [];
                this.cart = Array.isArray(parsed) ? parsed : [];
            } catch {
                this.cart = [];
            }
        },

        saveCart() {
            try {
                window.localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(this.cart));
            } catch {
                // Ignore storage quota issues
            }
        },

        loadLastCustomer() {
            try {
                const raw = window.localStorage.getItem(LAST_CUSTOMER_KEY);
                if (!raw) {
                    this.lastCustomer = null;
                    return;
                }
                const parsed = JSON.parse(raw);
                if (parsed?.customer_name && parsed?.customer_phone && parsed?.address) {
                    this.lastCustomer = parsed;
                }
            } catch {
                this.lastCustomer = null;
            }
        },

        applyLastCustomer() {
            if (!this.lastCustomer) {
                return;
            }
            this.customerName = this.lastCustomer.customer_name;
            this.customerPhone = this.lastCustomer.customer_phone;
            this.address = this.lastCustomer.address;
            this.deliveryMethod = this.lastCustomer.delivery_method === 'Ambil di Rumah'
                ? 'Ambil di Rumah'
                : 'Kurir Instan';
            this.autoFilledNotice = true;
            this.checkoutError = null;
            if (this.appliedPromo?.code === 'KUEBARU') {
                this.revalidateActivePromo();
            }
            window.setTimeout(() => {
                this.autoFilledNotice = false;
            }, 2200);
        },

        cartItemMinOrder(item) {
            const live = this.products.find((p) => p.id === item.product_id);
            return Math.max(1, Number(live?.min_order ?? item.min_order ?? 1));
        },

        cartItemMaxSlot(item) {
            const live = this.products.find((p) => p.id === item.product_id);
            return Math.max(0, Number(live?.remaining_slot ?? 99));
        },

        canDecreaseCartItem(item) {
            return item.quantity > this.cartItemMinOrder(item);
        },

        canIncreaseCartItem(item) {
            return this.getProductQtyInCart(item.product_id) < this.cartItemMaxSlot(item);
        },

        updateCartQuantity(cartItemId, delta) {
            const target = this.cart.find((i) => i.cart_item_id === cartItemId);
            if (!target) {
                return;
            }
            if (delta < 0 && !this.canDecreaseCartItem(target)) {
                return;
            }
            if (delta > 0 && !this.canIncreaseCartItem(target)) {
                return;
            }
            target.quantity += delta;
            this.saveCart();
            this.revalidateActivePromo();
        },

        removeCartItem(cartItemId) {
            this.cart = this.cart.filter((i) => i.cart_item_id !== cartItemId);
            this.saveCart();
            this.revalidateActivePromo();
        },

        clearCart() {
            this.cart = [];
            this.saveCart();
            this.removePromo();
        },

        setDeliveryMethod(method) {
            this.deliveryMethod = method;
            if (method === 'Ambil di Rumah' && !this.address.trim()) {
                this.address = 'Ambil langsung di Dapur Ibu Kueku';
            } else if (method === 'Kurir Instan' && this.address.trim() === 'Ambil langsung di Dapur Ibu Kueku') {
                this.address = '';
            }
        },

        async applyPromo(codeOverride = null) {
            const code = String(codeOverride ?? this.promoInput).trim().toUpperCase();
            if (!code) {
                this.promoError = 'Masukkan kode promo terlebih dahulu.';
                return;
            }
            this.promoLoading = true;
            this.promoError = null;
            try {
                const res = await fetch('/api/promos/validate', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({
                        code,
                        subtotal: this.cartSubtotal,
                        customer_phone: this.customerPhone,
                    }),
                });
                const data = await res.json();
                if (!res.ok || !data.valid) {
                    this.appliedPromo = null;
                    this.promoDiscount = 0;
                    this.promoError = data.error || 'Kode promo tidak valid.';
                    return;
                }
                this.appliedPromo = data.promo;
                this.promoDiscount = Number(data.discount_amount || 0);
                this.promoInput = data.promo.code;
            } catch {
                this.promoError = 'Gagal memeriksa kode promo.';
            } finally {
                this.promoLoading = false;
            }
        },

        async revalidateActivePromo() {
            if (!this.appliedPromo?.code) {
                return;
            }
            if (this.cartSubtotal <= 0) {
                this.removePromo();
                return;
            }
            await this.applyPromo(this.appliedPromo.code);
        },

        removePromo() {
            this.appliedPromo = null;
            this.promoDiscount = 0;
            this.promoInput = '';
            this.promoError = null;
        },

        async submitOrder() {
            this.checkoutError = null;
            if (!this.customerName.trim() || !this.customerPhone.trim()) {
                this.checkoutError = 'Nama lengkap dan nomor WhatsApp wajib diisi.';
                return;
            }
            if (!this.deliveryDate || this.deliveryDate < this.liveCutoff.minDeliveryDate) {
                this.checkoutError = `Tanggal pengiriman paling cepat tersedia mulai ${formatIndonesianDate(this.liveCutoff.minDeliveryDate)}.`;
                return;
            }
            if (!this.address.trim()) {
                this.checkoutError = 'Isi alamat pengiriman atau keterangan ambil di rumah.';
                return;
            }

            this.submittingOrder = true;
            try {
                const res = await fetch('/api/orders', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({
                        customer_name: this.customerName.trim(),
                        customer_phone: this.customerPhone.trim(),
                        delivery_method: this.deliveryMethod,
                        delivery_date: this.deliveryDate,
                        delivery_session: this.deliverySession,
                        address: this.address.trim(),
                        greeting_card: this.greetingCard.trim(),
                        payment_method: this.checkoutPaymentMethod,
                        promo_code: this.appliedPromo?.code || '',
                        items: this.cart.map((item) => ({
                            product_id: item.product_id,
                            variant_id: item.variant_id,
                            variant_name: item.variant_name,
                            topping_name: item.topping_name,
                            note: item.note || '',
                            quantity: item.quantity,
                        })),
                    }),
                });

                const data = await res.json();
                if (!res.ok) {
                    const firstValidation = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                    this.checkoutError = data.error || firstValidation || data.message || 'Gagal membuat pesanan.';
                    await this.refreshProducts();
                    return;
                }

                const profile = {
                    customer_name: this.customerName.trim(),
                    customer_phone: this.customerPhone.trim(),
                    address: this.address.trim(),
                    delivery_method: this.deliveryMethod,
                };
                try {
                    window.localStorage.setItem(LAST_CUSTOMER_KEY, JSON.stringify(profile));
                    this.lastCustomer = profile;
                } catch {
                    // Ignore
                }

                if (Array.isArray(data.products)) {
                    this.products = data.products;
                }

                this.clearCart();
                this.greetingCard = '';
                this.cartOpen = false;
                this.openPaymentModal(data.order);
            } catch {
                this.checkoutError = 'Terjadi gangguan jaringan saat membuat pesanan.';
            } finally {
                this.submittingOrder = false;
            }
        },

        // --- Payment Modal ---
        openPaymentModal(order) {
            this.activeOrder = order;
            this.paymentTab = order.payment_method === 'SeaBank' ? 'transfer' : 'qris';
            this.qrisImageError = false;
            this.paymentConfirmError = null;
            this.expiryDispatchedFor = null;
            this.hasConfirmedWa = Boolean(
                order.payment_confirmed_by_buyer
                || (order.status !== 'menunggu_bayar' && order.status !== 'dibatalkan')
            );
            this.paymentModalOpen = true;
            this.startCountdown();
        },

        closePaymentModal() {
            this.paymentModalOpen = false;
            this.stopCountdown();
        },

        stopCountdown() {
            if (this.countdownTimerId) {
                window.clearInterval(this.countdownTimerId);
                this.countdownTimerId = null;
            }
        },

        startCountdown() {
            this.stopCountdown();
            const tick = () => {
                if (!this.activeOrder) {
                    this.stopCountdown();
                    return;
                }
                if (this.activeOrder.status !== 'menunggu_bayar' || this.hasConfirmedWa) {
                    this.remainingMs = 0;
                    this.stopCountdown();
                    return;
                }
                const expiryMs = this.activeOrder.expires_at
                    ? new Date(this.activeOrder.expires_at).getTime()
                    : Date.now() + PAYMENT_WINDOW_MS;
                const left = Math.max(0, expiryMs - Date.now());
                this.remainingMs = left;

                if (left <= 0 && this.expiryDispatchedFor !== this.activeOrder.order_code) {
                    this.expiryDispatchedFor = this.activeOrder.order_code;
                    this.handleAutoExpire(this.activeOrder.order_code);
                }
            };

            tick();
            this.countdownTimerId = window.setInterval(tick, 1000);
        },

        get formattedCountdown() {
            const totalSeconds = Math.max(0, Math.floor(this.remainingMs / 1000));
            const mins = Math.floor(totalSeconds / 60);
            const secs = totalSeconds % 60;
            return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
        },

        get isUrgentCountdown() {
            return this.remainingMs > 0 && this.remainingMs <= 5 * 60 * 1000;
        },

        get isOrderExpiredOrCancelled() {
            return this.activeOrder?.status === 'dibatalkan';
        },

        get isOrderConfirmedByBuyer() {
            if (!this.activeOrder) {
                return false;
            }
            return Boolean(
                this.hasConfirmedWa
                || (this.activeOrder.status !== 'menunggu_bayar' && !this.isOrderExpiredOrCancelled)
            );
        },

        get paymentWaUrl() {
            if (!this.activeOrder) {
                return '#';
            }
            const label = this.paymentTab === 'qris'
                ? 'QRIS'
                : `Transfer ${this.settings.bank_name || 'SeaBank'}`;
            return buildOrderWhatsAppUrl(
                this.activeOrder,
                label,
                this.settings.whatsapp_62 || this.settings.whatsapp_number
            );
        },

        async handleAutoExpire(orderCode) {
            try {
                const res = await fetch(`/api/orders/${encodeURIComponent(orderCode)}/expire`, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                });
                const data = await res.json();
                if (data.order) {
                    this.activeOrder = data.order;
                }
                if (Array.isArray(data.products)) {
                    this.products = data.products;
                }
                this.showToast('Batas waktu bayar habis. Slot kue dikembalikan ke katalog.');
            } catch {
                await this.refreshProducts();
            }
        },

        async confirmPaymentViaWhatsApp() {
            if (!this.activeOrder || this.isOrderExpiredOrCancelled) {
                return;
            }
            this.paymentConfirmError = null;
            this.hasConfirmedWa = true;
            const chosenMethod = this.paymentTab === 'qris' ? 'QRIS' : 'SeaBank';

            try {
                const res = await fetch(`/api/orders/${encodeURIComponent(this.activeOrder.order_code)}/confirm-wa`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({ payment_method: chosenMethod }),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.paymentConfirmError = data.error || 'Gagal mencatat konfirmasi WhatsApp.';
                    if (data.order) {
                        this.activeOrder = data.order;
                    }
                    return;
                }
                this.activeOrder = data.order;
                if (Array.isArray(data.products)) {
                    this.products = data.products;
                }
            } catch {
                this.paymentConfirmError = 'Gagal terhubung ke server untuk memperbarui status konfirmasi.';
            }
        },

        async copyText(text, key) {
            try {
                await navigator.clipboard.writeText(String(text));
                this.copiedKey = key;
                window.setTimeout(() => {
                    if (this.copiedKey === key) {
                        this.copiedKey = null;
                    }
                }, 1800);
            } catch {
                // Clipboard unavailable
            }
        },

        async downloadQris() {
            const qrisUrl = this.settings.qris_image || '/images/qris-kueku.jpeg';
            try {
                const res = await fetch(qrisUrl);
                if (!res.ok) {
                    throw new Error('QRIS not found');
                }
                const blob = await res.blob();
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = 'QRIS-Kueku.jpeg';
                document.body.appendChild(link);
                link.click();
                link.remove();
                URL.revokeObjectURL(url);
            } catch {
                window.open(qrisUrl, '_blank', 'noopener,noreferrer');
            }
        },

        // --- Track Order Modal ---
        openTrackModal(prefillCode = '') {
            this.trackError = null;
            this.trackModalOpen = true;
            if (prefillCode) {
                this.trackQuery = prefillCode;
                this.searchOrder();
            }
        },

        async searchOrder() {
            const code = this.trackQuery.trim().toUpperCase();
            if (!code) {
                this.trackError = 'Masukkan kode pesanan Anda terlebih dahulu.';
                return;
            }
            this.trackLoading = true;
            this.trackError = null;
            try {
                const res = await fetch(`/api/orders/${encodeURIComponent(code)}`, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });
                const data = await res.json();
                if (!res.ok) {
                    this.trackedOrder = null;
                    this.trackError = data.error || 'Pesanan tidak ditemukan.';
                    return;
                }
                this.trackedOrder = data.order;
            } catch {
                this.trackError = 'Gagal mengambil status pesanan.';
            } finally {
                this.trackLoading = false;
            }
        },

        trackStepIndex(status) {
            const map = {
                menunggu_bayar: 0,
                diproses: 1,
                siap_kirim: 2,
                selesai: 3,
            };
            return map[status] ?? -1;
        },

        openPaymentFromTrack() {
            if (!this.trackedOrder) {
                return;
            }
            const order = this.trackedOrder;
            this.trackModalOpen = false;
            this.openPaymentModal(order);
        },
    }));
}
