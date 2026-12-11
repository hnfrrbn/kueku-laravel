<section id="katalog" class="scroll-mt-24 bg-[#FDF8F5] py-12 sm:py-16 lg:py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <p class="text-xs font-bold tracking-widest text-[#D97706] uppercase">Katalog Menu Kue</p>
                <h2 class="font-display mt-1.5 text-2xl font-bold text-[#3E2723] sm:text-4xl">
                    Pilihan Kue Hangat Dapur Ibu
                </h2>
                <p class="mt-2 max-w-xl text-sm text-[#5D4037] sm:text-base">
                    Seluruh kue diproduksi secara <strong>Pre-Order (PO H-1)</strong> dan dipanggang segar sesuai tanggal &amp; sesi pengambilan yang Anda pilih. Kuota slot diperbarui secara real-time.
                </p>
            </div>
        </div>

        <!-- Banner Aturan Jam Cut-Off PO -->
        <div
            class="mt-6 flex flex-col justify-between gap-3 rounded-2xl border px-4 py-3 text-xs sm:flex-row sm:items-center sm:text-sm"
            :class="liveCutoff.isAfterCutoff ? 'border-amber-300 bg-amber-50 text-amber-950' : 'border-[#E5D3C3] bg-[#F7EFE9] text-[#3E2723]'"
        >
            <div class="flex items-start gap-2.5 sm:items-center">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-[#D97706] sm:mt-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10" /><polyline points="12 6 12 12 16 14" />
                </svg>
                <div>
                    <template x-if="liveCutoff.isAfterCutoff">
                        <p>
                            <strong>Slot oven besok sudah ditutup</strong> (lewat batas PO pukul <strong x-text="`${liveCutoff.cutoffDisplay} WIB`"></strong>). Pemesanan baru dijadwalkan paling cepat <strong x-text="`${formatDate(liveCutoff.minDeliveryDate)} (H+2)`"></strong>.
                        </p>
                    </template>
                    <template x-if="!liveCutoff.isAfterCutoff">
                        <p>
                            <strong>Sistem Pre-Order (PO H-1):</strong> Kue dibuat segar sesuai pesanan (bukan ready stock) mengikuti tanggal &amp; sesi ambil pilihan Anda. Pesan sebelum pukul <strong x-text="`${liveCutoff.cutoffDisplay} WIB`"></strong> untuk pengambilan paling cepat besok (<strong x-text="formatDate(liveCutoff.minDeliveryDate)"></strong>).
                        </p>
                    </template>
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-1.5 self-start sm:self-auto">
                <span
                    class="rounded-full px-3 py-1 text-[11px] font-bold shadow-2xs"
                    :class="liveOrderStatus.isOpen ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
                    x-text="`Order: ${liveOrderStatus.hoursLabel} (${liveOrderStatus.isOpen ? 'Buka' : 'Tutup'})`"
                >Order: {{ $orderStatus['operational_hours_label'] }} ({{ $orderStatus['is_open'] ? 'Buka' : 'Tutup' }})</span>
                <span class="rounded-full bg-white px-3 py-1 text-[11px] font-bold text-[#B45309] shadow-2xs" x-text="`Cut-Off PO: ${liveCutoff.cutoffDisplay} WIB`"></span>
            </div>
        </div>

        <div class="kueku-no-scrollbar -mx-4 mt-6 flex flex-nowrap items-center gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:mt-7 sm:flex-wrap sm:overflow-visible sm:px-0 sm:pb-0">
            <template x-for="cat in categories" :key="cat">
                <button
                    type="button"
                    @click="activeCategory = cat"
                    class="min-h-[40px] shrink-0 rounded-full px-4 py-2 text-xs font-bold whitespace-nowrap transition-all sm:text-sm"
                    :class="activeCategory === cat ? 'bg-[#3E2723] text-white shadow-sm' : 'border border-[#E5D3C3] bg-white text-[#5D4037] hover:border-[#D97706] hover:text-[#3E2723]'"
                    x-text="cat"
                ></button>
            </template>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            <template x-for="product in filteredCatalog" :key="product.id">
                <article class="group flex flex-col overflow-hidden rounded-3xl border border-[#E5D3C3] bg-white shadow-xs transition-all duration-300 hover:-translate-y-1 hover:border-[#D97706] hover:shadow-lg">
                    <div class="relative aspect-[4/3] overflow-hidden bg-[#F7EFE9]">
                        <img
                            :src="product.image"
                            :alt="product.name"
                            loading="lazy"
                            x-on:error="handleImageError($event)"
                            class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                        >

                        <div class="absolute inset-x-3 top-3 flex items-start justify-between gap-2">
                            <template x-if="product.badge">
                                <span class="rounded-full bg-[#D97706] px-2.5 py-1 text-[11px] font-bold text-white shadow-xs" x-text="product.badge"></span>
                            </template>
                            <template x-if="!product.badge">
                                <span></span>
                            </template>

                            <span
                                class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-extrabold shadow-xs backdrop-blur-xs"
                                :class="(!product.is_active || product.remaining_slot < product.min_order) ? 'bg-[#3E2723]/90 text-white' : (product.remaining_slot <= 3 ? 'bg-amber-100/95 text-amber-900' : 'bg-[#FDF8F5]/95 text-emerald-800')"
                            >
                                <span x-text="(!product.is_active || product.remaining_slot < product.min_order) ? 'Habis' : `Sisa ${product.remaining_slot} Slot`"></span>
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col p-5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-extrabold tracking-wider text-[#B45309] uppercase" x-text="product.category"></span>
                            <template x-if="product.min_order > 1">
                                <span class="rounded-md bg-[#FEF3C7] px-2 py-0.5 text-[10px] font-bold text-[#B45309]" x-text="`Min. ${product.min_order}`"></span>
                            </template>
                        </div>

                        <h3 class="font-display mt-1.5 text-lg leading-snug font-bold text-[#3E2723]" x-text="product.name"></h3>
                        <p class="mt-2 line-clamp-2 flex-1 text-xs leading-relaxed text-[#5D4037] sm:text-sm" x-text="product.description"></p>

                        <p class="mt-3 rounded-xl bg-[#FDF8F5] px-2.5 py-1.5 text-[11px] font-semibold text-[#5D4037]" x-text="product.portion_info"></p>

                        <div class="mt-4 flex items-center justify-between gap-2 border-t border-[#E5D3C3] pt-3.5">
                            <div>
                                <span class="block text-[10px] font-bold tracking-wide text-[#8D6E63] uppercase">Mulai dari</span>
                                <span class="text-base font-extrabold text-[#3E2723] tabular-nums sm:text-lg" x-text="formatRupiah(product.base_price)"></span>
                            </div>

                            <button
                                type="button"
                                :disabled="!liveOrderStatus.isOpen || !product.is_active || product.remaining_slot < product.min_order"
                                @click="openProductModal(product)"
                                class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-full px-4 py-2 text-xs font-bold transition-all"
                                :class="(!liveOrderStatus.isOpen || !product.is_active || product.remaining_slot < product.min_order) ? 'cursor-not-allowed bg-[#E5D3C3] text-[#8D6E63]' : 'bg-[#3E2723] text-white hover:bg-[#D97706] active:scale-95'"
                                x-text="!liveOrderStatus.isOpen ? 'Order Tutup' : ((!product.is_active || product.remaining_slot < product.min_order) ? 'Habis' : 'Pilih Varian')"
                            ></button>
                        </div>
                    </div>
                </article>
            </template>
        </div>

        <div x-show="filteredCatalog.length === 0" x-cloak class="mt-10 rounded-3xl border border-[#E5D3C3] bg-white p-10 text-center">
            <p class="font-display text-lg font-bold text-[#3E2723]">Belum ada kue pada kategori ini.</p>
            <button type="button" @click="activeCategory = 'Semua'" class="mt-4 rounded-full bg-[#D97706] px-5 py-2 text-xs font-bold text-white">
                Tampilkan Semua Menu
            </button>
        </div>
    </div>
</section>
