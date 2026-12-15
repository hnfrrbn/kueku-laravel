<!-- 1. Modal Detail Slot Berwarna -->
<div x-show="slotDetailModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-[#261714]/60 p-4" @click="slotDetailModal = null" role="dialog" aria-modal="true">
    <div class="animate-modal-pop w-full max-w-md overflow-hidden rounded-3xl border border-[#E5D3C3] bg-[#FDF8F5] shadow-2xl" @click.stop>
        <div class="flex items-center justify-between border-b border-[#E5D3C3] bg-[#3E2723] px-5 py-3.5 text-[#FDF8F5]">
            <div>
                <p class="text-[11px] font-bold text-[#F59E0B] uppercase" x-text="`Slot #${slotDetailModal?.slotNumber}`"></p>
                <h3 class="font-display text-base font-bold sm:text-lg" x-text="slotDetailModal?.productName"></h3>
            </div>
            <button type="button" @click="slotDetailModal = null" aria-label="Tutup detail slot" class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15 hover:bg-white/25">✕</button>
        </div>

        <div class="space-y-3 p-5 text-sm text-[#3E2723]">
            <div class="flex items-center justify-between gap-2">
                <span class="font-mono text-base font-extrabold text-[#D97706]" x-text="`#${slotDetailModal?.detail.order_code}`"></span>
                <span
                    class="rounded-full border px-3 py-0.5 text-xs font-extrabold"
                    :class="{
                        'bg-red-100 text-red-800 border-red-200': slotDetailModal?.detail.color === 'red',
                        'bg-sky-100 text-sky-900 border-sky-200': slotDetailModal?.detail.color === 'blue',
                        'bg-amber-100 text-amber-900 border-amber-200': slotDetailModal?.detail.color === 'orange'
                    }"
                    x-text="slotDetailModal?.detail.status_label"
                ></span>
            </div>

            <div class="space-y-2 rounded-2xl border border-[#E5D3C3] bg-white p-4">
                <p class="font-bold" x-text="slotDetailModal?.detail.customer_name"></p>
                <template x-if="slotDetailModal?.detail.customer_phone">
                    <p class="text-xs text-[#5D4037]" x-text="`WhatsApp: ${slotDetailModal?.detail.customer_phone}`"></p>
                </template>
                <p class="text-xs text-[#5D4037]" x-text="`${slotDetailModal?.detail.variant_name} • Topping ${slotDetailModal?.detail.topping_name}`"></p>
                <p class="text-xs text-[#5D4037]" x-text="`${slotDetailModal?.detail.delivery_date_label} (${slotDetailModal?.detail.delivery_session}) • ${slotDetailModal?.detail.delivery_method}`"></p>
            </div>

            <div class="flex items-center justify-end gap-2 pt-1">
                <template x-if="slotDetailModal?.detail.customer_phone">
                    <a :href="slotWaUrl(slotDetailModal.detail)" target="_blank" rel="noopener noreferrer" class="rounded-full bg-[#1E7A44] px-4 py-2 text-xs font-bold text-white hover:bg-[#166035]">
                        Chat WA Pembeli
                    </a>
                </template>
                <button type="button" @click="slotDetailModal = null" class="rounded-full border border-[#E5D3C3] bg-white px-4 py-2 text-xs font-bold text-[#5D4037] hover:bg-[#F7EFE9]">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- 2. Modal + Pesanan Manual -->
