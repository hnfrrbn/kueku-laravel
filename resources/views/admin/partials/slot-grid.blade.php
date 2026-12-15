<section class="overflow-hidden rounded-2xl border-2 border-[#D7BFA6] bg-[#FAF4EE] shadow-xs">
    <div class="flex flex-col justify-between gap-3 border-b-2 border-[#E5D3C3] bg-white px-4 py-3 sm:flex-row sm:items-center">
        <div>
            <h2 class="font-display text-base font-bold text-[#3E2723] sm:text-lg">Status &amp; Slot Kue Harian</h2>
            <p class="text-xs text-[#5D4037]">
                Klik kotak <strong class="text-emerald-700">hijau</strong> untuk input pesanan manual, atau klik kotak berwarna untuk cek detail pemesan.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                @click="changeSlotDate(summary.today_date)"
                class="rounded-full px-3.5 py-1.5 text-xs font-bold transition-colors"
                :class="slotDate === summary.today_date ? 'bg-[#3E2723] text-white' : 'border border-[#E5D3C3] bg-white text-[#5D4037] hover:bg-[#F7EFE9]'"
            >Hari Ini</button>

            <button
                type="button"
                @click="changeSlotDate(summary.tomorrow_date)"
                class="rounded-full px-3.5 py-1.5 text-xs font-bold transition-colors"
                :class="slotDate === summary.tomorrow_date ? 'bg-[#3E2723] text-white' : 'border border-[#E5D3C3] bg-white text-[#5D4037] hover:bg-[#F7EFE9]'"
            >Besok</button>

            <input
                type="date"
                aria-label="Pilih tanggal slot kue"
                :value="slotDate"
                @change="changeSlotDate($event.target.value)"
                class="rounded-full border border-[#E5D3C3] bg-white px-3 py-1 text-xs font-bold text-[#3E2723] focus:border-[#D97706] focus:outline-none"
            >
        </div>
    </div>

    <!-- Legenda Warna -->
    <div class="flex flex-wrap items-center gap-x-5 gap-y-2 border-b border-[#E5D3C3] bg-[#FDF8F5] px-4 py-2 text-xs font-semibold text-[#5D4037]">
        <span class="inline-flex items-center gap-1.5">
            <span class="h-3 w-3 rounded-xs bg-emerald-500"></span>
            <span>Tersedia (Klik untuk Pesanan Manual)</span>
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="h-3 w-3 rounded-xs bg-sky-500"></span>
            <span>Diproses</span>
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="h-3 w-3 rounded-xs bg-red-500"></span>
            <span>Lunas</span>
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="h-3 w-3 rounded-xs bg-amber-500"></span>
            <span>Menunggu Bayar WA</span>
        </span>
    </div>

    <div class="space-y-5 p-4">
        <template x-for="group in slotCategories" :key="group.category">
            <div class="space-y-2.5">
                <div class="flex items-center gap-3">
                    <span class="rounded-lg bg-[#3E2723] px-2.5 py-1 text-[11px] font-extrabold tracking-widest text-[#FDF8F5] uppercase" x-text="group.category"></span>
                    <span class="h-0.5 flex-1 bg-[#D7BFA6]"></span>
                    <span class="text-xs font-bold text-[#8D6E63]" x-text="`${group.items.length} menu`"></span>
                </div>

                <div class="space-y-3">
                    <template x-for="row in group.items" :key="row.product_id">
                        <article
                            class="rounded-2xl border-2 border-[#D7BFA6] bg-white p-4 shadow-sm transition-colors"
                            :class="!row.is_active ? 'bg-red-50/30 opacity-80' : 'hover:border-[#D97706]'"
                        >
                            <div class="flex flex-col gap-4 md:flex-row md:items-center">
                                <!-- Info Kue Kiri + Garis Vertikal Pemisah -->
                                <div class="w-full shrink-0 md:w-80 md:border-r-2 md:border-[#E5D3C3] md:pr-5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="rounded-md bg-[#F7EFE9] px-2 py-0.5 text-[10px] font-extrabold tracking-wider text-[#B45309] uppercase" x-text="row.category"></span>
                                        <span
                                            class="rounded-full border px-2.5 py-0.5 text-[11px] font-extrabold"
                                            :class="(!row.is_active || row.daily_quota <= 0 || row.remaining_slot === 0) ? 'border-red-200 bg-red-50 text-red-700' : 'border-emerald-200 bg-emerald-50 text-emerald-800'"
                                            x-text="(!row.is_active || row.daily_quota <= 0) ? 'Habis / Nonaktif' : (row.remaining_slot === 0 ? 'Penuh (0 Slot)' : `Sisa ${row.remaining_slot} Slot`)"
                                        ></span>
                                    </div>

                                    <h4 class="font-display mt-2 text-base leading-snug font-bold text-[#3E2723]" x-text="row.name"></h4>

                                    <div class="mt-1.5 flex items-center justify-between text-xs text-[#5D4037]">
                                        <span>Mulai <strong class="font-extrabold text-[#3E2723] tabular-nums" x-text="formatRupiah(row.base_price)"></strong></span>
                                        <span class="text-[11px] font-medium text-[#8D6E63]" x-text="`Kuota: ${row.daily_quota}`"></span>
                                    </div>
                                </div>

                                <!-- Kotak Nomor Slot Interaktif Kanan -->
                                <div class="min-w-0 flex-1">
                                    <p class="mb-2 text-[11px] font-bold tracking-wide text-[#8D6E63] uppercase">Pilih / Cek Slot Harian:</p>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <template x-if="row.total_boxes === 0">
                                            <span class="rounded-lg border border-dashed border-[#D7BFA6] bg-[#FDF8F5] px-3 py-1.5 text-xs font-semibold text-[#8D6E63]">
                                                Kuota harian diatur 0 (tidak ada slot tersedia).
                                            </span>
                                        </template>
                                        <template x-for="num in row.total_boxes" :key="num">
                                            <div>
                                                <template x-if="row.booked_slots[num - 1]">
                                                    <button
                                                        type="button"
                                                        @click="openSlotDetail(row.name, num, row.booked_slots[num - 1])"
                                                        :title="`Slot #${num}: ${row.booked_slots[num - 1].customer_name} (#${row.booked_slots[num - 1].order_code})`"
                                                        class="flex h-8 w-8 items-center justify-center rounded-lg text-xs font-bold text-white shadow-2xs transition-transform hover:scale-105"
                                                        :class="{
                                                            'bg-red-500 hover:bg-red-600': row.booked_slots[num - 1].color === 'red',
                                                            'bg-sky-500 hover:bg-sky-600': row.booked_slots[num - 1].color === 'blue',
                                                            'bg-amber-500 hover:bg-amber-600': row.booked_slots[num - 1].color === 'orange'
                                                        }"
                                                        x-text="num"
                                                    ></button>
                                                </template>

                                                <template x-if="!row.booked_slots[num - 1] && row.is_active">
                                                    <button
                                                        type="button"
                                                        @click="openManualOrderModal(row.product_id, slotDate)"
                                                        :title="`Slot #${num} Tersedia — Klik untuk + Pesanan Manual`"
                                                        class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-500 text-xs font-bold text-white shadow-2xs transition-all hover:scale-105 hover:bg-emerald-600 active:scale-95"
                                                        x-text="num"
                                                    ></button>
                                                </template>

                                                <template x-if="!row.booked_slots[num - 1] && !row.is_active">
                                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gray-200 text-xs font-bold text-gray-500 select-none" x-text="num"></span>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </template>
                </div>
            </div>
        </template>
    </div>
</section>
