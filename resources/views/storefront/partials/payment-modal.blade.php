<div
    x-show="paymentModalOpen && activeOrder"
    x-cloak
    class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="payment-modal-title"
>
    <div class="fixed inset-0 bg-[#261714]/65 backdrop-blur-[2px]" @click="closePaymentModal()" aria-hidden="true"></div>

    <div class="animate-modal-pop relative z-10 flex max-h-[94vh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl border border-[#E5D3C3] bg-[#FDF8F5] shadow-2xl sm:rounded-3xl" @click.stop>
        <div class="flex items-start justify-between gap-3 border-b border-[#E5D3C3] bg-gradient-to-r from-[#3E2723] to-[#5D4037] px-5 py-4 text-[#FDF8F5]">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#D97706] px-2.5 py-0.5 text-[11px] font-bold text-white" x-text="isOrderExpiredOrCancelled ? 'Pesanan Dibatalkan Otomatis' : (isOrderConfirmedByBuyer ? 'Konfirmasi Terkirim' : 'Pesanan Berhasil Dibuat')"></span>
                <h2 id="payment-modal-title" class="font-display mt-1.5 text-xl font-bold sm:text-2xl">Instruksi Pembayaran</h2>
            </div>

            <button type="button" @click="closePaymentModal()" aria-label="Tutup instruksi pembayaran" class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15 text-white hover:bg-white/25">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18" /><path d="m6 6 12 12" /></svg>
            </button>
        </div>

        <div class="kueku-scroll flex-1 space-y-4 overflow-y-auto p-5 sm:p-6">
            <!-- 30-Minute Countdown / Confirmed / Expired Banner -->
            <template x-if="isOrderExpiredOrCancelled">
                <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-900">
                    <p class="font-bold">Waktu pembayaran habis — pesanan dibatalkan otomatis</p>
                    <p class="mt-1 text-xs text-red-800">
                        Slot kue dari pesanan <strong x-text="`#${activeOrder?.order_code}`"></strong> telah dikembalikan ke katalog. Silakan buat pesanan baru jika masih berminat.
                    </p>
                </div>
            </template>

            <template x-if="!isOrderExpiredOrCancelled && isOrderConfirmedByBuyer">
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-950">
                    <p class="font-bold">Konfirmasi terkirim!</p>
                    <p class="mt-0.5 text-xs text-emerald-800">
                        Pastikan foto bukti transfer sudah dikirim di chat WhatsApp Ibu. Ibu akan segera ACC pesanan <strong x-text="`#${activeOrder?.order_code}`"></strong> Anda.
                    </p>
                </div>
            </template>

            <template x-if="!isOrderExpiredOrCancelled && !isOrderConfirmedByBuyer">
                <div class="flex items-center justify-between gap-3 rounded-2xl border px-4 py-3" :class="isUrgentCountdown ? 'border-red-300 bg-red-50 text-red-900' : 'border-[#D97706]/40 bg-[#FEF3C7] text-[#3E2723]'">
                    <div class="text-xs sm:text-sm">
                        <p class="font-bold">
                            Selesaikan pembayaran dalam
                            <span class="font-mono text-base font-extrabold tabular-nums" x-text="formattedCountdown"></span>
                        </p>
                        <p class="text-[11px] opacity-80">
                            Jika lewat 30 menit tanpa konfirmasi, pesanan batal &amp; slot kue dikembalikan otomatis.
                        </p>
                    </div>
                </div>
            </template>

            <!-- Order Code & Total Highlight -->
            <div class="rounded-2xl border border-[#D97706]/40 bg-[#FEF3C7]/45 p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-[11px] font-bold tracking-wider text-[#B45309] uppercase">Kode Pesanan Anda</p>
                        <div class="mt-0.5 flex items-center gap-2">
                            <span class="font-display text-2xl font-extrabold tracking-tight text-[#3E2723]" x-text="activeOrder?.order_code"></span>
                            <button type="button" @click="copyText(activeOrder?.order_code, 'orderCode')" class="rounded-full border border-[#D97706]/40 bg-white px-2.5 py-1 text-[11px] font-bold text-[#3E2723] hover:bg-[#F7EFE9]" x-text="copiedKey === 'orderCode' ? 'Tersalin!' : 'Salin'"></button>
                        </div>
                    </div>

                    <div class="text-left sm:text-right">
                        <p class="text-[11px] font-bold tracking-wider text-[#B45309] uppercase">Total Pembayaran</p>
                        <div class="mt-0.5 flex items-center gap-2">
                            <span class="text-xl font-extrabold text-[#3E2723] tabular-nums" x-text="formatRupiah(activeOrder?.total_amount)"></span>
                            <button type="button" @click="copyText(activeOrder?.total_amount, 'amount')" class="rounded-full border border-[#D97706]/40 bg-white px-2 py-0.5 text-[11px] font-bold text-[#3E2723]" x-text="copiedKey === 'amount' ? 'Tersalin!' : 'Salin'"></button>
                        </div>
                    </div>
                </div>

                <p class="mt-2.5 border-t border-[#D97706]/20 pt-2 text-xs text-[#5D4037]">
                    Jadwal: <strong x-text="formatDate(activeOrder?.delivery_date)"></strong>
                    (<span x-text="activeOrder?.delivery_session"></span>) • <span x-text="activeOrder?.delivery_method"></span>
                </p>
            </div>

            <!-- ONLY QRIS & SeaBank Tabs -->
            <template x-if="!isOrderExpiredOrCancelled">
                <div class="space-y-3">
                    <div class="grid grid-cols-2 gap-2 rounded-2xl bg-[#EFE3D8] p-1">
                        <button
                            type="button"
                            @click="paymentTab = 'qris'"
                            class="flex items-center justify-center gap-1.5 rounded-xl py-2.5 text-xs font-bold transition-all sm:text-sm"
                            :class="paymentTab === 'qris' ? 'bg-white text-[#3E2723] shadow-xs' : 'text-[#5D4037] hover:text-[#3E2723]'"
                        >QRIS Instan</button>
                        <button
                            type="button"
                            @click="paymentTab = 'transfer'"
                            class="flex items-center justify-center gap-1.5 rounded-xl py-2.5 text-xs font-bold transition-all sm:text-sm"
                            :class="paymentTab === 'transfer' ? 'bg-white text-[#3E2723] shadow-xs' : 'text-[#5D4037] hover:text-[#3E2723]'"
                            x-text="`Transfer ${settings.bank_name || 'SeaBank'}`"
                        ></button>
                    </div>

                    <template x-if="paymentTab === 'qris'">
                        <div class="flex flex-col items-center rounded-2xl border border-[#E5D3C3] bg-white p-5 text-center shadow-xs">
                            <p class="text-xs font-bold text-[#3E2723] sm:text-sm">
                                Merchant: <span x-text="settings.qris_merchant_name"></span> • NMID:
                                <span class="font-mono text-[#B45309]" x-text="settings.qris_nmid"></span>
                            </p>

                            <div class="my-4 w-full max-w-xs overflow-hidden rounded-2xl border border-[#E5D3C3] bg-white p-3 shadow-xs">
                                <img
                                    x-show="!qrisImageError"
                                    :src="settings.qris_image || '/images/qris-kueku.jpeg'"
                                    alt="QRIS Pembayaran Kueku"
                                    x-on:error="qrisImageError = true"
                                    class="mx-auto h-auto w-full rounded-xl object-contain"
                                >
                                <div x-show="qrisImageError" x-cloak class="rounded-xl bg-[#F7EFE9] px-4 py-10 text-center">
                                    <p class="text-xs font-bold text-[#3E2723]">Gambar QRIS belum ditemukan</p>
                                    <p class="mt-1 text-[11px] text-[#5D4037]">Silakan gunakan tab Transfer SeaBank.</p>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="downloadQris()"
                                class="inline-flex items-center justify-center gap-2 rounded-full bg-[#3E2723] px-5 py-2.5 text-xs font-bold text-white shadow-xs transition-colors hover:bg-[#D97706] sm:text-sm"
                            >
                                <span>Simpan / Unduh Gambar QRIS</span>
                            </button>

                            <p class="mt-3 text-xs leading-relaxed text-[#5D4037]">
                                Scan menggunakan e-wallet atau aplikasi mobile banking apa saja sesuai nominal
                                <strong class="text-[#3E2723]" x-text="formatRupiah(activeOrder?.total_amount)"></strong>.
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

                    <div class="rounded-2xl border border-[#E5D3C3] bg-[#F7EFE9] p-4">
                        <p class="text-xs leading-relaxed font-medium text-[#3E2723] sm:text-sm">
                            Setelah transfer via QRIS atau <span x-text="settings.bank_name"></span>
                            (<span class="font-mono font-bold" x-text="settings.bank_account"></span>), klik tombol hijau di bawah dan
                            <strong>lampirkan foto bukti transfer di chat WhatsApp Ibu</strong>.
                        </p>
                    </div>
                </div>
            </template>

            <template x-if="paymentConfirmError">
                <p class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs font-semibold text-red-700" x-text="paymentConfirmError"></p>
            </template>
        </div>

        <div class="flex flex-col gap-2.5 border-t border-[#E5D3C3] bg-[#F7EFE9] px-5 py-4 sm:flex-row">
            <template x-if="!isOrderExpiredOrCancelled">
                <div class="flex w-full flex-col gap-2.5 sm:flex-row">
                    <a
                        :href="paymentWaUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        @click="confirmPaymentViaWhatsApp()"
                        class="flex min-h-12 flex-1 items-center justify-center gap-2 rounded-full bg-[#1E7A44] px-5 py-2.5 text-center text-sm font-bold text-white shadow-sm hover:bg-[#166035]"
                    >
                        <span>Kirim Bukti &amp; Konfirmasi via WhatsApp</span>
                    </a>

                    <!-- Hidden until buyer clicks green WhatsApp confirmation button -->
                    <button
                        x-show="isOrderConfirmedByBuyer"
                        x-cloak
                        type="button"
                        @click="const code = activeOrder.order_code; closePaymentModal(); openTrackModal(code)"
                        class="flex min-h-12 items-center justify-center gap-1.5 rounded-full border border-[#3E2723]/25 bg-white px-5 py-2.5 text-sm font-bold text-[#3E2723] hover:border-[#D97706] hover:bg-[#FDF8F5]"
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