<div x-show="manualModalOpen" x-cloak class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-[#261714]/65" @click="manualModalOpen = false" aria-hidden="true"></div>
    <div class="animate-modal-pop relative z-10 flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-t-3xl border border-[#E5D3C3] bg-[#FDF8F5] shadow-2xl sm:rounded-3xl" @click.stop>
        <div class="flex items-center justify-between border-b border-[#E5D3C3] bg-[#3E2723] px-5 py-3.5 text-[#FDF8F5]">
            <h2 class="font-display text-lg font-bold sm:text-xl">+ Tambah Pesanan Manual (WhatsApp / Langsung)</h2>
            <button type="button" @click="manualModalOpen = false" aria-label="Tutup modal pesanan manual" class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15 hover:bg-white/25">✕</button>
        </div>

        <form @submit.prevent="submitManualOrder()" class="kueku-scroll flex-1 space-y-4 overflow-y-auto p-5">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#3E2723]">Nama Pemesan *</label>
                    <input type="text" required x-model="manualForm.customer_name" placeholder="Contoh: Ibu Dewi" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#3E2723]">No. WhatsApp Pembeli *</label>
                    <input type="text" required x-model="manualForm.customer_phone" placeholder="0812xxxxxxxx" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]">
                </div>
            </div>

            <div class="space-y-3 rounded-2xl border border-[#D97706]/35 bg-[#FEF3C7]/35 p-4">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#3E2723]">Menu Kue *</label>
                        <select x-model="manualForm.product_id" @change="onManualProductChange()" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm font-bold text-[#3E2723]">
                            <template x-for="p in products" :key="p.id">
                                <option :value="p.id" :disabled="!p.is_active || manualRemainingSlot(p) <= 0" x-text="`${p.name} (Sisa ${manualRemainingSlot(p)} slot)`"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#3E2723]">Ukuran Loyang / Box *</label>
                        <select x-model="manualForm.variant_id" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]">
                            <template x-for="v in (manualSelectedProduct?.variants || [])" :key="v.id">
                                <option :value="v.id" x-text="`${v.label} — ${formatRupiah(v.price)}`"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#3E2723]">Topping</label>
                        <select x-model="manualForm.topping_name" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]">
                            <template x-for="t in (manualSelectedProduct?.toppings || [])" :key="t.name">
                                <option :value="t.name" x-text="t.extra_price > 0 ? `${t.name} (+${formatRupiah(t.extra_price)})` : t.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#3E2723]" x-text="`Jumlah (Maks tgl ini: ${manualSelectedRemainingSlot}) *`"></label>
                        <input type="number" min="1" :max="Math.max(1, manualSelectedRemainingSlot)" x-model.number="manualForm.quantity" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm font-extrabold text-[#3E2723] tabular-nums">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#3E2723]">Catatan Kue</label>
                        <input type="text" x-model="manualForm.note" placeholder="Opsional" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#3E2723]">Tanggal Pengambilan *</label>
                    <input type="date" required x-model="manualForm.delivery_date" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#3E2723]">Sesi Jam *</label>
                    <select x-model="manualForm.delivery_session" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]">
                        <option value="Pagi 08.00-11.00">Pagi 08.00-11.00</option>
                        <option value="Sore 14.00-17.00">Sore 14.00-17.00</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#3E2723]">Metode Pengambilan</label>
                    <div class="flex h-[38px] items-center rounded-xl border border-[#E5D3C3] bg-[#F7EFE9] px-3 text-xs font-bold text-[#3E2723]">
                        Ambil di Rumah (Self-Pickup — Gratis)
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#3E2723]">Catatan Pengambilan / Jam Ambil (Opsional)</label>
                    <input type="text" x-model="manualForm.address" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#3E2723]">Metode Bayar</label>
                        <select x-model="manualForm.payment_method" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]">
                            <option value="SeaBank">SeaBank</option>
                            <option value="QRIS">QRIS</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#3E2723]">Status Awal</label>
                        <select x-model="manualForm.initial_status" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]">
                            <option value="lunas">Sudah Lunas (Masuk Antrean)</option>
                            <option value="diproses">Langsung Diproses / Dipanggang</option>
                            <option value="menunggu_bayar">Menunggu Bayar WA</option>
                        </select>
                    </div>
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs font-bold text-[#3E2723]">Kartu Ucapan (Opsional)</label>
                <input type="text" x-model="manualForm.greeting_card" placeholder="Ucapan..." class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]">
            </div>

            <div class="flex items-center justify-between rounded-2xl border border-[#E5D3C3] bg-white px-4 py-3 text-sm">
                <span class="font-semibold text-[#5D4037]">Estimasi Tagihan</span>
                <span class="text-lg font-extrabold text-[#3E2723] tabular-nums" x-text="formatRupiah(manualEstimatedTotal)"></span>
            </div>

            <template x-if="manualError">
                <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs font-semibold text-red-800" x-text="manualError"></div>
            </template>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="manualModalOpen = false" class="rounded-full border border-[#E5D3C3] bg-white px-4 py-2 text-xs font-bold text-[#5D4037]">Batal</button>
                <button type="submit" :disabled="manualSubmitting" class="rounded-full bg-[#1E7A44] px-6 py-2 text-xs font-bold text-white hover:bg-[#166035] disabled:opacity-60" x-text="manualSubmitting ? 'Menyimpan...' : 'Simpan Pesanan Manual'"></button>
            </div>
        </form>
    </div>
