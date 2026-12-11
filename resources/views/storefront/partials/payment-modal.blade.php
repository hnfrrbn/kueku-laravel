<div
    x-show="paymentModalOpen && activeOrder"
    x-cloak
    class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="payment-modal-title"
>
    <div class="fixed inset-0 bg-[#261714]/65 backdrop-blur-[2px]" @click="closePaymentModal()" aria-hidden="true"></div>

    <div class="animate-modal-pop relative z-10 flex max-h-[94dvh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl border border-[#E5D3C3] bg-[#FDF8F5] shadow-2xl sm:rounded-3xl" @click.stop>
        <div class="flex shrink-0 items-center justify-between gap-3 border-b border-[#E5D3C3] bg-gradient-to-r from-[#3E2723] to-[#5D4037] px-4 py-2.5 text-[#FDF8F5] sm:px-5 sm:py-3">
            <div class="flex flex-wrap items-center gap-2">
                <h2 id="payment-modal-title" class="font-display text-lg font-bold sm:text-xl">Instruksi Pembayaran</h2>
                <span class="inline-flex items-center gap-1 rounded-full bg-[#D97706] px-2 py-0.5 text-[10px] font-bold text-white" x-text="isOrderExpiredOrCancelled ? 'Pesanan Dibatalkan' : (isOrderConfirmedByBuyer ? 'Konfirmasi Terkirim' : 'Berhasil Dibuat')"></span>
            </div>

            <button type="button" @click="closePaymentModal()" aria-label="Tutup instruksi pembayaran" class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white/15 text-white hover:bg-white/25">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18" /><path d="m6 6 12 12" /></svg>
            </button>
        </div>

        <div class="kueku-scroll min-h-0 flex-1 space-y-2.5 overflow-y-auto overscroll-contain p-3 sm:space-y-3 sm:p-4">
            <!-- 30-Minute Countdown / Confirmed / Expired Banner -->
            <template x-if="isOrderExpiredOrCancelled">
                <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-900">
                    <p class="font-bold">Waktu pembayaran habis — pesanan dibatalkan otomatis</p>
                    <p class="mt-0.5 text-[11px] text-red-800">
                        Slot kue dari pesanan <strong x-text="`#${activeOrder?.order_code}`"></strong> telah dikembalikan ke katalog. Silakan buat pesanan baru jika masih berminat.
                    </p>
                </div>
            </template>

            <template x-if="!isOrderExpiredOrCancelled && isOrderConfirmedByBuyer">
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-950">
                    <p class="font-bold">Konfirmasi terkirim!</p>
                    <p class="mt-0.5 text-[11px] text-emerald-800">
                        Pastikan foto bukti transfer sudah dikirim di chat WhatsApp Ibu. Ibu akan segera ACC pesanan <strong x-text="`#${activeOrder?.order_code}`"></strong> Anda.
                    </p>
                </div>
            </template>

            <template x-if="!isOrderExpiredOrCancelled && !isOrderConfirmedByBuyer">
                <div class="flex items-center justify-between gap-2 rounded-xl border px-3 py-2" :class="isUrgentCountdown ? 'border-red-300 bg-red-50 text-red-900' : 'border-[#D97706]/40 bg-[#FEF3C7] text-[#3E2723]'">
                    <div class="text-xs">
                        <p class="font-bold">
                            Selesaikan pembayaran dalam
                            <span class="font-mono text-sm font-extrabold tabular-nums" x-text="formattedCountdown"></span>
                            <span class="font-normal opacity-80"> (otomatis batal jika lewat 30 menit)</span>
                        </p>
                    </div>
                </div>
            </template>

            <!-- Order Code & Total Highlight -->
            <div class="rounded-2xl border border-[#D97706]/40 bg-[#FEF3C7]/45 px-3.5 py-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-[10px] font-bold tracking-wider text-[#B45309] uppercase">Kode Pesanan</p>
                        <div class="flex items-center gap-1.5">
                            <span class="font-display text-lg font-extrabold tracking-tight text-[#3E2723] sm:text-xl" x-text="activeOrder?.order_code"></span>
                            <button type="button" @click="copyText(activeOrder?.order_code, 'orderCode')" class="rounded-full border border-[#D97706]/40 bg-white px-2 py-0.5 text-[10px] font-bold text-[#3E2723] hover:bg-[#F7EFE9]" x-text="copiedKey === 'orderCode' ? 'Tersalin!' : 'Salin'"></button>
                        </div>
                    </div>

                    <div class="text-left sm:text-right">
                        <p class="text-[10px] font-bold tracking-wider text-[#B45309] uppercase">Total Bayar</p>
                        <div class="flex items-center gap-1.5">
                            <span class="text-lg font-extrabold text-[#3E2723] tabular-nums" x-text="formatRupiah(activeOrder?.total_amount)"></span>
                            <button type="button" @click="copyText(activeOrder?.total_amount, 'amount')" class="rounded-full border border-[#D97706]/40 bg-white px-2 py-0.5 text-[10px] font-bold text-[#3E2723]" x-text="copiedKey === 'amount' ? 'Tersalin!' : 'Salin'"></button>
                        </div>
                    </div>
                </div>

                <div class="mt-2 space-y-0.5 border-t border-[#D97706]/20 pt-1.5 text-[11px] text-[#5D4037]">
                    <p>
                        <strong>(Pre-Order)</strong> Jadwal Ambil: <strong x-text="formatDate(activeOrder?.delivery_date)"></strong>
                        (<span x-text="activeOrder?.delivery_session"></span>) • Metode: <strong>Ambil di Rumah (Self-Pickup)</strong> • Ongkir: <strong class="text-emerald-800">Gratis</strong>
                    </p>
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <span>Lokasi: <strong x-text="settings.pickup_address || 'Jl. Kemang Timur No. 48, Jakarta Selatan'"></strong></span>
                        <a
                            :href="pickupMapsUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 font-bold text-[#B45309] underline hover:text-[#3E2723]"
                        >Buka di Google Maps</a>
                    </div>
                </div>
            </div>

            <!-- ONLY QRIS & SeaBank Tabs -->
            <template x-if="!isOrderExpiredOrCancelled">
                <div class="space-y-2.5">
                    <div class="grid grid-cols-2 gap-1.5 rounded-xl bg-[#EFE3D8] p-1">
                        <button
                            type="button"
                            @click="paymentTab = 'qris'"
                            class="flex items-center justify-center rounded-lg py-1.5 text-xs font-bold transition-all"
                            :class="paymentTab === 'qris' ? 'bg-white text-[#3E2723] shadow-xs' : 'text-[#5D4037] hover:text-[#3E2723]'"
                        >QRIS Instan</button>
                        <button
                            type="button"
                            @click="paymentTab = 'transfer'"
                            class="flex items-center justify-center rounded-lg py-1.5 text-xs font-bold transition-all"
                            :class="paymentTab === 'transfer' ? 'bg-white text-[#3E2723] shadow-xs' : 'text-[#5D4037] hover:text-[#3E2723]'"
                            x-text="`Transfer ${settings.bank_name || 'SeaBank'}`"
                        ></button>
                    </div>

                    <template x-if="paymentTab === 'qris'">
                        <div class="flex flex-col items-center rounded-2xl border border-[#E5D3C3] bg-white p-3 text-center shadow-xs">
                            <p class="text-[11px] font-bold text-[#3E2723]">
                                Merchant: <span x-text="settings.qris_merchant_name"></span> • NMID:
                                <span class="font-mono text-[#B45309]" x-text="settings.qris_nmid"></span>
                            </p>

                            <div class="my-2 flex w-full max-w-[230px] items-center justify-center overflow-hidden rounded-xl border border-[#E5D3C3] bg-white p-1.5 shadow-2xs">
                                <img
                                    x-show="!qrisImageError"
                                    :src="settings.qris_image || '/images/qris-kueku.jpeg'"
                                    alt="QRIS Pembayaran Kueku"
                                    x-on:error="qrisImageError = true"
                                    class="mx-auto max-h-48 w-auto max-w-full rounded-lg object-contain"
                                >
                                <div x-show="qrisImageError" x-cloak class="rounded-xl bg-[#F7EFE9] px-4 py-8 text-center">
                                    <p class="text-xs font-bold text-[#3E2723]">Gambar QRIS belum ditemukan</p>
                                    <p class="mt-1 text-[11px] text-[#5D4037]">Silakan gunakan tab Transfer SeaBank.</p>
                                </div>
                            </div>

                            <a
                                :href="settings.qris_image || '/images/qris-kueku.jpeg'"
                                download="QRIS-Kueku-Dapur-Ibu.jpeg"
                                class="inline-flex items-center justify-center gap-1.5 rounded-full bg-[#3E2723] px-3.5 py-1.5 text-[11px] font-bold text-white shadow-xs transition-colors hover:bg-[#D97706]"
                            >
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="7 10 12 15 17 10" /><line x1="12" x2="12" y1="15" y2="3" />
                                </svg>
                                <span>Simpan Gambar QRIS</span>
                            </a>

                            <p class="mt-1.5 text-[11px] leading-snug text-[#5D4037]">
                                Scan e-wallet / m-banking sesuai nominal
                                <strong class="text-[#3E2723]" x-text="formatRupiah(activeOrder?.total_amount)"></strong> lalu konfirmasi di bawah.
                            </p>
                        </div>
                    </template>

                    <template x-if="paymentTab === 'transfer'">
                        <div class="flex flex-col justify-between gap-3 rounded-2xl border border-[#E5D3C3] bg-white p-4 shadow-xs sm:flex-row sm:items-center">
                            <div>
                                <span class="inline-block rounded-lg bg-[#FEF3C7] px-2.5 py-1 text-xs font-extrabold text-[#B45309]" x-text="settings.bank_name || 'SeaBank'"></span>
                                <p class="mt-2 font-mono text-xl font-extrabold tracking-wide text-[#3E2723]" x-text="settings.bank_account"></p>
                                <p class="mt-0.5 text-xs font-medium text-[#5D4037]" x-text="`a.n. ${settings.bank_holder}`"></p>
                            </div>

                            <button
                                type="button"
                                @click="copyText(settings.bank_account, 'bankAccount')"
                                class="inline-flex shrink-0 items-center justify-center rounded-full border border-[#E5D3C3] bg-[#FDF8F5] px-4 py-2.5 text-xs font-bold text-[#3E2723] transition-colors hover:border-[#D97706] hover:bg-[#FEF3C7]"
                                x-text="copiedKey === 'bankAccount' ? 'Tersalin!' : 'Salin Rekening'"
                            ></button>
                        </div>
                    </template>

                    <div class="rounded-xl border border-[#E5D3C3] bg-[#F7EFE9] px-3 py-2">
                        <p class="text-[11px] leading-relaxed font-medium text-[#3E2723]">
                            Setelah transfer via QRIS atau <span x-text="settings.bank_name"></span>
                            (<span class="font-mono font-bold" x-text="settings.bank_account"></span>), klik tombol hijau di bawah dan
                            <strong>lampirkan foto bukti transfer di chat WhatsApp Ibu</strong>.
                        </p>
                    </div>
                </div>
            </template>

            <template x-if="paymentConfirmError">
                <p class="rounded-xl border border-red-200 bg-red-50 p-2.5 text-xs font-semibold text-red-700" x-text="paymentConfirmError"></p>
            </template>
        </div>

        <div class="flex shrink-0 flex-col gap-2 border-t border-[#E5D3C3] bg-[#F7EFE9] px-4 py-2.5 sm:flex-row sm:px-5 sm:py-3">
            <template x-if="!isOrderExpiredOrCancelled">
                <div class="flex w-full flex-col gap-2.5 sm:flex-row">
                    <a
                        :href="paymentWaUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        @click="confirmPaymentViaWhatsApp()"
                        class="flex min-h-[48px] flex-1 items-center justify-center gap-2 rounded-full bg-[#1E7A44] px-4 py-2.5 text-center text-sm font-bold text-white shadow-sm hover:bg-[#166035]"
                    >
                        <span>Kirim Bukti &amp; Konfirmasi via WhatsApp</span>
                    </a>

                    <!-- Hidden until buyer clicks green WhatsApp confirmation button -->
                    <button
                        x-show="isOrderConfirmedByBuyer"
                        x-cloak
                        type="button"
                        @click="const code = activeOrder.order_code; closePaymentModal(); openTrackModal(code)"
                        class="flex min-h-[44px] items-center justify-center gap-1.5 rounded-full border border-[#3E2723]/25 bg-white px-5 py-2.5 text-sm font-bold text-[#3E2723] hover:border-[#D97706] hover:bg-[#FDF8F5]"
                    >
                        <span>Lacak Pesanan</span>
                    </button>
                </div>
            </template>

            <template x-if="isOrderExpiredOrCancelled">
                <button
                    type="button"
                    @click="closePaymentModal()"
                    class="flex min-h-11 w-full items-center justify-center rounded-full bg-[#3E2723] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#D97706]"
                >Kembali ke Katalog Kue</button>
            </template>
        </div>
    </div>
</div>
