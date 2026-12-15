<div class="space-y-4">
    <template x-if="tableError">
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-bold text-red-800 sm:text-sm" x-text="tableError"></div>
    </template>

    <!-- Tabel Prioritas: Menunggu Konfirmasi Pembayaran -->
    <section class="overflow-hidden rounded-2xl border-2 border-amber-400 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b-2 border-amber-300 bg-[#FEF3C7]/85 px-4 py-2.5">
            <h2 class="font-display text-sm font-extrabold text-[#3E2723] sm:text-base" x-text="`Menunggu Konfirmasi Pembayaran (${pendingOrders.length})`"></h2>
            <span class="text-xs font-semibold text-[#B45309]">Cek bukti transfer WA lalu klik Lunas / ACC</span>
        </div>

        <template x-if="pendingOrders.length === 0">
            <div class="px-4 py-5 text-center text-xs font-semibold text-emerald-700 sm:text-sm">
                Tidak ada pesanan menunggu pembayaran saat ini. Semua pesanan sudah terverifikasi.
            </div>
        </template>

        <template x-if="pendingOrders.length > 0">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[980px] border-collapse text-left text-xs sm:text-sm">
                    <thead class="border-b-2 border-[#E5D3C3] bg-[#FDF8F5] text-[11px] font-extrabold tracking-wider text-[#5D4037] uppercase">
                        <tr class="divide-x divide-[#E5D3C3]">
                            <th class="min-w-44 whitespace-nowrap px-3.5 py-2.5">Kode Pesanan</th>
                            <th class="px-3.5 py-2.5">Pemesan &amp; WhatsApp</th>
                            <th class="min-w-64 px-3.5 py-2.5">Detail Kue</th>
                            <th class="px-3.5 py-2.5">Tanggal &amp; Sesi Ambil</th>
                            <th class="whitespace-nowrap px-3.5 py-2.5 text-right">Total Tagihan</th>
                            <th class="whitespace-nowrap px-3.5 py-2.5">Batas Waktu</th>
                            <th class="whitespace-nowrap px-3.5 py-2.5 text-right">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5D3C3]">
                        <template x-for="order in pendingOrders" :key="order.id">
                            <tr class="divide-x divide-[#E5D3C3] odd:bg-white even:bg-amber-50/25 hover:bg-[#FDF8F5]">
                                <td class="min-w-44 whitespace-nowrap px-3.5 py-3 align-top font-mono font-extrabold text-[#D97706]">
                                    <div x-text="`#${order.order_code}`"></div>
                                    <template x-if="order.payment_confirmed_by_buyer">
                                        <span class="mt-1 inline-block rounded-full bg-emerald-100 px-2 py-0.5 font-sans text-[10px] font-bold text-emerald-800">WA Terkirim</span>
                                    </template>
                                </td>

                                <td class="px-3.5 py-3 align-top">
                                    <p class="font-bold text-[#3E2723]" x-text="order.customer_name"></p>
                                    <a :href="buyerWaUrl(order)" target="_blank" rel="noopener noreferrer" class="mt-0.5 inline-flex items-center gap-1 whitespace-nowrap text-xs font-bold text-[#1E7A44] hover:underline" x-text="order.customer_phone"></a>
                                </td>

                                <td class="px-3.5 py-3 align-top text-xs text-[#3E2723]">
                                    <div class="space-y-1.5">
                                        <template x-for="item in order.items" :key="item.id">
                                            <div class="rounded-lg border border-[#E5D3C3] bg-[#FDF8F5] px-2.5 py-1.5 font-medium">
                                                <strong class="text-[#3E2723]" x-text="`${item.quantity}× ${item.product_name}`"></strong>
                                                <span class="block text-[11px] text-[#5D4037]" x-text="`${item.variant_name} • ${item.topping_name}`"></span>
                                            </div>
                                        </template>
                                    </div>
                                </td>

                                <td class="px-3.5 py-3 align-top text-xs text-[#5D4037]">
                                    <p class="font-bold text-[#3E2723]" x-text="order.delivery_date_label || formatDate(order.delivery_date)"></p>
                                    <p x-text="`${order.delivery_session} • ${order.delivery_method}`"></p>
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 align-top text-right font-extrabold text-[#3E2723] tabular-nums" x-text="formatRupiah(order.total_amount)"></td>

                                <td class="whitespace-nowrap px-3.5 py-3 align-top text-xs">
                                    <p class="font-semibold text-[#5D4037]" x-text="`Masuk ${order.created_wib || '-'}`"></p>
                                    <template x-if="order.payment_confirmed_by_buyer">
                                        <p class="font-bold text-emerald-700">Sudah klik konfirmasi WA</p>
                                    </template>
                                    <template x-if="!order.payment_confirmed_by_buyer && order.expires_at">
                                        <p class="font-bold text-red-700" x-text="`Hangus pukul ${order.expires_wib}`"></p>
                                    </template>
                                    <template x-if="!order.payment_confirmed_by_buyer && !order.expires_at">
                                        <p class="text-[#8D6E63]">Menunggu transfer WA</p>
                                    </template>
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 align-top text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            :disabled="busyOrderId === order.id"
                                            @click="changeOrderStatus(order, 'lunas')"
                                            class="inline-flex items-center gap-1 rounded-full bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white shadow-xs hover:bg-emerald-700 disabled:opacity-50"
                                        >Lunas / ACC</button>
                                        <button
                                            type="button"
                                            :disabled="busyOrderId === order.id"
                                            @click="changeOrderStatus(order, 'dibatalkan')"
                                            class="inline-flex items-center gap-1 rounded-full bg-red-600 px-3 py-1.5 text-xs font-bold text-white shadow-xs hover:bg-red-700 disabled:opacity-50"
                                        >Batal</button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </template>
    </section>

    <!-- Tabel Utama: Daftar Pesanan & Jadwal Pengambilan -->
    <section class="overflow-hidden rounded-2xl border-2 border-[#D7BFA6] bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b-2 border-[#E5D3C3] bg-[#FDF8F5] px-4 py-3">
            <h2 class="font-display text-base font-bold text-[#3E2723] sm:text-lg">Daftar Pesanan &amp; Jadwal Pengambilan</h2>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    @click="quickMode = 'all'"
                    class="rounded-full px-3.5 py-1 text-xs font-bold transition-colors"
                    :class="quickMode === 'all' ? 'bg-[#3E2723] text-white' : 'border border-[#E5D3C3] bg-white text-[#5D4037] hover:bg-[#F7EFE9]'"
                    x-text="`Semua (${orders.length})`"
                ></button>
                <button
                    type="button"
                    @click="quickMode = 'today'"
                    class="rounded-full px-3.5 py-1 text-xs font-bold transition-colors"
                    :class="quickMode === 'today' ? 'bg-[#D97706] text-white' : 'border border-[#E5D3C3] bg-white text-[#5D4037] hover:bg-[#F7EFE9]'"
                    x-text="`Hari Ini (${todayOrdersCount})`"
                ></button>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 border-b border-[#E5D3C3] bg-white px-4 py-2.5">
            <input
                type="text"
                x-model="searchQuery"
                placeholder="Cari Kode / Nama / No. WA..."
                class="min-w-52 flex-1 rounded-xl border border-[#E5D3C3] bg-[#FDF8F5] px-3 py-1.5 text-xs font-medium text-[#3E2723] focus:border-[#D97706] focus:outline-none sm:text-sm"
            >

            <select
                aria-label="Filter status pesanan"
                x-model="statusFilter"
                class="rounded-xl border border-[#E5D3C3] bg-[#FDF8F5] px-3 py-1.5 text-xs font-bold text-[#3E2723] sm:text-sm"
            >
                <option value="Semua">Semua Status</option>
                <option value="menunggu_bayar">Menunggu Bayar</option>
                <option value="lunas">Lunas</option>
                <option value="diproses">Diproses / Dipanggang</option>
                <option value="siap_kirim">Siap Diambil</option>
                <option value="selesai">Selesai</option>
                <option value="dibatalkan">Dibatalkan</option>
            </select>

            <input
                type="date"
                aria-label="Filter tanggal ambil"
                x-model="dateFilter"
                class="rounded-xl border border-[#E5D3C3] bg-[#FDF8F5] px-3 py-1.5 text-xs font-bold text-[#3E2723]"
            >

            <button
                type="button"
                @click="resetOrderFilters()"
                class="rounded-xl border border-[#E5D3C3] bg-white px-3 py-1.5 text-xs font-bold text-[#5D4037] hover:bg-[#F7EFE9]"
            >Reset</button>
        </div>

        <template x-if="filteredOrders.length === 0">
            <div class="p-8 text-center text-sm text-[#8D6E63]">Tidak ada pesanan yang sesuai filter.</div>
        </template>

        <template x-if="filteredOrders.length > 0">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1060px] border-collapse text-left text-xs sm:text-sm">
                    <thead class="border-b-2 border-[#E5D3C3] bg-[#F7EFE9] text-[11px] font-extrabold tracking-wider text-[#5D4037] uppercase">
                        <tr class="divide-x divide-[#E5D3C3]">
                            <th class="min-w-40 whitespace-nowrap px-3.5 py-2.5">Kode</th>
                            <th class="px-3.5 py-2.5">Pemesan &amp; WhatsApp</th>
                            <th class="min-w-64 px-3.5 py-2.5">Detail Kue &amp; Catatan</th>
                            <th class="px-3.5 py-2.5">Tanggal &amp; Sesi Ambil</th>
                            <th class="whitespace-nowrap px-3.5 py-2.5">Status</th>
                            <th class="whitespace-nowrap px-3.5 py-2.5 text-right">Total</th>
                            <th class="min-w-52 whitespace-nowrap px-3.5 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#D7BFA6]/80">
                        <template x-for="order in filteredOrders" :key="order.id">
                            <tr class="divide-x divide-[#E5D3C3] even:bg-stone-50/70 hover:bg-[#FEF3C7]/25">
                                <td class="min-w-40 whitespace-nowrap px-3.5 py-3 align-top font-mono font-extrabold text-[#D97706]">
                                    <div x-text="`#${order.order_code}`"></div>
                                    <div class="font-sans text-[10px] font-medium text-[#8D6E63]" x-text="order.created_wib"></div>
                                </td>

                                <td class="px-3.5 py-3 align-top">
                                    <p class="font-bold text-[#3E2723]" x-text="order.customer_name"></p>
                                    <a :href="buyerWaUrl(order)" target="_blank" rel="noopener noreferrer" class="mt-0.5 inline-flex items-center gap-1 whitespace-nowrap text-xs font-bold text-[#1E7A44] hover:underline" x-text="order.customer_phone"></a>
                                </td>

                                <td class="max-w-sm px-3.5 py-3 align-top text-xs text-[#3E2723]">
                                    <div class="space-y-1.5">
                                        <template x-for="item in order.items" :key="item.id">
                                            <div class="rounded-lg border border-[#E5D3C3] bg-[#FDF8F5]/80 px-2.5 py-1.5">
                                                <p class="font-bold text-[#3E2723]" x-text="`${item.quantity}× ${item.product_name}`"></p>
                                                <p class="text-[11px] text-[#5D4037]" x-text="`${item.variant_name} • ${item.topping_name}`"></p>
                                                <template x-if="item.note">
                                                    <p class="mt-1 rounded border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-[#92400E]" x-text="`Catatan: ${item.note}`"></p>
                                                </template>
                                            </div>
                                        </template>
                                        <template x-if="order.greeting_card">
                                            <div class="rounded-lg border border-amber-200 bg-amber-50/90 px-2.5 py-1.5 text-[11px] font-semibold text-[#92400E]" x-text="`Kartu Ucapan: “${order.greeting_card}”`"></div>
                                        </template>
                                    </div>
                                </td>

                                <td class="px-3.5 py-3 align-top text-xs text-[#5D4037]">
                                    <p class="font-bold text-[#3E2723]" x-text="order.delivery_date_label || formatDate(order.delivery_date)"></p>
                                    <p>
                                        <span x-text="order.delivery_session"></span> •
                                        <strong class="text-[#3E2723]" x-text="order.delivery_method"></strong>
                                    </p>
                                    <p class="mt-0.5 max-w-52 text-[11px] text-[#8D6E63]" x-text="order.address"></p>
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 align-top">
                                    <span class="inline-block rounded-full border px-2.5 py-0.5 text-[11px] font-extrabold whitespace-nowrap" :class="order.status_badge_classes" x-text="order.status_label"></span>
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 align-top text-right font-extrabold text-[#3E2723] tabular-nums">
                                    <div x-text="formatRupiah(order.total_amount)"></div>
                                </td>

                                <td class="px-3.5 py-3 align-top text-right">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        <template x-if="order.status === 'menunggu_bayar'">
                                            <button
                                                type="button"
                                                :disabled="busyOrderId === order.id"
                                                @click="changeOrderStatus(order, 'lunas')"
                                                class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-bold text-white shadow-2xs hover:bg-emerald-700 disabled:opacity-50"
                                            >Lunas / ACC</button>
                                        </template>

                                        <template x-if="order.status === 'lunas'">
                                            <button
                                                type="button"
                                                :disabled="busyOrderId === order.id"
                                                @click="changeOrderStatus(order, 'diproses')"
                                                class="rounded-lg bg-sky-600 px-2.5 py-1.5 text-xs font-bold text-white shadow-2xs hover:bg-sky-700 disabled:opacity-50"
                                            >Proses / Panggang</button>
                                        </template>

                                        <template x-if="order.status === 'diproses'">
                                            <button
                                                type="button"
                                                :disabled="busyOrderId === order.id"
                                                @click="changeOrderStatus(order, 'siap_kirim')"
                                                class="rounded-lg bg-indigo-600 px-2.5 py-1.5 text-xs font-bold text-white shadow-2xs hover:bg-indigo-700 disabled:opacity-50"
                                            >Siap Diambil</button>
                                        </template>

                                        <template x-if="order.status === 'diproses' || order.status === 'siap_kirim'">
                                            <button
                                                type="button"
                                                :disabled="busyOrderId === order.id"
                                                @click="changeOrderStatus(order, 'selesai')"
                                                class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-bold text-white shadow-2xs hover:bg-emerald-700 disabled:opacity-50"
                                            >Selesai</button>
                                        </template>

                                        <template x-if="order.status !== 'selesai' && order.status !== 'dibatalkan'">
                                            <button
                                                type="button"
                                                :disabled="busyOrderId === order.id"
                                                @click="changeOrderStatus(order, 'dibatalkan')"
                                                class="rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-bold text-white shadow-2xs hover:bg-red-700 disabled:opacity-50"
                                            >Batal</button>
                                        </template>

                                        <button
                                            type="button"
                                            @click="openPrintLabel(order)"
                                            class="rounded-lg border border-[#D7BFA6] bg-white px-2.5 py-1.5 text-xs font-bold text-[#3E2723] hover:bg-[#FEF3C7]"
                                        >Cetak Label</button>

                                        <template x-if="order.status === 'dibatalkan' || order.status === 'cancelled'">
                                            <button
                                                type="button"
                                                :disabled="busyOrderId === order.id"
                                                @click="deleteOrder(order)"
                                                class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-bold text-red-700 hover:bg-red-100 disabled:opacity-50"
                                            >Hapus</button>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </template>
    </section>
</div>
