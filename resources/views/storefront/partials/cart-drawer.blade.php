<div
    x-show="cartOpen"
    x-cloak
    class="fixed inset-0 z-50 flex justify-end"
    role="dialog"
    aria-modal="true"
    aria-labelledby="checkout-drawer-title"
>
    <div class="fixed inset-0 bg-[#261714]/55 backdrop-blur-[2px]" @click="cartOpen = false" aria-hidden="true"></div>

    <div class="relative z-10 flex h-[100dvh] max-h-[100dvh] w-full max-w-lg flex-col border-l border-[#E5D3C3] bg-[#FDF8F5] shadow-2xl" @click.stop>
        <div class="flex shrink-0 items-center justify-between border-b border-[#E5D3C3] bg-[#F7EFE9] px-4 py-3.5 sm:px-5 sm:py-4">
            <div class="flex items-center gap-2.5">
                <svg class="h-5 w-5 text-[#D97706]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z" /><path d="M3 6h18" /><path d="M16 10a4 4 0 0 1-8 0" />
                </svg>
                <h2 id="checkout-drawer-title" class="font-display text-lg font-bold text-[#3E2723] sm:text-xl">Keranjang &amp; Checkout</h2>
                <span class="rounded-full bg-[#D97706] px-2 py-0.5 text-xs font-bold text-white tabular-nums" x-text="totalCartItems"></span>
            </div>

            <button type="button" @click="cartOpen = false" aria-label="Tutup keranjang" class="flex h-9 w-9 items-center justify-center rounded-full text-[#5D4037] hover:bg-[#EFE3D8]">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18" /><path d="m6 6 12 12" /></svg>
            </button>
        </div>

        <div class="kueku-scroll min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 py-4 sm:px-5 sm:py-5">
            <template x-if="cart.length === 0">
                <div class="flex h-full flex-col items-center justify-center py-12 text-center">
                    <div class="flex h-16 w-16 items-center justify-center rounded-full bg-[#F7EFE9] text-[#D97706]">
                        <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z" /><path d="M3 6h18" /><path d="M16 10a4 4 0 0 1-8 0" />
                        </svg>
                    </div>
                    <h3 class="font-display mt-4 text-xl font-bold text-[#3E2723]">Keranjang Anda masih kosong</h3>
                    <p class="mt-2 max-w-xs text-sm text-[#5D4037]">
                        Pilih Fudgy Brownies, Bolu Kukus, atau Bolu Pisang segar di katalog untuk Pre-Order.
                    </p>
                    <a href="#katalog" @click="cartOpen = false" class="mt-6 rounded-full bg-[#D97706] px-6 py-2.5 text-sm font-bold text-white hover:bg-[#B45309]">
                        Lihat Katalog Kue
                    </a>
                </div>
            </template>

            <template x-if="cart.length > 0">
                <div class="space-y-5">
                    <!-- Cart Items -->
                    <div>
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="text-xs font-bold tracking-wider text-[#8D6E63] uppercase" x-text="`Menu Pilihan (${cart.length} varian)`"></h3>
                            <button type="button" @click="clearCart()" class="text-xs font-semibold text-[#B45309] hover:underline">Kosongkan</button>
                        </div>

                        <ul class="space-y-3">
                            <template x-for="item in cart" :key="item.cart_item_id">
                                <li class="flex gap-3 rounded-2xl border border-[#E5D3C3] bg-white p-3 shadow-xs">
                                    <img :src="item.product_image" :alt="item.product_name" x-on:error="handleImageError($event)" class="h-18 w-18 shrink-0 rounded-xl object-cover">
                                    <div class="flex min-w-0 flex-1 flex-col justify-between">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-bold text-[#3E2723]" x-text="item.product_name"></p>
                                                <p class="text-xs font-medium text-[#5D4037]" x-text="`${item.variant_name} • Topping ${item.topping_name}`"></p>
                                                <template x-if="item.note">
                                                    <p class="mt-0.5 text-[11px] text-[#8D6E63] italic" x-text="`Catatan: ${item.note}`"></p>
                                                </template>
                                            </div>
                                            <button type="button" @click="removeCartItem(item.cart_item_id)" aria-label="Hapus item" class="rounded-lg p-1 text-[#8D6E63] hover:bg-[#F7EFE9] hover:text-red-700">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18" /><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" /><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" /></svg>
                                            </button>
                                        </div>

                                        <div class="mt-2 flex items-center justify-between gap-2">
                                            <div>
                                                <div class="inline-flex items-center rounded-full border border-[#E5D3C3] bg-[#FDF8F5]">
                                                    <button
                                                        type="button"
                                                        :disabled="!canDecreaseCartItem(item)"
                                                        @click="updateCartQuantity(item.cart_item_id, -1)"
                                                        aria-label="Kurangi jumlah"
                                                        class="flex h-7 w-7 items-center justify-center rounded-l-full text-[#3E2723] hover:bg-[#EFE3D8] disabled:cursor-not-allowed disabled:opacity-35"
                                                    >−</button>
                                                    <span class="min-w-7 text-center text-xs font-extrabold text-[#3E2723] tabular-nums" x-text="item.quantity"></span>
                                                    <button
                                                        type="button"
                                                        :disabled="!canIncreaseCartItem(item)"
                                                        @click="updateCartQuantity(item.cart_item_id, 1)"
                                                        aria-label="Tambah jumlah"
                                                        class="flex h-7 w-7 items-center justify-center rounded-r-full text-[#3E2723] hover:bg-[#EFE3D8] disabled:cursor-not-allowed disabled:opacity-35"
                                                    >+</button>
                                                </div>
                                                <p
                                                    class="mt-1 text-[10px] font-semibold"
                                                    :class="(cartItemMaxSlot(item) <= 0 || getProductQtyInCart(item.product_id) > cartItemMaxSlot(item)) ? 'text-rose-700' : 'text-[#8D6E63]'"
                                                    x-text="cartItemSlotStatusText(item)"
                                                ></p>
                                            </div>

                                            <p class="text-sm font-extrabold text-[#3E2723] tabular-nums" x-text="formatRupiah(item.unit_price * item.quantity)"></p>
                                        </div>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <!-- Delivery & Customer Form -->
                    <div class="space-y-4">
                        <h3 class="text-xs font-bold tracking-wider text-[#8D6E63] uppercase">Jadwal Ambil &amp; Data Pemesan</h3>

                        <template x-if="lastCustomer">
                            <div class="flex flex-col justify-between gap-2.5 rounded-2xl border border-[#D97706]/40 bg-[#FEF3C7]/45 p-3.5 sm:flex-row sm:items-center">
                                <div class="min-w-0 text-xs">
                                    <p class="font-bold text-[#3E2723]">Repeat Order lebih cepat!</p>
                                    <p class="mt-0.5 truncate text-[11px] text-[#5D4037]" x-text="`Data terakhir: ${lastCustomer.customer_name} (${lastCustomer.customer_phone})`"></p>
                                </div>
                                <button
                                    type="button"
                                    @click="applyLastCustomer()"
                                    class="inline-flex shrink-0 items-center justify-center rounded-full bg-[#3E2723] px-3.5 py-1.5 text-xs font-bold text-white transition-colors hover:bg-[#D97706]"
                                    x-text="autoFilledNotice ? 'Data Terisi!' : 'Isi Otomatis dari Pesanan Terakhir'"
                                ></button>
                            </div>
                        </template>

                        <!-- Pre-Order & Cut-Off PO Info Banner -->
                        <div class="rounded-2xl border p-3.5 text-xs leading-relaxed" :class="liveCutoff.isAfterCutoff ? 'border-amber-300 bg-amber-50 text-amber-950' : 'border-[#E5D3C3] bg-[#F7EFE9] text-[#5D4037]'">
                            <p class="text-[#3E2723]">
                                <strong>Sistem Pre-Order (PO):</strong> Kue dibuat segar sesuai pesanan (bukan ready stock). Pesan sebelum pukul <strong x-text="`${liveCutoff.cutoffDisplay} WIB`"></strong> untuk pengambilan paling cepat besok.
                            </p>
                            <template x-if="liveCutoff.isAfterCutoff">
                                <p class="mt-1.5 font-bold text-amber-900">
                                    Saat ini sudah lewat pukul <span x-text="`${liveCutoff.cutoffDisplay} WIB`"></span>, slot oven besok sudah ditutup. Pengambilan paling cepat tersedia mulai <strong x-text="`${formatDate(liveCutoff.minDeliveryDate)} (H+2)`"></strong>.
                                </p>
                            </template>
                        </div>

                        <!-- Fixed Self-Pickup Delivery Method -->
                        <div class="rounded-2xl border border-[#D97706]/50 bg-[#FEF3C7]/45 p-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-[11px] font-extrabold tracking-wider text-[#B45309] uppercase">Metode Pengambilan</p>
                                    <p class="mt-0.5 text-sm font-bold text-[#3E2723]">Ambil di Rumah (Self-Pickup Kemang — Gratis)</p>
                                    <p class="mt-0.5 text-[11px] text-[#5D4037]">
                                        <span x-text="settings.pickup_address || 'Jl. Kemang Timur No. 48, Jakarta Selatan'"></span> • Siap sesuai sesi PO pilihan Anda
                                    </p>
                                    <a
                                        :href="pickupMapsUrl"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="mt-1 inline-flex items-center gap-1 text-[11px] font-bold text-[#B45309] underline hover:text-[#3E2723]"
                                    >Buka di Google Maps</a>
                                </div>
                                <span class="shrink-0 rounded-full bg-emerald-100 px-3 py-1 text-xs font-extrabold text-emerald-800">Gratis</span>
                            </div>
                        </div>

                        <!-- Date & Session -->
                        <template x-if="upcomingClosedDates.length > 0">
                            <p class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-semibold text-rose-800">
                                Libur Dapur Ibu (tutup khusus): <strong x-text="upcomingClosedDatesLabel"></strong>.
                            </p>
                        </template>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="checkout-date" class="mb-1 block text-xs font-bold text-[#3E2723]">Tanggal Pengambilan (PO) *</label>
                                <input
                                    id="checkout-date"
                                    type="date"
                                    :min="liveCutoff.minDeliveryDate"
                                    x-model="deliveryDate"
                                    @change="onDeliveryDateChange()"
                                    class="min-h-[44px] w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-base text-[#3E2723] focus:border-[#D97706] focus:outline-none sm:text-sm"
                                >
                            </div>
                            <div>
                                <label for="checkout-session" class="mb-1 block text-xs font-bold text-[#3E2723]">Sesi Jam Ambil *</label>
                                <select
                                    id="checkout-session"
                                    x-model="deliverySession"
                                    class="min-h-[44px] w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-base text-[#3E2723] focus:border-[#D97706] focus:outline-none sm:text-sm"
                                >
                                    <option value="Pagi 08.00-11.00">Pagi 08.00-11.00</option>
                                    <option value="Sore 14.00-17.00">Sore 14.00-17.00</option>
                                </select>
                            </div>
                        </div>

                        <!-- Customer Details -->
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="checkout-name" class="mb-1 block text-xs font-bold text-[#3E2723]">Nama Lengkap *</label>
                                <input id="checkout-name" type="text" x-model="customerName" placeholder="Contoh: Ibu Rina" class="min-h-[44px] w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-base text-[#3E2723] focus:border-[#D97706] focus:outline-none sm:text-sm">
                            </div>
                            <div>
                                <label for="checkout-phone" class="mb-1 block text-xs font-bold text-[#3E2723]">Nomor WhatsApp *</label>
                                <input
                                    id="checkout-phone"
                                    type="tel"
                                    x-model="customerPhone"
                                    placeholder="0812xxxxxxxx"
                                    class="min-h-[44px] w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-base text-[#3E2723] focus:border-[#D97706] focus:outline-none sm:text-sm"
                                >
                            </div>
                        </div>

                        <div>
                            <label for="checkout-address" class="mb-1 block text-xs font-bold text-[#3E2723]">Catatan Pengambilan / Perkiraan Jam Ambil (Opsional)</label>
                            <textarea id="checkout-address" rows="2" x-model="address" placeholder="Contoh: Diambil sendiri sekitar jam 09.30 WIB, tolong bungkus terpisah" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-base text-[#3E2723] focus:border-[#D97706] focus:outline-none sm:text-sm"></textarea>
                        </div>

                        <div>
                            <label for="checkout-greeting" class="mb-1 block text-xs font-bold text-[#3E2723]">Kartu Ucapan Gratis (Opsional)</label>
                            <input id="checkout-greeting" type="text" x-model="greetingCard" placeholder="Contoh: Selamat ulang tahun Mama tersayang!" class="min-h-[44px] w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-base text-[#3E2723] focus:border-[#D97706] focus:outline-none sm:text-sm">
                        </div>

                        <!-- Payment Method Preference -->
                        <div>
                            <span class="mb-1.5 block text-xs font-bold text-[#3E2723]">Pilih Metode Pembayaran *</span>
                            <div class="grid grid-cols-2 gap-2.5">
                                <button
                                    type="button"
                                    @click="checkoutPaymentMethod = 'QRIS'"
                                    class="rounded-xl border px-3 py-2 text-xs font-bold transition-all"
                                    :class="checkoutPaymentMethod === 'QRIS' ? 'border-[#D97706] bg-[#FEF3C7]/70 text-[#3E2723] ring-2 ring-[#D97706]/25' : 'border-[#E5D3C3] bg-white text-[#5D4037]'"
                                >QRIS Instan</button>
                                <button
                                    type="button"
                                    @click="checkoutPaymentMethod = 'SeaBank'"
                                    class="rounded-xl border px-3 py-2 text-xs font-bold transition-all"
                                    :class="checkoutPaymentMethod === 'SeaBank' ? 'border-[#D97706] bg-[#FEF3C7]/70 text-[#3E2723] ring-2 ring-[#D97706]/25' : 'border-[#E5D3C3] bg-white text-[#5D4037]'"
                                    x-text="`Transfer ${settings.bank_name || 'SeaBank'}`"
                                ></button>
                            </div>
                        </div>

                        <template x-if="checkoutError">
                            <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs font-semibold text-red-800" x-text="checkoutError"></div>
                        </template>
                    </div>
                </div>
            </template>
        </div>

        <template x-if="cart.length > 0">
            <div class="shrink-0 border-t border-[#E5D3C3] bg-[#F7EFE9] px-4 py-3.5 sm:px-5 sm:py-4">
                <div class="space-y-1.5 text-xs text-[#5D4037]">
                    <div class="flex justify-between">
                        <span>Subtotal Kue</span>
                        <span class="font-bold text-[#3E2723] tabular-nums" x-text="formatRupiah(cartSubtotal)"></span>
                    </div>
                    <div class="flex justify-between">
                        <span>Metode</span>
                        <span class="font-bold text-[#3E2723]">Ambil di Rumah (Self-Pickup)</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Ongkir</span>
                        <span class="font-bold text-emerald-700">Gratis</span>
                    </div>
                    <div class="flex justify-between border-t border-[#E5D3C3] pt-2 text-base font-extrabold text-[#3E2723]">
                        <span>Total Bayar</span>
                        <span class="tabular-nums" x-text="formatRupiah(finalTotal)"></span>
                    </div>
                </div>

                <div
                    x-show="!liveOrderStatus.isOpen"
                    @if ($orderStatus['is_open']) x-cloak @endif
                    class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-800"
                    x-text="liveOrderStatus.bannerMessage"
                >{{ $orderStatus['banner_message'] ?? '' }}</div>

                <template x-if="liveOrderStatus.isOpen && cartDateSlotIssues.length > 0">
                    <div class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-800" x-text="cartDateSlotIssues[0]"></div>
                </template>

                <button
                    type="button"
                    :disabled="submittingOrder || loadingDateSlots || !liveOrderStatus.isOpen || cartDateSlotIssues.length > 0"
                    @if (! $orderStatus['is_open']) disabled @endif
                    @click="submitOrder()"
                    class="mt-3 flex min-h-12 w-full items-center justify-center rounded-full bg-[#D97706] px-5 py-3 text-sm font-bold text-white shadow-md transition-all hover:bg-[#B45309] disabled:cursor-not-allowed disabled:bg-[#E5D3C3] disabled:text-[#8D6E63] disabled:shadow-none"
                    x-text="submittingOrder ? 'Memproses Pesanan...' : (!liveOrderStatus.isOpen ? 'Pemesanan Sedang Tutup' : (loadingDateSlots ? 'Memeriksa Slot Tanggal...' : (cartDateSlotIssues.length > 0 ? 'Slot Tanggal Ini Penuh / Kurang' : 'Buat Pesanan & Lanjut Bayar')))"
                >{{ $orderStatus['is_open'] ? 'Buat Pesanan & Lanjut Bayar' : 'Pemesanan Sedang Tutup' }}</button>
            </div>
        </template>
    </div>
</div>