</div>

<!-- 3. Modal Rekap Dapur -->
<div x-show="recapModalOpen" x-cloak class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-[#261714]/65" @click="recapModalOpen = false" aria-hidden="true"></div>
    <div class="animate-modal-pop relative z-10 flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-t-3xl border border-[#E5D3C3] bg-[#FDF8F5] shadow-2xl sm:rounded-3xl" @click.stop>
        <div class="flex items-center justify-between border-b border-[#E5D3C3] bg-[#3E2723] px-5 py-3.5 text-[#FDF8F5]">
            <div>
                <h2 class="font-display text-lg font-bold sm:text-xl">Rekap Dapur (Kue Harus Dipanggang / Dikukus)</h2>
                <p class="text-[11px] text-[#EFE3D8]">Daftar kue Pre-Order (PO) aktif yang perlu disiapkan dapur per jadwal</p>
            </div>
            <button type="button" @click="recapModalOpen = false" aria-label="Tutup rekap dapur" class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15 hover:bg-white/25">✕</button>
        </div>

        <div id="printable-kitchen-recap" class="kueku-scroll flex-1 space-y-4 overflow-y-auto p-5">
            <div class="hidden border-b-2 border-[#3E2723] pb-2 print:block">
                <p class="font-display text-xl font-extrabold text-[#3E2723]">KUEKU • DAPUR IBU — REKAP PRODUKSI DAPUR</p>
                <p class="text-xs text-[#5D4037]">Rincian jumlah masing-masing kue yang harus diproduksi per jadwal pengambilan</p>
            </div>

            <template x-for="block in [
                { title: `Hari Ini (${summary.today_date_label || '-'})`, items: kitchenPrep.today || [], cls: 'bg-white border-[#E5D3C3]' },
                { title: `Besok (${summary.tomorrow_date_label || '-'})`, items: kitchenPrep.tomorrow || [], cls: 'bg-[#FEF3C7]/45 border-[#D97706]/35' },
                { title: `Lusa (${summary.day_after_date_label || '-'})`, items: kitchenPrep.day_after_tomorrow || [], cls: 'bg-white border-[#E5D3C3]' }
            ]" :key="block.title">
                <div class="rounded-2xl border p-4" :class="block.cls">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-extrabold text-[#3E2723]" x-text="block.title"></h3>
                        <span class="rounded-full bg-[#3E2723] px-2.5 py-0.5 text-xs font-bold text-white" x-text="`${block.items.reduce((s, i) => s + i.total_quantity, 0)} loyang/box`"></span>
                    </div>

                    <template x-if="block.items.length === 0">
                        <p class="mt-2 text-xs text-[#8D6E63]">Belum ada pesanan aktif.</p>
                    </template>

                    <template x-if="block.items.length > 0">
                        <ul class="mt-2.5 space-y-1.5 text-sm text-[#3E2723]">
                            <template x-for="(item, idx) in block.items" :key="idx">
                                <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-[#FDF8F5] px-3 py-1.5">
                                    <span class="font-semibold">
                                        • <span x-text="`${item.total_quantity}× ${item.product_name}`"></span>
                                        <span class="font-normal text-[#5D4037]" x-text="`(${item.variant_name} - ${item.topping_name})`"></span>
                                    </span>
                                    <span class="text-xs font-bold text-[#B45309]" x-text="`Pagi ${item.morning_quantity} • Sore ${item.afternoon_quantity}`"></span>
                                </li>
                            </template>
                        </ul>
                    </template>
                </div>
            </template>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-[#E5D3C3] bg-[#F7EFE9] px-5 py-3.5">
            <button type="button" @click="triggerPrintRecap()" class="inline-flex items-center gap-1.5 rounded-full bg-[#3E2723] px-5 py-2 text-xs font-bold text-white hover:bg-[#D97706] sm:text-sm">
                <span>Cetak Rekap (Print/PDF)</span>
            </button>
            <button type="button" @click="copyKitchenRecap()" class="rounded-full bg-[#1E7A44] px-5 py-2 text-xs font-bold text-white hover:bg-[#166035] sm:text-sm" x-text="recapCopied ? 'Rekap Tersalin!' : 'Salin Rekap ke WhatsApp'"></button>
            <button type="button" @click="recapModalOpen = false" class="rounded-full border border-[#E5D3C3] bg-white px-4 py-2 text-xs font-bold text-[#5D4037] sm:text-sm">Tutup</button>
        </div>
    </div>
</div>

<!-- 4. Modal Cetak Label Boks -->
<div x-show="printLabelOrder" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-[#261714]/70 p-4" @click="printLabelOrder = null" role="dialog" aria-modal="true">
    <div class="w-full max-w-lg space-y-4 rounded-3xl bg-[#FDF8F5] p-5 shadow-2xl" @click.stop>
        <div class="flex items-center justify-between">
            <h3 class="font-display text-lg font-bold text-[#3E2723]">Cetak Label Boks Kue</h3>
            <button type="button" @click="printLabelOrder = null" class="flex h-8 w-8 items-center justify-center rounded-full text-[#5D4037] hover:bg-[#EFE3D8]">✕</button>
        </div>

        <div id="printable-box-label" class="rounded-2xl border-2 border-[#3E2723] bg-white p-5 text-[#3E2723]">
            <div class="flex items-start justify-between border-b-2 border-dashed border-[#3E2723]/40 pb-3">
                <div>
                    <p class="font-display text-xl font-extrabold tracking-tight">KUEKU • DAPUR IBU</p>
                    <p class="text-[11px] font-semibold text-[#5D4037]">Artisanal Home Bakery • Fresh Made to Order</p>
                </div>
                <div class="text-right">
                    <p class="font-mono text-base font-extrabold text-[#D97706]" x-text="`#${printLabelOrder?.order_code}`"></p>
                    <span class="inline-block rounded border border-[#3E2723] px-2 py-0.5 text-[10px] font-bold uppercase" x-text="printLabelOrder?.delivery_method"></span>
                </div>
            </div>

            <div class="mt-3 space-y-1 border-b border-[#E5D3C3] pb-3 text-xs">
                <p><strong>Penerima:</strong> <span x-text="`${printLabelOrder?.customer_name} (${printLabelOrder?.customer_phone})`"></span></p>
                <p><strong>Jadwal Ambil:</strong> <span x-text="`${printLabelOrder?.delivery_date_label || ''} • ${printLabelOrder?.delivery_session || ''}`"></span></p>
                <p><strong>Catatan Ambil:</strong> <span x-text="printLabelOrder?.address"></span></p>
            </div>

            <div class="mt-3">
                <p class="text-[11px] font-bold tracking-wider text-[#5D4037] uppercase">Rincian Isi Boks:</p>
                <ul class="mt-1.5 space-y-1 text-xs">
                    <template x-for="item in (printLabelOrder?.items || [])" :key="item.id">
                        <li class="border-b border-dotted border-[#E5D3C3] pb-1 last:border-b-0">
                            <p class="font-bold" x-text="`${item.quantity}× ${item.product_name}`"></p>
                            <p class="text-[11px] text-[#5D4037]" x-text="`${item.variant_name} • Topping: ${item.topping_name}${item.note ? ' • Catatan: ' + item.note : ''}`"></p>
                        </li>
                    </template>
                </ul>
            </div>

            <template x-if="printLabelOrder?.greeting_card">
                <div class="mt-3 rounded-xl border border-dashed border-[#D97706] bg-[#FDF8F5] p-3 text-xs">
                    <p class="text-[10px] font-bold tracking-wider text-[#B45309] uppercase">Kartu Ucapan:</p>
                    <p class="font-display mt-1 text-sm italic" x-text="`“${printLabelOrder.greeting_card}”`"></p>
                </div>
            </template>
        </div>

        <div class="flex justify-end gap-2">
            <button type="button" @click="printLabelOrder = null" class="rounded-full border border-[#E5D3C3] bg-white px-4 py-2 text-xs font-bold text-[#5D4037]">Tutup</button>
            <button type="button" @click="triggerPrintLabel()" class="rounded-full bg-[#D97706] px-5 py-2 text-xs font-bold text-white hover:bg-[#B45309]">Cetak Sekarang</button>
        </div>
    </div>
</div>

<!-- 5. Modal Laporan Penghasilan & Export Excel -->
<div x-show="reportsModalOpen" x-cloak class="fixed inset-0 z-40 flex items-end justify-center p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-[#261714]/65" @click="reportsModalOpen = false" aria-hidden="true"></div>
    <div class="animate-modal-pop relative z-10 flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-t-3xl border border-[#E5D3C3] bg-[#FDF8F5] shadow-2xl sm:rounded-3xl" @click.stop>
        <div class="flex items-center justify-between border-b border-[#E5D3C3] bg-[#3E2723] px-5 py-3.5 text-[#FDF8F5]">
            <h2 class="font-display text-lg font-bold sm:text-xl">Rincian Laporan Penghasilan &amp; Export Excel</h2>
            <button type="button" @click="reportsModalOpen = false" class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15 hover:bg-white/25">✕</button>
        </div>

        <div class="kueku-scroll flex-1 space-y-4 overflow-y-auto p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex rounded-full border border-[#E5D3C3] bg-white p-1">
                    <template x-for="tab in ['Harian', 'Bulanan', 'Tahunan', 'Detail Pesanan']" :key="tab">
                        <button
                            type="button"
                            @click="reportsTab = tab"
                            class="rounded-full px-4 py-1.5 text-xs font-bold transition-colors"
                            :class="reportsTab === tab ? 'bg-[#3E2723] text-white' : 'text-[#5D4037] hover:bg-[#F7EFE9]'"
                            x-text="tab"
                        ></button>
                    </template>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="downloadExcel()" class="rounded-full bg-[#1E7A44] px-4 py-2 text-xs font-bold text-white hover:bg-[#166035]">
                        Unduh Excel 4 Sheet (.xlsx)
                    </button>
                    <button type="button" @click="exportMonthlyPdf()" class="rounded-full bg-rose-700 px-4 py-2 text-xs font-bold text-white hover:bg-rose-800">
                        Export PDF Bulanan
                    </button>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-[#E5D3C3] bg-white">
                <template x-if="reportsTab === 'Harian'">
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-xs sm:text-sm">
                            <thead class="border-b border-[#E5D3C3] bg-[#F7EFE9] text-[11px] font-extrabold text-[#5D4037] uppercase">
                                <tr class="divide-x divide-[#E5D3C3]">
                                    <th class="px-4 py-2.5">Tanggal Ambil</th>
                                    <th class="px-4 py-2.5 text-right">Pesanan</th>
                                    <th class="px-4 py-2.5 text-right">Kue Terjual</th>
                                    <th class="px-4 py-2.5 text-right">QRIS</th>
                                    <th class="px-4 py-2.5 text-right">Transfer</th>
                                    <th class="px-4 py-2.5 text-right">Total Penghasilan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E5D3C3]">
                                <template x-for="row in (reports.daily || [])" :key="row.date">
                                    <tr class="divide-x divide-[#E5D3C3]">
                                        <td class="px-4 py-2.5 font-bold" x-text="row.date_label"></td>
                                        <td class="px-4 py-2.5 text-right tabular-nums" x-text="row.order_count"></td>
                                        <td class="px-4 py-2.5 text-right tabular-nums" x-text="row.items_sold"></td>
                                        <td class="px-4 py-2.5 text-right font-semibold text-amber-800 tabular-nums" x-text="formatRupiah(row.qris_revenue ?? 0)"></td>
                                        <td class="px-4 py-2.5 text-right font-semibold text-sky-800 tabular-nums" x-text="formatRupiah(row.transfer_revenue ?? 0)"></td>
                                        <td class="px-4 py-2.5 text-right font-extrabold tabular-nums" x-text="formatRupiah(row.revenue)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </template>

                <template x-if="reportsTab === 'Bulanan'">
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-xs sm:text-sm">
                            <thead class="border-b border-[#E5D3C3] bg-[#F7EFE9] text-[11px] font-extrabold text-[#5D4037] uppercase">
                                <tr class="divide-x divide-[#E5D3C3]">
                                    <th class="px-4 py-2.5">Bulan</th>
                                    <th class="px-4 py-2.5 text-right">Pesanan</th>
                                    <th class="px-4 py-2.5 text-right">Kue Terjual</th>
                                    <th class="px-4 py-2.5 text-right">QRIS</th>
                                    <th class="px-4 py-2.5 text-right">Transfer</th>
                                    <th class="px-4 py-2.5 text-right">Total Penghasilan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E5D3C3]">
                                <template x-for="row in (reports.monthly || [])" :key="row.month">
                                    <tr class="divide-x divide-[#E5D3C3]">
                                        <td class="px-4 py-2.5 font-bold" x-text="row.month_label"></td>
                                        <td class="px-4 py-2.5 text-right tabular-nums" x-text="row.order_count"></td>
                                        <td class="px-4 py-2.5 text-right tabular-nums" x-text="row.items_sold"></td>
                                        <td class="px-4 py-2.5 text-right font-semibold text-amber-800 tabular-nums" x-text="formatRupiah(row.qris_revenue ?? 0)"></td>
                                        <td class="px-4 py-2.5 text-right font-semibold text-sky-800 tabular-nums" x-text="formatRupiah(row.transfer_revenue ?? 0)"></td>
                                        <td class="px-4 py-2.5 text-right font-extrabold tabular-nums" x-text="formatRupiah(row.revenue)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </template>

                <template x-if="reportsTab === 'Tahunan'">
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-xs sm:text-sm">
                            <thead class="border-b border-[#E5D3C3] bg-[#F7EFE9] text-[11px] font-extrabold text-[#5D4037] uppercase">
                                <tr class="divide-x divide-[#E5D3C3]">
                                    <th class="px-4 py-2.5">Tahun</th>
                                    <th class="px-4 py-2.5 text-right">Pesanan</th>
                                    <th class="px-4 py-2.5 text-right">Kue Terjual</th>
                                    <th class="px-4 py-2.5 text-right">QRIS</th>
                                    <th class="px-4 py-2.5 text-right">Transfer</th>
                                    <th class="px-4 py-2.5 text-right">Total Penghasilan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E5D3C3]">
                                <template x-for="row in (reports.yearly || [])" :key="row.year">
                                    <tr class="divide-x divide-[#E5D3C3]">
                                        <td class="px-4 py-2.5 font-bold" x-text="row.year"></td>
                                        <td class="px-4 py-2.5 text-right tabular-nums" x-text="row.order_count"></td>
                                        <td class="px-4 py-2.5 text-right tabular-nums" x-text="row.items_sold"></td>
                                        <td class="px-4 py-2.5 text-right font-semibold text-amber-800 tabular-nums" x-text="formatRupiah(row.qris_revenue ?? 0)"></td>
                                        <td class="px-4 py-2.5 text-right font-semibold text-sky-800 tabular-nums" x-text="formatRupiah(row.transfer_revenue ?? 0)"></td>
                                        <td class="px-4 py-2.5 text-right font-extrabold tabular-nums" x-text="formatRupiah(row.revenue)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </template>

                <template x-if="reportsTab === 'Detail Pesanan'">
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead class="border-b border-[#E5D3C3] bg-[#F7EFE9] text-[11px] font-extrabold text-[#5D4037] uppercase">
                                <tr class="divide-x divide-[#E5D3C3]">
                                    <th class="px-3 py-2.5">Kode</th>
                                    <th class="px-3 py-2.5">Tanggal Ambil</th>
                                    <th class="px-3 py-2.5">Pemesan</th>
                                    <th class="px-3 py-2.5">Detail Kue</th>
                                    <th class="px-3 py-2.5">Metode</th>
                                    <th class="px-3 py-2.5">Status</th>
                                    <th class="px-3 py-2.5 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E5D3C3]">
                                <template x-for="row in (reports.all_orders || [])" :key="row.order_code">
                                    <tr class="divide-x divide-[#E5D3C3]">
                                        <td class="whitespace-nowrap px-3 py-2 font-mono font-bold text-[#D97706]" x-text="row.order_code"></td>
                                        <td class="whitespace-nowrap px-3 py-2" x-text="row.delivery_date_label || row.order_date_label"></td>
                                        <td class="px-3 py-2 font-semibold" x-text="row.customer_name"></td>
                                        <td class="px-3 py-2" x-text="row.items_summary"></td>
                                        <td class="whitespace-nowrap px-3 py-2">
                                            <span class="inline-block rounded-full px-2 py-0.5 text-[10px] font-bold" :class="row.is_qris ? 'bg-amber-100 text-amber-900' : 'bg-sky-100 text-sky-900'" x-text="row.payment_method_label || row.payment_method"></span>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-2" x-text="row.status"></td>
                                        <td class="whitespace-nowrap px-3 py-2 text-right font-bold tabular-nums" x-text="formatRupiah(row.total_amount)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
