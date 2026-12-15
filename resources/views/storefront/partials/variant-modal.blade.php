<div
    x-show="variantModalOpen && selectedProduct"
    x-cloak
    class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="variant-modal-title"
>
    <div class="fixed inset-0 bg-[#261714]/60 backdrop-blur-[2px]" @click="closeVariantModal()" aria-hidden="true"></div>

    <div class="animate-modal-pop relative z-10 flex max-h-[90dvh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl border border-[#E5D3C3] bg-[#FDF8F5] shadow-2xl sm:rounded-3xl" @click.stop>
        <div class="relative h-40 shrink-0 bg-[#F7EFE9] sm:h-52">
            <img :src="selectedProduct?.image" :alt="selectedProduct?.name" x-on:error="handleImageError($event)" class="h-full w-full object-cover">
            <button
                type="button"
                @click="closeVariantModal()"
                aria-label="Tutup modal varian"
                class="absolute top-3 right-3 flex h-9 w-9 items-center justify-center rounded-full bg-[#3E2723]/80 text-white backdrop-blur-xs transition-colors hover:bg-[#3E2723]"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18" /><path d="m6 6 12 12" /></svg>
            </button>

            <div class="absolute bottom-3 left-3 flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-[#3E2723]/90 px-3 py-1 text-xs font-bold text-[#FDF8F5]" x-text="selectedProduct?.category"></span>
                <span
                    class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-bold"
                    :class="modalUsingFutureDateFallback ? 'bg-rose-100/95 text-rose-900' : 'bg-[#FEF3C7]/95 text-[#B45309]'"
                    x-text="modalSlotBadgeText"
                ></span>
            </div>
        </div>

        <div class="kueku-scroll min-h-0 flex-1 space-y-5 overflow-y-auto overscroll-contain p-4 sm:p-6">
            <div>
                <h2 id="variant-modal-title" class="font-display text-2xl font-bold text-[#3E2723]" x-text="selectedProduct?.name"></h2>
                <p class="mt-1.5 text-sm leading-relaxed text-[#5D4037]" x-text="selectedProduct?.description"></p>
                <div class="mt-2.5 flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-xl bg-[#F7EFE9] px-3 py-1.5 text-xs font-bold text-[#5D4037]" x-text="`Estimasi Porsi: ${currentVariant?.portion || selectedProduct?.portion_info}`"></span>
                    <template x-if="modalMinOrder > 1">
                        <span class="rounded-xl bg-[#FEF3C7] px-3 py-1.5 text-xs font-bold text-[#B45309]" x-text="`Minimal pesan ${modalMinOrder}`"></span>
                    </template>
                </div>
                <template x-if="selectedProduct?.allergen_info">
                    <p class="mt-2.5 rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-xs leading-relaxed text-[#5D4037]">
                        <strong class="text-[#3E2723]">Info Alergen &amp; Komposisi:</strong>
                        <span x-text="selectedProduct.allergen_info"></span>
                    </p>
                </template>
                <p class="mt-3 rounded-xl border border-[#D97706]/30 bg-[#FEF3C7]/45 px-3 py-2 text-xs leading-relaxed font-medium text-[#5D4037]">
                    <strong class="text-[#3E2723]">Pre-Order (PO H-1):</strong> Kue diproduksi segar dari oven sesuai tanggal &amp; sesi pengambilan yang Anda pilih saat checkout (Ambil di Rumah — Self-Pickup).
                </p>
            </div>

            <div>
                <div class="mb-2 flex items-center justify-between">
                    <span class="text-xs font-bold tracking-wider text-[#3E2723] uppercase">1. Pilih Ukuran Loyang / Isi Box *</span>
                    <span class="text-[11px] font-semibold text-[#D97706]">Wajib pilih 1</span>
                </div>

                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <template x-for="variant in (selectedProduct?.variants || [])" :key="variant.id">
                        <button
                            type="button"
                            @click="selectedVariantId = variant.id"
                            class="flex items-center justify-between gap-2 rounded-2xl border p-3 text-left transition-all"
                            :class="selectedVariantId === variant.id ? 'border-[#D97706] bg-[#FEF3C7]/60 ring-2 ring-[#D97706]/30' : 'border-[#E5D3C3] bg-white hover:border-[#D97706]/60'"
                        >
                            <div class="min-w-0">
                                <span class="block text-xs font-bold text-[#3E2723] sm:text-sm" x-text="variant.label"></span>
                                <template x-if="variant.portion">
                                    <span class="mt-0.5 block text-[11px] font-medium text-[#8D6E63]" x-text="variant.portion"></span>
                                </template>
                            </div>
                            <span class="shrink-0 text-xs font-extrabold text-[#B45309] tabular-nums sm:text-sm" x-text="formatRupiah(variant.price)"></span>
                        </button>
                    </template>
                </div>
            </div>

            <div>
                <div class="mb-2 flex items-center justify-between">
                    <span class="text-xs font-bold tracking-wider text-[#3E2723] uppercase">2. Pilih Topping Favorit</span>
                    <span class="text-[11px] font-semibold text-[#8D6E63]">Harga otomatis menyesuaikan</span>
                </div>

                <div class="flex flex-wrap gap-2">
                    <template x-for="topping in (selectedProduct?.toppings || [])" :key="topping.name">
                        <button
                            type="button"
                            @click="selectedToppingName = topping.name"
                            class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-2 text-xs font-bold transition-all"
                            :class="selectedToppingName === topping.name ? 'border-[#3E2723] bg-[#3E2723] text-white shadow-xs' : 'border-[#E5D3C3] bg-white text-[#5D4037] hover:border-[#D97706]'"
                        >
                            <span x-text="topping.name"></span>
                            <span
                                class="text-[11px] tabular-nums"
                                :class="selectedToppingName === topping.name ? 'text-[#F59E0B]' : 'text-[#8D6E63]'"
                                x-text="topping.extra_price > 0 ? `+${formatRupiah(topping.extra_price)}` : 'Gratis'"
                            ></span>
                        </button>
                    </template>
                </div>
            </div>

            <div>
                <label for="variant-note" class="mb-1.5 block text-xs font-bold tracking-wider text-[#3E2723] uppercase">
                    3. Catatan Khusus Dapur (Opsional)
                </label>
                <textarea
                    id="variant-note"
                    rows="2"
                    x-model="modalNote"
                    placeholder="Contoh: Panggang agak garing, potong kecil-kecil, atau pisahkan keju"
                    class="w-full rounded-2xl border border-[#E5D3C3] bg-white px-3.5 py-2.5 text-base text-[#3E2723] placeholder-[#8D6E63]/70 focus:border-[#D97706] focus:outline-none sm:text-sm"
                ></textarea>
            </div>
        </div>

        <div class="shrink-0 space-y-2.5 border-t border-[#E5D3C3] bg-[#F7EFE9] px-4 py-3.5 sm:px-6 sm:py-4">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                <span class="inline-flex items-center rounded-full bg-[#FEF3C7] px-3 py-1 font-bold text-[#B45309]" x-text="`Min. pesan: ${modalMinOrder} • Maks. tersedia: ${modalEffectiveSlot}`"></span>
                <template x-if="modalAlreadyInCart > 0">
                    <span class="font-semibold text-[#5D4037]" x-text="`Sudah di keranjang: ${modalAlreadyInCart} (sisa bisa tambah: ${modalMaxAddable})`"></span>
                </template>
            </div>

            <template x-if="!liveOrderStatus.isOpen">
                <p class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-800" x-text="liveOrderStatus.bannerMessage"></p>
            </template>

            <template x-if="liveOrderStatus.isOpen && modalUsingFutureDateFallback">
                <p class="rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs leading-relaxed font-medium text-amber-950">
                    Slot PO untuk tanggal <strong class="font-extrabold text-amber-950" x-text="modalFullDatesLabel"></strong> penuh. Item tetap bisa ditambahkan (maks. <span x-text="modalEffectiveSlot"></span>/hari) dan tersedia untuk jadwal ambil mulai <span class="font-bold text-amber-950" x-text="modalNextAvailableDateLabel"></span> saat Checkout.
                </p>
            </template>

            <template x-if="liveOrderStatus.isOpen && !modalCanAdd">
                <p class="rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-800" x-text="isProductOutOfStock(selectedProduct) ? 'Menu ini sedang tidak aktif atau kuota harian diatur 0.' : `Kuota tersisa untuk menu ini (${modalMaxAddable}) tidak mencukupi minimal pesanan (${modalMinOrder}).`"></p>
            </template>

            <div class="flex items-center justify-between gap-3">
                <div class="inline-flex items-center rounded-full border border-[#E5D3C3] bg-white p-1">
                    <button
                        type="button"
                        :disabled="modalQuantity <= modalMinOrder"
                        @click="decrementModalQty()"
                        aria-label="Kurangi jumlah"
                        class="flex h-8 w-8 items-center justify-center rounded-full text-[#3E2723] hover:bg-[#F7EFE9] disabled:cursor-not-allowed disabled:opacity-35"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14" /></svg>
                    </button>
                    <span class="min-w-8 text-center text-sm font-extrabold text-[#3E2723] tabular-nums" x-text="modalQuantity"></span>
                    <button
                        type="button"
                        :disabled="modalQuantity >= modalMaxAddable"
                        @click="incrementModalQty()"
                        aria-label="Tambah jumlah"
                        class="flex h-8 w-8 items-center justify-center rounded-full text-[#3E2723] hover:bg-[#F7EFE9] disabled:cursor-not-allowed disabled:opacity-35"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14" /><path d="M12 5v14" /></svg>
                    </button>
                </div>

                <button
                    type="button"
                    :disabled="!modalCanAdd"
                    @click="addSelectedToCart()"
                    class="flex min-h-[44px] flex-1 items-center justify-center gap-2 rounded-full bg-[#D97706] px-5 py-2.5 text-sm font-bold text-white shadow-md transition-all hover:bg-[#B45309] active:scale-[0.98] disabled:cursor-not-allowed disabled:bg-[#E5D3C3] disabled:text-[#8D6E63]"
                    x-text="!liveOrderStatus.isOpen ? 'Order Tutup' : (modalCanAdd ? `Tambah • ${formatRupiah(modalLineTotal)}` : (isProductOutOfStock(selectedProduct) ? 'Habis' : 'Kuota Tidak Mencukupi'))"
                ></button>
            </div>
        </div>
    </div>
</div>
