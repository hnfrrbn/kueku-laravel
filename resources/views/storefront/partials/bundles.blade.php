<section id="bundling" x-show="bundles.length > 0" class="scroll-mt-24 border-y border-[#E5D3C3] bg-[#F7EFE9] py-12 sm:py-16">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col items-start justify-between gap-4 md:flex-row md:items-end">
            <div>
                <div class="inline-flex items-center gap-1.5 rounded-full bg-[#FEF3C7] px-3 py-1 text-xs font-bold text-[#B45309]">
                    <svg class="h-3.5 w-3.5 text-[#D97706]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="8" width="18" height="4" rx="1" /><path d="M12 8v13" /><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7" /><path d="M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5 2.5 2.5 0 0 1 0 5" />
                    </svg>
                    <span>Paket Bundling Hemat</span>
                </div>
                <h2 class="font-display mt-2 text-2xl font-bold text-[#3E2723] sm:text-4xl">
                    Lebih Hemat untuk Hantaran &amp; Acara Keluarga
                </h2>
                <p class="mt-2 max-w-2xl text-sm text-[#5D4037] sm:text-base">
                    Kombinasi kue favorit Dapur Ibu dengan harga spesial paket plus gratis pita cantik dan kartu ucapan.
                </p>
            </div>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-3">
            <template x-for="bundle in bundles" :key="bundle.id">
                <article class="group flex flex-col overflow-hidden rounded-3xl border border-[#E5D3C3] bg-[#FDF8F5] shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-[#D97706] hover:shadow-xl">
                    <div class="relative aspect-[4/3] overflow-hidden bg-[#EFE3D8]">
                        <img :src="bundle.image" :alt="bundle.name" loading="lazy" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">

                        <div class="absolute inset-x-3 top-3 flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1 rounded-full bg-[#D97706] px-3 py-1 text-xs font-bold text-white shadow-sm">
                                <span x-text="bundle.badge || 'Paket Hemat'"></span>
                            </span>

                            <span
                                class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-bold shadow-sm backdrop-blur-xs"
                                :class="(!bundle.is_active || bundle.remaining_slot < bundle.min_order) ? 'bg-[#3E2723]/90 text-white' : 'bg-[#FDF8F5]/95 text-[#B45309]'"
                            >
                                <span x-text="(!bundle.is_active || bundle.remaining_slot < bundle.min_order) ? 'Habis' : `Sisa ${bundle.remaining_slot} Slot`"></span>
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col p-5">
                        <h3 class="font-display text-xl font-bold text-[#3E2723]" x-text="bundle.name"></h3>
                        <p class="mt-2 flex-1 text-sm leading-relaxed text-[#5D4037]" x-text="bundle.description"></p>

                        <div class="mt-3 flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center gap-1.5 rounded-xl bg-[#F7EFE9] px-2.5 py-1.5 text-xs font-semibold text-[#5D4037]">
                                <span x-text="`Porsi: ${bundle.portion_info}`"></span>
                            </span>
                            <template x-if="bundle.min_order > 1">
                                <span class="rounded-xl bg-[#FEF3C7] px-2.5 py-1.5 text-xs font-bold text-[#B45309]" x-text="`Min. pesan ${bundle.min_order}`"></span>
                            </template>
                        </div>

                        <div class="mt-5 flex items-end justify-between gap-3 border-t border-[#E5D3C3] pt-4">
                            <div>
                                <template x-if="bundle.original_price && bundle.original_price > bundle.base_price">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-medium text-[#8D6E63] line-through tabular-nums" x-text="formatRupiah(bundle.original_price)"></span>
                                        <span class="rounded bg-[#FEF3C7] px-1.5 py-0.5 text-[11px] font-bold text-[#B45309]" x-text="`Hemat ${formatRupiah(bundle.original_price - bundle.base_price)}`"></span>
                                    </div>
                                </template>
                                <p class="mt-0.5 text-xl font-extrabold text-[#3E2723] tabular-nums" x-text="formatRupiah(bundle.base_price)"></p>
                            </div>

                            <button
                                type="button"
                                :disabled="!bundle.is_active || bundle.remaining_slot < bundle.min_order"
                                @click="openProductModal(bundle)"
                                class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-full px-4 py-2 text-xs font-bold transition-all sm:text-sm"
                                :class="(!bundle.is_active || bundle.remaining_slot < bundle.min_order) ? 'cursor-not-allowed bg-[#E5D3C3] text-[#8D6E63]' : 'bg-[#3E2723] text-white hover:bg-[#D97706] active:scale-95'"
                                x-text="(!bundle.is_active || bundle.remaining_slot < bundle.min_order) ? 'Habis' : 'Pilih Paket'"
                            ></button>
                        </div>
                    </div>
                </article>
            </template>
        </div>
    </div>
</section>
