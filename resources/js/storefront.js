import {
    addDaysToIso,
    buildGeneralWhatsAppUrl,
    buildOrderWhatsAppUrl,
    buildPickupMapsUrl,
    formatIndonesianDate,
    formatRupiah,
    getOrderOperationalState,
    getPoCutoffState,
} from './utils';

const CART_STORAGE_KEY = 'kueku_laravel_cart_v1';
const LAST_CUSTOMER_KEY = 'kueku_last_customer_v1';
const RECENT_ORDERS_KEY = 'kueku_recent_orders_v1';
const PAYMENT_WINDOW_MS = 30 * 60 * 1000;

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

export function registerStorefrontComponent(Alpine) {
    Alpine.data('kuekuStorefront', (config) => ({
        products: config.products || [],
        settings: config.settings || {},
        poCutoff: config.poCutoff || {},
        orderStatus: config.orderStatus || {},
        selectedDateSlots: config.selectedDateSlots || {},
        loadingDateSlots: false,
        clockTick: 0,
        activeCategory: 'Semua',
        categories: ['Semua', 'Brownies', 'Bolu Kukus', 'Bolu Pisang'],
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
        deliveryMethod: 'Ambil di Rumah',
        deliveryDate: config.selectedDate || '',
        deliverySession: 'Pagi 08.00-11.00',
        address: '',
        greetingCard: '',
        checkoutPaymentMethod: 'QRIS',
        submittingOrder: false,
        checkoutError: null,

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
        recentOrders: [],
        receiptOrder: null,

        // Toast state
        toastMessage: null,
        toastTimerId: null,

        init() {
            this.loadCart();
            this.reconcileCartWithProducts(false);
            this.loadLastCustomer();
            this.loadRecentOrders();
            this.syncPoCutoff();

            this.$watch('deliveryDate', (nextDate, prevDate) => {
                if (nextDate && nextDate !== prevDate) {
                    this.fetchSlotsForDate(nextDate);
                }
            });

            this.$watch('cartOpen', (isOpen) => {
                if (isOpen) {
                    this.refreshProducts(this.deliveryDate);
                }
            });

            window.addEventListener('afterprint', () => {
                document.body.classList.remove('printing-kueku-receipt');
            });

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
                this.clockTick++;
                this.refreshProducts();
            }, 25000);

            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) {
                    this.clockTick++;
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

        get shippingCost() {
            return 0;
        },

        get finalTotal() {
            return Math.max(0, this.cartSubtotal);
        },

        get liveOrderStatus() {
            void this.clockTick;
            return getOrderOperationalState(this.settings);
        },

        get liveCutoff() {
            const clientState = getPoCutoffState(this.settings.po_cutoff_hour || '20:00');
            let candidateMin = clientState.minDeliveryDate;
            if (this.poCutoff?.min_delivery_date && this.poCutoff.min_delivery_date > candidateMin) {
                candidateMin = this.poCutoff.min_delivery_date;
            }
            const closedList = Array.isArray(this.settings.closed_dates) ? this.settings.closed_dates : [];
            for (let i = 0; i < 60 && closedList.includes(candidateMin); i++) {
                candidateMin = addDaysToIso(candidateMin, 1);
            }
            return {
                isAfterCutoff: Boolean(this.poCutoff?.is_after_cutoff ?? clientState.isAfterCutoff),
                cutoffDisplay: this.poCutoff?.cutoff_hour_display
                    ? String(this.poCutoff.cutoff_hour_display).replace(':', '.')
                    : clientState.cutoffDisplay,
                todayDate: clientState.todayDate,
                minDeliveryDate: candidateMin,
            };
        },

        isDateHoliday(isoDate) {
            if (!isoDate || !Array.isArray(this.settings.closed_dates)) {
                return false;
            }
            return this.settings.closed_dates.includes(isoDate);
        },

        get upcomingClosedDates() {
            const list = Array.isArray(this.settings.closed_dates) ? this.settings.closed_dates : [];
            const today = this.liveCutoff.todayDate || '';
            return list.filter((d) => !today || d >= today).sort();
        },

        get upcomingClosedDatesLabel() {
            return this.upcomingClosedDates.map((d) => formatIndonesianDate(d)).join(', ');
        },

        syncPoCutoff() {
            const minDate = this.liveCutoff.minDeliveryDate;
            if (!this.deliveryDate || this.deliveryDate < minDate || this.isDateHoliday(this.deliveryDate)) {
                this.deliveryDate = minDate;
            }
        },

        get generalWaUrl() {
            return buildGeneralWhatsAppUrl(
                'Halo Ibu Kueku! Saya ingin konsultasi pemesanan Pre-Order kue atau lokasi pickup.',
                this.settings.whatsapp_62 || this.settings.whatsapp_number
            );
        },

        get pickupMapsUrl() {
            return buildPickupMapsUrl(this.settings);
        },

        formatRupiah(value) {
            return formatRupiah(value);
        },

        formatDate(isoDate) {
            return formatIndonesianDate(isoDate);
        },

        handleImageError(event) {
            const img = event?.target;
            if (!img || img.dataset.fallbackApplied) {
                return;
            }
            img.dataset.fallbackApplied = '1';
            img.src = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 300'%3E%3Crect width='400' height='300' fill='%23F7EFE9'/%3E%3Ctext x='50%25' y='50%25' dominant-baseline='middle' text-anchor='middle' fill='%23B45309' font-family='sans-serif' font-size='20' font-weight='bold'%3EKueku Dapur Ibu%3C/text%3E%3C/svg%3E";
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

        async refreshProducts(targetDate = null) {
            try {
                const dateToQuery = targetDate || this.deliveryDate || this.liveCutoff.minDeliveryDate;
                const url = dateToQuery
                    ? `/api/products?date=${encodeURIComponent(dateToQuery)}`
                    : '/api/products';
                const res = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });
                if (!res.ok) {
                    return;
                }
                const data = await res.json();
                if (Array.isArray(data.products)) {
                    this.products = data.products;
                    this.reconcileCartWithProducts(true);
                    if (this.selectedProduct) {
                        const fresh = this.products.find((p) => p.id === this.selectedProduct.id);
                        if (fresh) {
                            this.selectedProduct = fresh;
                            this.clampModalQuantity();
                        } else {
                            this.variantModalOpen = false;
                            this.selectedProduct = null;
                        }
                    }
                }
                if (data.selected_date_slots && typeof data.selected_date_slots === 'object') {
                    this.selectedDateSlots = data.selected_date_slots;
                    this.clampModalQuantity();
                }
                if (data.settings) {
                    this.settings = data.settings;
                }
                if (data.po_cutoff) {
                    this.poCutoff = data.po_cutoff;
                    this.syncPoCutoff();
                }
                if (data.order_status) {
                    this.orderStatus = data.order_status;
                }
                this.clockTick++;
            } catch {
                // Keep existing state on network blip
            }
        },

        async fetchSlotsForDate(dateStr) {
            if (!dateStr) {
                return;
            }
            this.loadingDateSlots = true;
            try {
                await this.refreshProducts(dateStr);
            } finally {
                this.loadingDateSlots = false;
            }
        },

        onDeliveryDateChange() {
            this.checkoutError = null;
            this.fetchSlotsForDate(this.deliveryDate);
        },

        isProductOutOfStock(product) {
            if (!product) {
                return true;
            }
            return !product.is_active || Number(product.daily_quota ?? 0) <= 0;
        },

        isDefaultPoFull(product) {
            if (!product || this.isProductOutOfStock(product)) {
                return false;
            }
            const minOrder = Math.max(1, Number(product.min_order ?? 1));
            return Number(product.remaining_slot ?? 0) < minOrder;
        },

        catalogBadgeLabel(product) {
            if (this.isProductOutOfStock(product)) {
                return 'Habis';
            }
            if (this.isDefaultPoFull(product)) {
                return product.full_dates_short_label
                    ? `Slot ${product.full_dates_short_label} Penuh`
                    : 'Slot Besok Penuh';
            }
            return `Sisa ${product.remaining_slot} Slot`;
        },

        catalogBadgeClasses(product) {
            if (this.isProductOutOfStock(product)) {
                return 'bg-[#3E2723]/90 text-white';
            }
            if (this.isDefaultPoFull(product)) {
                return 'border border-rose-200 bg-rose-100/95 text-rose-900';
            }
            if (Number(product.remaining_slot ?? 0) <= 3) {
                return 'bg-amber-100/95 text-amber-900';
            }
            return 'bg-[#FDF8F5]/95 text-emerald-800';
        },

        slotForProductOnSelectedDate(product) {
            if (!product || this.isProductOutOfStock(product)) {
                return 0;
            }
            const key = String(product.id);
            if (this.selectedDateSlots && Object.prototype.hasOwnProperty.call(this.selectedDateSlots, key)) {
                return Math.max(0, Number(this.selectedDateSlots[key] ?? 0));
            }
            return Math.max(0, Number(product.remaining_slot ?? 0));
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
            this.refreshProducts(this.deliveryDate);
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
            return this.slotForProductOnSelectedDate(this.selectedProduct);
        },

        get modalUsingFutureDateFallback() {
            if (!this.selectedProduct || this.isProductOutOfStock(this.selectedProduct)) {
                return false;
            }
            return this.modalRemainingSlot < this.modalMinOrder && Number(this.selectedProduct.daily_quota ?? 0) >= this.modalMinOrder;
        },

        get modalEffectiveSlot() {
            if (!this.selectedProduct || this.isProductOutOfStock(this.selectedProduct)) {
                return 0;
            }
            if (this.modalUsingFutureDateFallback) {
                return Math.max(0, Number(this.selectedProduct.daily_quota ?? 0));
            }
            return this.modalRemainingSlot;
        },

        get modalSlotBadgeText() {
            if (this.isProductOutOfStock(this.selectedProduct)) {
                return 'Habis';
            }
            if (this.modalUsingFutureDateFallback) {
                const fullDates = Array.isArray(this.selectedProduct?.full_dates) ? this.selectedProduct.full_dates : [];
                const useUpcomingShort = this.selectedProduct?.full_dates_short_label
                    && (this.isDefaultPoFull(this.selectedProduct) || fullDates.includes(this.deliveryDate));
                const shortLabel = useUpcomingShort
                    ? this.selectedProduct.full_dates_short_label
                    : formatIndonesianDate(this.deliveryDate);
                return `Slot ${shortLabel} Penuh • Kuota ${this.selectedProduct?.daily_quota ?? 0}/hari`;
            }
            return `Sisa ${this.modalRemainingSlot} Slot`;
        },

        get modalFullDatesLabel() {
            if (!this.selectedProduct) {
                return '';
            }
            const fullDates = Array.isArray(this.selectedProduct.full_dates) ? this.selectedProduct.full_dates : [];
            if (
                this.selectedProduct.full_dates_label
                && (this.isDefaultPoFull(this.selectedProduct) || fullDates.includes(this.deliveryDate))
            ) {
                return this.selectedProduct.full_dates_label;
            }
            return formatIndonesianDate(this.deliveryDate);
        },

        get modalNextAvailableDateLabel() {
            if (!this.selectedProduct) {
                return '';
            }
            return this.selectedProduct.next_available_date_label || 'tanggal tersedia berikutnya';
        },

        get modalAlreadyInCart() {
            if (!this.selectedProduct) {
                return 0;
            }
            return this.getProductQtyInCart(this.selectedProduct.id);
        },

        get modalMaxAddable() {
            return Math.max(0, this.modalEffectiveSlot - this.modalAlreadyInCart);
        },

        get modalCanAdd() {
            return (
                this.liveOrderStatus.isOpen
                && !this.isProductOutOfStock(this.selectedProduct)
                && this.modalEffectiveSlot > 0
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
            if (!this.liveOrderStatus.isOpen) {
                this.showToast(this.liveOrderStatus.rejectionMessage || 'Maaf, pemesanan sedang tutup (Close Order).');
                return;
            }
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
                if (parsed?.customer_name && parsed?.customer_phone) {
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
            this.address = this.lastCustomer.address || '';
            this.deliveryMethod = 'Ambil di Rumah';
            this.autoFilledNotice = true;
            this.checkoutError = null;
            window.setTimeout(() => {
                this.autoFilledNotice = false;
            }, 2200);
        },

        reconcileCartWithProducts(notifyUser = false) {
            if (!Array.isArray(this.cart) || this.cart.length === 0) {
                return;
            }
            let changed = false;
            const cleaned = [];
            for (const item of this.cart) {
                const live = this.products.find((p) => p.id === item.product_id);
                if (!live || this.isProductOutOfStock(live)) {
                    changed = true;
                    continue;
                }
                const maxDailyQuota = Math.max(0, Number(live.daily_quota || 0));
                if (item.quantity > maxDailyQuota) {
                    item.quantity = maxDailyQuota;
                    changed = true;
                }
                cleaned.push(item);
            }
            if (changed) {
                this.cart = cleaned;
                this.saveCart();
                if (notifyUser) {
                    this.showToast('Sebagian menu di keranjang sudah tidak aktif / kuota berubah sehingga diperbarui otomatis.');
                }
            }
        },

        cartItemMinOrder(item) {
            const live = this.products.find((p) => p.id === item.product_id);
            return Math.max(1, Number(live?.min_order ?? item.min_order ?? 1));
        },

        cartItemMaxSlot(item) {
            const live = this.products.find((p) => p.id === item.product_id);
            return this.slotForProductOnSelectedDate(live);
        },

        cartItemSlotStatusText(item) {
            const live = this.products.find((p) => p.id === item.product_id);
            const dateLabel = formatIndonesianDate(this.deliveryDate);
            if (!live || this.isProductOutOfStock(live)) {
                return 'Menu tidak aktif / kuota harian 0';
            }
            const dateSlot = this.cartItemMaxSlot(item);
            if (dateSlot <= 0) {
                const nextHint = live.next_available_date_label
                    ? `Tersedia mulai ${live.next_available_date_label}`
                    : 'pilih tanggal lain';
                return `Slot tgl ${dateLabel} penuh (0 slot • ${nextHint})`;
            }
            const inCartQty = this.getProductQtyInCart(item.product_id);
            if (inCartQty > dateSlot) {
                return `Melebihi sisa slot tgl ${dateLabel} (tersisa ${dateSlot})`;
            }
            return `Min. ${this.cartItemMinOrder(item)} • Sisa tgl ${dateLabel}: ${dateSlot} slot`;
        },

        get cartDateSlotIssues() {
            if (!Array.isArray(this.cart) || this.cart.length === 0) {
                return [];
            }
            const qtyByProduct = {};
            for (const item of this.cart) {
                qtyByProduct[item.product_id] = (qtyByProduct[item.product_id] || 0) + Number(item.quantity || 0);
            }
            const dateLabel = formatIndonesianDate(this.deliveryDate);
            if (this.isDateHoliday(this.deliveryDate)) {
                return [`Tanggal ${dateLabel} adalah hari libur Dapur Ibu (tutup khusus). Silakan pilih tanggal pengambilan lain.`];
            }
            const issues = [];
            for (const [pidStr, qty] of Object.entries(qtyByProduct)) {
                const live = this.products.find((p) => Number(p.id) === Number(pidStr));
                if (!live || this.isProductOutOfStock(live)) {
                    issues.push(`Menu "${live?.name || 'pilihan'}" sedang tidak aktif atau kuota harian 0.`);
                    continue;
                }
                const remaining = this.slotForProductOnSelectedDate(live);
                if (remaining <= 0) {
                    const nextHint = live.next_available_date_label
                        ? `Tersedia mulai ${live.next_available_date_label}`
                        : 'Silakan pilih tanggal ambil lain';
                    issues.push(`Slot "${live.name}" untuk tanggal ${dateLabel} sudah penuh (0 slot). ${nextHint} saat Checkout.`);
                } else if (qty > remaining) {
                    issues.push(`Jumlah "${live.name}" (${qty}) melebihi sisa slot tanggal ${dateLabel} (${remaining} slot tersisa).`);
                }
            }
            return issues;
        },

        canDecreaseCartItem(item) {
            return item.quantity > this.cartItemMinOrder(item);
        },

        canIncreaseCartItem(item) {
            const slot = this.cartItemMaxSlot(item);
            if (slot <= 0) {
                return false;
            }
            return this.getProductQtyInCart(item.product_id) < slot;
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
        },

        removeCartItem(cartItemId) {
            this.cart = this.cart.filter((i) => i.cart_item_id !== cartItemId);
            this.saveCart();
        },

        clearCart() {
            this.cart = [];
            this.saveCart();
        },

        async submitOrder() {
            this.checkoutError = null;
            if (!this.liveOrderStatus.isOpen) {
                this.checkoutError = this.liveOrderStatus.rejectionMessage || 'Maaf, pemesanan sedang tutup (Close Order).';
                return;
            }
            if (!this.customerName.trim() || !this.customerPhone.trim()) {
                this.checkoutError = 'Nama lengkap dan nomor WhatsApp wajib diisi.';
                return;
            }
            if (!this.deliveryDate || this.deliveryDate < this.liveCutoff.minDeliveryDate) {
                this.checkoutError = `Tanggal pengambilan paling cepat tersedia mulai ${formatIndonesianDate(this.liveCutoff.minDeliveryDate)}.`;
                return;
            }
            if (this.isDateHoliday(this.deliveryDate)) {
                this.checkoutError = `Maaf, Dapur Ibu sedang libur / tutup khusus pada tanggal ${formatIndonesianDate(this.deliveryDate)}. Silakan pilih tanggal ambil lain.`;
                return;
            }
            if (this.cartDateSlotIssues.length > 0) {
                this.checkoutError = this.cartDateSlotIssues[0];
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
                        delivery_method: 'Ambil di Rumah',
                        delivery_date: this.deliveryDate,
                        delivery_session: this.deliverySession,
                        address: this.address.trim() || 'Ambil langsung di Dapur Ibu Kueku',
                        greeting_card: this.greetingCard.trim(),
                        payment_method: this.checkoutPaymentMethod,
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
                if (data.selected_date_slots && typeof data.selected_date_slots === 'object') {
                    this.selectedDateSlots = data.selected_date_slots;
                }

                this.clearCart();
                this.greetingCard = '';
                this.cartOpen = false;
                if (data.order) {
                    this.recordRecentOrder(data.order);
                }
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
                this.settings.whatsapp_62 || this.settings.whatsapp_number,
                this.settings.pickup_address || ''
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
                    this.recordRecentOrder(data.order);
                }
                if (Array.isArray(data.products)) {
                    this.products = data.products;
                }
                if (data.selected_date_slots && typeof data.selected_date_slots === 'object') {
                    this.selectedDateSlots = data.selected_date_slots;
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
                    keepalive: true,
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
                if (data.order) {
                    this.recordRecentOrder(data.order);
                }
                if (Array.isArray(data.products)) {
                    this.products = data.products;
                }
                if (data.selected_date_slots && typeof data.selected_date_slots === 'object') {
                    this.selectedDateSlots = data.selected_date_slots;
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
                link.download = 'QRIS-Kueku-Dapur-Ibu.jpeg';
                document.body.appendChild(link);
                link.click();
                link.remove();
                URL.revokeObjectURL(url);
            } catch {
                window.open(qrisUrl, '_blank', 'noopener,noreferrer');
            }
        },

        // --- Track Order Modal ---
        loadRecentOrders() {
            try {
                const raw = window.localStorage.getItem(RECENT_ORDERS_KEY);
                const parsed = raw ? JSON.parse(raw) : [];
                this.recentOrders = Array.isArray(parsed) ? parsed : [];
            } catch {
                this.recentOrders = [];
            }
        },

        saveRecentOrders() {
            try {
                window.localStorage.setItem(RECENT_ORDERS_KEY, JSON.stringify(this.recentOrders));
            } catch {
                // Ignore storage quota errors
            }
        },

        recordRecentOrder(order) {
            if (!order || !order.order_code) {
                return;
            }
            const entry = {
                order_code: String(order.order_code),
                delivery_date: order.delivery_date || '',
                total_amount: Number(order.total_amount || 0),
                status_label: order.status_label || '',
            };
            const others = (this.recentOrders || []).filter((r) => r.order_code !== entry.order_code);
            this.recentOrders = [entry, ...others].slice(0, 5);
            this.saveRecentOrders();
        },

        selectRecentOrder(orderCode) {
            this.trackQuery = orderCode;
            this.searchOrder();
        },

        clearRecentOrders() {
            this.recentOrders = [];
            this.saveRecentOrders();
        },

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
                if (data.order) {
                    this.recordRecentOrder(data.order);
                }
            } catch {
                this.trackError = 'Gagal mengambil status pesanan.';
            } finally {
                this.trackLoading = false;
            }
        },

        trackStepIndex(status) {
            const map = {
                menunggu_bayar: 0,
                lunas: 1,
                diproses: 2,
                siap_kirim: 3,
                selesai: 4,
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

        printBuyerReceipt(order = null) {
            const targetOrder = order || this.trackedOrder || this.activeOrder;
            if (!targetOrder) {
                return;
            }
            this.receiptOrder = targetOrder;
            document.body.classList.add('printing-kueku-receipt');
            this.$nextTick(() => {
                window.print();
            });
        },
    }));
}
