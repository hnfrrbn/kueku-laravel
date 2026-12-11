<div
    x-show="trackModalOpen"
    x-cloak
    class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="track-modal-title"
>
    <div class="fixed inset-0 bg-[#261714]/60 backdrop-blur-[2px]" @click="trackModalOpen = false" aria-hidden="true"></div>

    <div class="animate-modal-pop relative z-10 flex max-h-[90dvh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl border border-[#E5D3C3] bg-[#FDF8F5] shadow-2xl sm:rounded-3xl" @click.stop>
        <div class="flex shrink-0 items-center justify-between border-b border-[#E5D3C3] bg-[#3E2723] px-4 py-3.5 text-[#FDF8F5] sm:px-5 sm:py-4">
            <div>
                <h2 id="track-modal-title" class="font-display text-lg font-bold sm:text-xl">Lacak Status Pesanan</h2>
                <p class="text-xs text-[#EFE3D8]">Masukkan kode pesanan (contoh: KUE-2026-001)</p>
            </div>
            <button type="button" @click="trackModalOpen = false" aria-label="Tutup lacak pesanan" class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15 hover:bg-white/25">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18" /><path d="m6 6 12 12" /></svg>
            </button>
        </div>

        <div class="kueku-scroll min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain p-4 sm:p-6">
            <form @submit.prevent="searchOrder()" class="flex gap-2">
                <input
                    type="text"
                    x-model="trackQuery"
                    placeholder="Contoh: KUE-2026-001"
                    class="min-h-[44px] min-w-0 flex-1 rounded-xl border border-[#E5D3C3] bg-white px-3.5 py-2.5 text-base font-bold uppercase text-[#3E2723] focus:border-[#D97706] focus:outline-none sm:text-sm"
                >
                <button
                    type="submit"
                    :disabled="trackLoading"
                    class="min-h-[44px] shrink-0 rounded-xl bg-[#D97706] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#B45309] disabled:opacity-60"
                    x-text="trackLoading ? 'Mencari...' : 'Lacak'"
                ></button>
            </form>

            <template x-if="trackError">
                <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-xs font-semibold text-red-800" x-text="trackError"></div>
            </template>

            <template x-if="trackedOrder">
                <div class="space-y-4">
                    <div class="rounded-2xl border border-[#E5D3C3] bg-white p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="font-mono text-lg font-extrabold text-[#D97706]" x-text="`#${trackedOrder.order_code}`"></p>
                                <p class="text-xs font-bold text-[#3E2723]" x-text="trackedOrder.customer_name"></p>
                            </div>
                            <span class="rounded-full border px-3 py-1 text-xs font-extrabold" :class="trackedOrder.status_badge_classes" x-text="trackedOrder.status_label"></span>
                        </div>

                        <div class="mt-2 space-y-1 text-xs text-[#5D4037]">
                            <p>
                                <strong>(Pre-Order)</strong> Jadwal Ambil: <strong x-text="formatDate(trackedOrder.delivery_date)"></strong>
                                (<span x-text="trackedOrder.delivery_session"></span>)
                            </p>
                            <p>Metode: <strong>Ambil di Rumah (Self-Pickup)</strong> • Ongkir: <strong class="text-emerald-800">Gratis</strong></p>
                            <p class="text-[11px]">Lokasi Ambil: <strong x-text="settings.pickup_address || 'Jl. Kemang Timur No. 48, Jakarta Selatan'"></strong></p>
                            <a
                                :href="pickupMapsUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 rounded-full border border-[#D97706]/40 bg-[#FEF3C7]/60 px-3 py-1 text-[11px] font-bold text-[#B45309] transition-colors hover:bg-[#D97706] hover:text-white"
                            >
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" /><circle cx="12" cy="10" r="3" />
                                </svg>
                                <span>Buka di Google Maps</span>
                            </a>
                        </div>

                        <!-- Progress Timeline -->
                        <template x-if="trackedOrder.status !== 'dibatalkan'">
                            <div class="mt-4 grid grid-cols-2 gap-2 text-center text-[11px] font-bold sm:grid-cols-4">
                                <template x-for="(step, idx) in ['Menunggu Bayar', 'Diproses', 'Siap Diambil', 'Selesai']" :key="step">
                                    <div class="rounded-xl border px-2 py-2" :class="trackStepIndex(trackedOrder.status) >= idx ? 'border-emerald-300 bg-emerald-50 text-emerald-900' : 'border-[#E5D3C3] bg-[#FDF8F5] text-[#8D6E63]'">
                                        <span x-text="step"></span>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <template x-if="trackedOrder.status === 'dibatalkan'">
                            <div class="mt-3 rounded-xl border border-red-200 bg-red-50 p-3 text-xs font-semibold text-red-800">
                                Pesanan ini dibatalkan (slot kue sudah dikembalikan ke katalog).
                            </div>
                        </template>
                    </div>

                    <div class="rounded-2xl border border-[#E5D3C3] bg-white p-4">
                        <p class="mb-2 text-xs font-bold tracking-wider text-[#8D6E63] uppercase">Rincian Kue</p>
                        <ul class="space-y-2 text-xs">
                            <template x-for="item in trackedOrder.items" :key="item.id">
                                <li class="flex justify-between gap-2 border-b border-[#F7EFE9] pb-2 last:border-b-0 last:pb-0">
                                    <div>
                                        <p class="font-bold text-[#3E2723]" x-text="`${item.quantity}× ${item.product_name}`"></p>
                                        <p class="text-[11px] text-[#5D4037]" x-text="`${item.variant_name} • ${item.topping_name}`"></p>
                                    </div>
                                    <span class="font-bold text-[#3E2723] tabular-nums" x-text="formatRupiah(item.subtotal)"></span>
                                </li>
                            </template>
                        </ul>
                        <div class="mt-3 flex justify-between border-t border-[#E5D3C3] pt-2.5 text-sm font-extrabold text-[#3E2723]">
                            <span>Total Tagihan</span>
                            <span class="tabular-nums" x-text="formatRupiah(trackedOrder.total_amount)"></span>
                        </div>
                    </div>

                    <template x-if="trackedOrder.status === 'menunggu_bayar'">
                        <button
                            type="button"
                            @click="openPaymentFromTrack()"
                            class="w-full rounded-full bg-[#1E7A44] py-3 text-sm font-bold text-white hover:bg-[#166035]"
                        >Buka Instruksi Pembayaran &amp; Konfirmasi WA</button>
                    </template>
                </div>
            </template>
        </div>
    </div>
</div>
