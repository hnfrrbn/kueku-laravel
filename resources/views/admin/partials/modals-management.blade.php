<!-- 6. Modal Kelola Menu Kue -->
<div x-show="menuModalOpen" x-cloak class="fixed inset-0 z-40 flex items-end justify-center p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-[#261714]/65" @click="menuModalOpen = false" aria-hidden="true"></div>
    <div class="animate-modal-pop relative z-10 flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-t-3xl border border-[#E5D3C3] bg-[#FDF8F5] shadow-2xl sm:rounded-3xl" @click.stop>
        <div class="flex items-center justify-between border-b border-[#E5D3C3] bg-[#3E2723] px-5 py-3.5 text-[#FDF8F5]">
            <h2 class="font-display text-lg font-bold sm:text-xl">Kelola Menu Kue, Harga, Min. Pesan &amp; Kuota Harian</h2>
            <button type="button" @click="menuModalOpen = false" class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15 hover:bg-white/25">✕</button>
        </div>

        <div class="kueku-scroll flex-1 space-y-4 overflow-y-auto p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs font-bold text-[#5D4037]" x-text="`Total ${products.length} menu kue satuan aktif/nonaktif`"></p>

                <button type="button" @click="openCreateProductForm()" class="rounded-full bg-[#1E7A44] px-4 py-2 text-xs font-bold text-white hover:bg-[#166035]">
                    + Tambah Menu Kue
                </button>
            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                <template x-for="product in products" :key="product.id">
                    <div class="flex gap-3 rounded-2xl border border-[#E5D3C3] bg-white p-3.5 shadow-2xs">
                        <img :src="product.image" :alt="product.name" class="h-20 w-20 shrink-0 rounded-xl object-cover">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <span class="text-[10px] font-extrabold tracking-wider text-[#B45309] uppercase" x-text="product.category"></span>
                                    <h3 class="font-display truncate text-sm font-bold text-[#3E2723]" x-text="product.name"></h3>
                                </div>
                                <span
                                    class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold"
                                    :class="product.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-600'"
                                    x-text="product.is_active ? 'Aktif' : 'Nonaktif'"
                                ></span>
                            </div>

                            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                                <span class="font-extrabold text-[#3E2723]" x-text="`Mulai ${formatRupiah(product.base_price)}`"></span>
                                <template x-if="product.original_price && product.original_price > product.base_price">
                                    <span class="text-[11px] text-[#8D6E63] line-through" x-text="formatRupiah(product.original_price)"></span>
                                </template>
                                <span class="text-[11px] font-medium text-[#5D4037]" x-text="`• Sisa ${product.remaining_slot}/${product.daily_quota} slot • Min ${product.min_order}`"></span>
                            </div>

                            <div class="mt-2.5 flex flex-wrap gap-1.5">
                                <button type="button" @click="openEditProductForm(product)" class="rounded-lg bg-[#3E2723] px-2.5 py-1 text-[11px] font-bold text-white hover:bg-[#D97706]">Edit</button>
                                <button type="button" @click="toggleProductActive(product)" class="rounded-lg border border-[#E5D3C3] bg-[#FDF8F5] px-2.5 py-1 text-[11px] font-bold text-[#3E2723]" x-text="product.is_active ? 'Nonaktifkan' : 'Aktifkan'"></button>
                                <button type="button" @click="deleteProduct(product)" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-[11px] font-bold text-red-700">Hapus</button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>

<!-- 6b. Modal Tambah / Edit Produk (z-50 di atas menuModal) -->
<div x-show="productFormOpen" x-cloak class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-[#261714]/70" @click="productFormOpen = false" aria-hidden="true"></div>
    <div class="animate-modal-pop relative z-10 flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-t-3xl border border-[#E5D3C3] bg-[#FDF8F5] shadow-2xl sm:rounded-3xl" @click.stop>
        <div class="flex items-center justify-between border-b border-[#E5D3C3] bg-[#3E2723] px-5 py-3.5 text-[#FDF8F5]">
            <h3 class="font-display text-lg font-bold" x-text="editingProductId ? 'Edit Menu Kue' : 'Tambah Menu Kue Baru'"></h3>
            <button type="button" @click="productFormOpen = false" class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15 hover:bg-white/25">✕</button>
        </div>

        <form @submit.prevent="saveProduct()" class="kueku-scroll flex-1 space-y-4 overflow-y-auto p-5">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#3E2723]">Nama Kue *</label>
                    <input type="text" required x-model="productForm.name" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#3E2723]">Kategori *</label>
                    <select x-model="productForm.category" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]">
                        <option value="Brownies">Brownies</option>
                        <option value="Bolu Kukus">Bolu Kukus</option>
                        <option value="Bolu Pisang">Bolu Pisang</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs font-bold text-[#3E2723]">Deskripsi *</label>
                <textarea rows="2" required x-model="productForm.description" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]"></textarea>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#3E2723]">Info Porsi</label>
                    <input type="text" x-model="productForm.portion_info" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#3E2723]">Badge (Opsional)</label>
                    <input type="text" x-model="productForm.badge" placeholder="Best Seller / Fresh Today" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]">
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs font-bold text-[#3E2723]">Info Alergen &amp; Komposisi Singkat (Opsional)</label>
                <input type="text" x-model="productForm.allergen_info" placeholder="Contoh: Mengandung telur, susu/mentega, terigu; topping pilihan mengandung kacang almond" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]">
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#3E2723]">Min. Pesan</label>
                    <input type="number" min="1" x-model.number="productForm.min_order" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm font-bold text-[#3E2723]">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#3E2723]">Kuota Harian / Tanggal</label>
                    <input type="number" min="0" x-model.number="productForm.daily_quota" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm font-bold text-[#3E2723]">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#3E2723]">Sisa Slot (Dinamis)</label>
                    <input type="number" min="0" readonly disabled :value="editingProductId ? productForm.remaining_slot : productForm.daily_quota" title="Dihitung otomatis per tanggal pengambilan berdasarkan Kuota Harian" class="w-full cursor-not-allowed rounded-xl border border-[#E5D3C3] bg-[#F7EFE9] px-3 py-2 text-sm font-bold text-[#5D4037]">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#3E2723]">Harga Coret (Opsional)</label>
                    <input type="number" min="0" x-model.number="productForm.original_price" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <label class="flex items-center gap-2 text-xs font-bold text-[#3E2723]">
                    <input type="checkbox" x-model="productForm.is_active" class="h-4 w-4 rounded">
                    <span>Menu Aktif</span>
                </label>
            </div>

            <!-- Foto Kue -->
            <div class="rounded-2xl border border-[#E5D3C3] bg-white p-3.5">
                <label class="mb-1.5 block text-xs font-bold text-[#3E2723]">Foto Menu Kue</label>
                <div class="flex flex-wrap items-center gap-3">
                    <img :src="productForm.image" alt="Preview" class="h-14 w-14 rounded-xl object-cover">
                    <input type="text" x-model="productForm.image" class="min-w-44 flex-1 rounded-xl border border-[#E5D3C3] px-3 py-1.5 text-xs">
                    <label class="cursor-pointer rounded-full bg-[#3E2723] px-3.5 py-1.5 text-xs font-bold text-white hover:bg-[#D97706]">
                        <span x-text="productUploading ? 'Mengunggah...' : 'Unggah Foto'"></span>
                        <input type="file" accept="image/*" class="hidden" @change="uploadProductPhoto($event)">
                    </label>
                </div>
            </div>

            <!-- Varian Ukuran -->
            <div class="rounded-2xl border border-[#E5D3C3] bg-white p-3.5 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-[#3E2723] uppercase">Ukuran Loyang / Box &amp; Harga</span>
                    <button type="button" @click="addProductVariant()" class="rounded-full bg-[#FEF3C7] px-3 py-1 text-[11px] font-bold text-[#B45309]">+ Varian</button>
                </div>
                <template x-for="(v, idx) in productForm.variants" :key="idx">
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-12">
                        <input type="text" required x-model="v.label" placeholder="Nama Varian" class="sm:col-span-5 rounded-lg border border-[#E5D3C3] px-2.5 py-1.5 text-xs">
                        <input type="number" required min="1000" x-model.number="v.price" placeholder="Harga" class="sm:col-span-3 rounded-lg border border-[#E5D3C3] px-2.5 py-1.5 text-xs font-bold">
                        <input type="text" x-model="v.portion" placeholder="Porsi" class="sm:col-span-3 rounded-lg border border-[#E5D3C3] px-2.5 py-1.5 text-xs">
                        <button type="button" @click="removeProductVariant(idx)" class="sm:col-span-1 rounded-lg bg-red-50 px-2 py-1 text-xs font-bold text-red-700">✕</button>
                    </div>
                </template>
            </div>

            <!-- Topping -->
            <div class="rounded-2xl border border-[#E5D3C3] bg-white p-3.5 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-[#3E2723] uppercase">Topping &amp; Tambahan Harga</span>
                    <button type="button" @click="addProductTopping()" class="rounded-full bg-[#FEF3C7] px-3 py-1 text-[11px] font-bold text-[#B45309]">+ Topping</button>
                </div>
                <template x-for="(t, idx) in productForm.toppings" :key="idx">
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-12">
                        <input type="text" required x-model="t.name" placeholder="Nama Topping" class="sm:col-span-7 rounded-lg border border-[#E5D3C3] px-2.5 py-1.5 text-xs">
                        <input type="number" required min="0" x-model.number="t.extra_price" placeholder="Tambahan Harga" class="sm:col-span-4 rounded-lg border border-[#E5D3C3] px-2.5 py-1.5 text-xs font-bold">
                        <button type="button" @click="removeProductTopping(idx)" class="sm:col-span-1 rounded-lg bg-red-50 px-2 py-1 text-xs font-bold text-red-700">✕</button>
                    </div>
                </template>
            </div>

            <template x-if="productError">
                <p class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs font-semibold text-red-800" x-text="productError"></p>
            </template>

            <div class="flex justify-end gap-2">
                <button type="button" @click="productFormOpen = false" class="rounded-full border border-[#E5D3C3] bg-white px-4 py-2 text-xs font-bold text-[#5D4037]">Batal</button>
                <button type="submit" :disabled="productSaving" class="rounded-full bg-[#D97706] px-6 py-2 text-xs font-bold text-white hover:bg-[#B45309]" x-text="productSaving ? 'Menyimpan...' : 'Simpan Menu Kue'"></button>
            </div>
        </form>
    </div>
</div>

<!-- 7. Modal Pengaturan Toko -->
<div x-show="settingsModalOpen" x-cloak class="fixed inset-0 z-40 flex items-end justify-center p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-[#261714]/65" @click="settingsModalOpen = false" aria-hidden="true"></div>
    <div class="animate-modal-pop relative z-10 flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-t-3xl border border-[#E5D3C3] bg-[#FDF8F5] shadow-2xl sm:rounded-3xl" @click.stop>
        <div class="flex items-center justify-between border-b border-[#E5D3C3] bg-[#3E2723] px-5 py-3.5 text-[#FDF8F5]">
            <h2 class="font-display text-lg font-bold sm:text-xl">Pengaturan Toko (Status Order, WA, Bank &amp; PO)</h2>
            <button type="button" @click="settingsModalOpen = false" class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15 hover:bg-white/25">✕</button>
        </div>

        <div class="kueku-scroll flex-1 overflow-y-auto p-5">
            <!-- Pengaturan Toko -->
            <div class="space-y-4 rounded-2xl border border-[#E5D3C3] bg-white p-5">
                <h3 class="font-display text-base font-bold text-[#3E2723]">Status Buka/Tutup PO, Jam Operasional &amp; Pembayaran</h3>

                <form @submit.prevent="saveSettings()" class="space-y-3 text-xs">
                    <!-- Status Pemesanan (Buka Order / Close Order Manual) & Jam Operasional WIB -->
                    <div class="space-y-3 rounded-2xl border border-[#E5D3C3] bg-[#FDF8F5] p-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-extrabold text-[#3E2723]">Status Pemesanan (Buka Order / Close Order Manual)</p>
                                <p class="mt-0.5 text-[11px] text-[#5D4037]">
                                    Matikan saklar untuk menutup PO sementara kapan saja (saat libur atau kuota penuh).
                                </p>
                            </div>
                            <button
                                type="button"
                                role="switch"
                                :aria-checked="Boolean(settingsForm.is_store_open)"
                                @click="settingsForm.is_store_open = !settingsForm.is_store_open"
                                class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-extrabold transition-colors"
                                :class="settingsForm.is_store_open
                                    ? 'border-emerald-300 bg-emerald-100 text-emerald-900'
                                    : 'border-rose-300 bg-rose-100 text-rose-900'"
                            >
                                <span
                                    class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors"
                                    :class="settingsForm.is_store_open ? 'bg-emerald-600' : 'bg-rose-600'"
                                >
                                    <span
                                        class="inline-block h-3.5 w-3.5 transform rounded-full bg-white transition-transform"
                                        :class="settingsForm.is_store_open ? 'translate-x-4.5' : 'translate-x-1'"
                                    ></span>
                                </span>
                                <span x-text="settingsForm.is_store_open ? 'Buka Order' : 'Close Order Manual'"></span>
                            </button>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="setting-open-hour" class="mb-1 block font-bold text-[#3E2723]">Jam Buka Order (WIB)</label>
                                <input
                                    id="setting-open-hour"
                                    type="time"
                                    required
                                    x-model="settingsForm.open_hour"
                                    class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 font-bold text-[#3E2723]"
                                >
                            </div>
                            <div>
                                <label for="setting-close-hour" class="mb-1 block font-bold text-[#3E2723]">Jam Tutup Order / Close Order Harian (WIB)</label>
                                <input
                                    id="setting-close-hour"
                                    type="time"
                                    required
                                    x-model="settingsForm.close_hour"
                                    class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 font-bold text-[#3E2723]"
                                >
                            </div>
                        </div>

                        <p class="text-[11px] font-semibold" :class="orderStatus.is_open ? 'text-emerald-800' : 'text-rose-800'">
                            Status aktif di storefront saat ini (<span x-text="orderStatus.current_time_wib || 'WIB'"></span>):
                            <strong x-text="orderStatus.is_open ? 'BUKA ORDER' : (orderStatus.is_manual_closed ? 'CLOSE ORDER MANUAL' : 'TUTUP DI LUAR JAM OPERASIONAL')"></strong>
                        </p>

                        <!-- Tanggal Libur / Tutup Khusus -->
                        <div class="border-t border-[#E5D3C3] pt-3">
                            <p class="text-xs font-bold text-[#3E2723]">Tanggal Libur / Tutup Khusus (Opsional)</p>
                            <p class="mt-0.5 text-[11px] text-[#5D4037]">Tambahkan tanggal tertentu jika Dapur Ibu libur agar pelanggan tidak bisa memilih tanggal ambil tersebut.</p>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <input
                                    type="date"
                                    aria-label="Pilih tanggal libur"
                                    :min="summary.today_date || ''"
                                    x-model="newClosedDateInput"
                                    class="rounded-xl border border-[#E5D3C3] bg-white px-3 py-1.5 text-xs font-bold text-[#3E2723]"
                                >
                                <button
                                    type="button"
                                    @click="addClosedDate()"
                                    class="rounded-full bg-[#3E2723] px-3.5 py-1.5 text-xs font-bold text-white hover:bg-[#D97706]"
                                >+ Tambah Tanggal Libur</button>
                            </div>
                            <template x-if="(settingsForm.closed_dates || []).length > 0">
                                <div class="mt-2.5 flex flex-wrap gap-1.5">
                                    <template x-for="closedIso in (settingsForm.closed_dates || [])" :key="closedIso">
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-rose-200 bg-rose-50 px-3 py-1 text-[11px] font-bold text-rose-900">
                                            <span x-text="formatDate(closedIso)"></span>
                                            <button type="button" @click="removeClosedDate(closedIso)" aria-label="Hapus tanggal libur" class="rounded-full px-1 text-rose-700 hover:bg-rose-200">✕</button>
                                        </span>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block font-bold">Nomor WhatsApp Toko</label>
                            <input type="text" required x-model="settingsForm.whatsapp_number" class="w-full rounded-xl border border-[#E5D3C3] px-3 py-2">
                        </div>
                        <div>
                            <label class="mb-1 block font-bold">Jam Cut-Off PO (WIB)</label>
                            <input type="text" required x-model="settingsForm.po_cutoff_hour" placeholder="20:00" class="w-full rounded-xl border border-[#E5D3C3] px-3 py-2">
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block font-bold">Alamat / Lokasi Ambil (Self-Pickup)</label>
                        <textarea rows="2" required x-model="settingsForm.pickup_address" placeholder="Alamat lengkap titik ambil Dapur Ibu Kueku" class="w-full rounded-xl border border-[#E5D3C3] px-3 py-2"></textarea>
                    </div>

                    <div>
                        <label class="mb-1 block font-bold">Link Google Maps Lokasi Pickup (Opsional)</label>
                        <input type="url" x-model="settingsForm.pickup_maps_url" placeholder="https://maps.app.goo.gl/... (kosongkan agar otomatis cari dari alamat)" class="w-full rounded-xl border border-[#E5D3C3] px-3 py-2">
                    </div>

                    <!-- Kontak & Jam Buka Dapur (Footer) -->
                    <div class="space-y-3 rounded-2xl border border-[#E5D3C3] bg-[#FDF8F5] p-3.5">
                        <p class="text-xs font-extrabold text-[#3E2723]">Kontak Sosmed &amp; Jam Buka Dapur Fisik (Tampil di Footer)</p>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block font-bold">Instagram Toko</label>
                                <input type="text" x-model="settingsForm.instagram_handle" placeholder="@kueku.dapuribu" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2">
                            </div>
                            <div>
                                <label class="mb-1 block font-bold">Email Toko</label>
                                <input type="email" x-model="settingsForm.contact_email" placeholder="halo@kueku.id" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                            <div>
                                <label class="mb-1 block font-bold">Senin – Jumat</label>
                                <input type="text" x-model="settingsForm.kitchen_hours_weekday" placeholder="08.00 – 17.30 WIB" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2">
                            </div>
                            <div>
                                <label class="mb-1 block font-bold">Sabtu</label>
                                <input type="text" x-model="settingsForm.kitchen_hours_saturday" placeholder="08.00 – 17.00 WIB" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2">
                            </div>
                            <div>
                                <label class="mb-1 block font-bold">Minggu</label>
                                <input type="text" x-model="settingsForm.kitchen_hours_sunday" placeholder="08.00 – 14.00 WIB (Pickup & PO)" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2">
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label class="mb-1 block font-bold">Nama Bank</label>
                            <input type="text" required x-model="settingsForm.bank_name" class="w-full rounded-xl border border-[#E5D3C3] px-3 py-2">
                        </div>
                        <div>
                            <label class="mb-1 block font-bold">Nomor Rekening</label>
                            <input type="text" required x-model="settingsForm.bank_account" class="w-full rounded-xl border border-[#E5D3C3] px-3 py-2 font-mono">
                        </div>
                        <div>
                            <label class="mb-1 block font-bold">Atas Nama</label>
                            <input type="text" required x-model="settingsForm.bank_holder" class="w-full rounded-xl border border-[#E5D3C3] px-3 py-2">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block font-bold">Nama Merchant QRIS</label>
                            <input type="text" x-model="settingsForm.qris_merchant_name" class="w-full rounded-xl border border-[#E5D3C3] px-3 py-2">
                        </div>
                        <div>
                            <label class="mb-1 block font-bold">NMID QRIS</label>
                            <input type="text" x-model="settingsForm.qris_nmid" class="w-full rounded-xl border border-[#E5D3C3] px-3 py-2 font-mono">
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 rounded-xl border border-[#E5D3C3] bg-[#FDF8F5] p-3">
                        <img :src="settingsForm.qris_image" alt="QRIS" class="h-14 w-14 rounded-lg border bg-white object-contain">
                        <div class="flex-1">
                            <p class="font-bold text-[#3E2723]">Gambar QRIS Aktif</p>
                            <p class="text-[11px] text-[#8D6E63]" x-text="settingsForm.qris_image"></p>
                        </div>
                        <label class="cursor-pointer rounded-full bg-[#3E2723] px-3.5 py-1.5 font-bold text-white hover:bg-[#D97706]">
                            <span x-text="qrisUploading ? 'Mengunggah...' : 'Ganti QRIS'"></span>
                            <input type="file" accept="image/*" class="hidden" @change="uploadQrisImage($event)">
                        </label>
                    </div>

                    <template x-if="settingsMsg">
                        <p class="rounded-xl border border-emerald-200 bg-emerald-50 p-2.5 font-bold text-emerald-800" x-text="settingsMsg"></p>
                    </template>
                    <template x-if="settingsError">
                        <p class="rounded-xl border border-red-200 bg-red-50 p-2.5 font-bold text-red-800" x-text="settingsError"></p>
                    </template>

                    <button type="submit" :disabled="settingsSaving" class="w-full rounded-full bg-[#D97706] py-2.5 font-bold text-white hover:bg-[#B45309]">
                        Simpan Pengaturan Toko
                    </button>
                </form>

                <hr class="border-[#E5D3C3]">

                <form @submit.prevent="changePassword()" class="space-y-2.5 text-xs">
                    <h4 class="font-bold text-[#3E2723]">Ubah Kata Sandi Admin</h4>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <input type="password" required x-model="passwordForm.current_password" placeholder="Kata sandi saat ini" class="rounded-xl border border-[#E5D3C3] px-3 py-2">
                        <input type="password" required x-model="passwordForm.new_password" placeholder="Kata sandi baru (min. 6)" class="rounded-xl border border-[#E5D3C3] px-3 py-2">
                    </div>
                    <template x-if="passwordMsg"><p class="font-bold text-emerald-700" x-text="passwordMsg"></p></template>
                    <template x-if="passwordError"><p class="font-bold text-red-700" x-text="passwordError"></p></template>
                    <button type="submit" class="rounded-full border border-[#3E2723] px-4 py-1.5 font-bold text-[#3E2723] hover:bg-[#3E2723] hover:text-white">Perbarui Sandi</button>
                </form>

                <hr class="border-[#E5D3C3]">

                <!-- Checklist Siap Rilis (Go-Live) -->
                <div class="space-y-3 rounded-2xl border border-[#E5D3C3] bg-[#FDF8F5] p-4 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h4 class="font-display text-sm font-bold text-[#3E2723]">Checklist Siap Rilis (Go-Live)</h4>
                        <span
                            class="rounded-full px-2.5 py-0.5 text-[10px] font-extrabold uppercase"
                            :class="releaseChecklist.is_production_ready ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900'"
                            x-text="releaseChecklist.is_production_ready ? 'Siap Produksi' : 'Mode Lokal / Persiapan'"
                        ></span>
                    </div>

                    <ul class="space-y-2">
                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#E5D3C3] bg-white px-3 py-2">
                            <span>1. Kata Sandi Admin</span>
                            <span
                                class="font-bold"
                                :class="releaseChecklist.has_default_password ? 'text-amber-700' : 'text-emerald-700'"
                                x-text="releaseChecklist.has_default_password ? 'Masih bawaan (sebaiknya ganti di atas)' : 'Sudah diganti (Aman)'"
                            ></span>
                        </li>

                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#E5D3C3] bg-white px-3 py-2">
                            <div>
                                <span>2. Data Contoh Seeder (<span x-text="releaseChecklist.sample_orders_count ?? 0"></span> tersisa)</span>
                                <p class="text-[11px] text-[#8D6E63]">Menghapus KUE-2026-001 s.d. 003 agar omzet awal bersih.</p>
                            </div>
                            <template x-if="(releaseChecklist.sample_orders_count ?? 0) > 0">
                                <button
                                    type="button"
                                    :disabled="clearingSampleOrders"
                                    @click="clearSampleOrders()"
                                    class="rounded-full border border-rose-300 bg-rose-50 px-3 py-1 text-[11px] font-bold text-rose-800 hover:bg-rose-100 disabled:opacity-60"
                                    x-text="clearingSampleOrders ? 'Menghapus...' : 'Hapus Pesanan Contoh'"
                                ></button>
                            </template>
                            <template x-if="(releaseChecklist.sample_orders_count ?? 0) === 0">
                                <span class="font-bold text-emerald-700">Sudah Bersih</span>
                            </template>
                        </li>

                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#E5D3C3] bg-white px-3 py-2">
                            <span>3. Environment Server (`.env`)</span>
                            <span
                                class="font-mono text-[11px] font-bold"
                                :class="(releaseChecklist.app_env === 'production' && !releaseChecklist.app_debug && !releaseChecklist.is_local_url) ? 'text-emerald-700' : 'text-amber-800'"
                                x-text="`${releaseChecklist.app_env || 'local'} • debug=${releaseChecklist.app_debug ? 'true' : 'false'}`"
                            ></span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 8. Modal Kelola Testimoni -->
<div x-show="testimonialModalOpen" x-cloak class="fixed inset-0 z-40 flex items-end justify-center p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-[#261714]/65" @click="testimonialModalOpen = false" aria-hidden="true"></div>
    <div class="animate-modal-pop relative z-10 flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-t-3xl border border-[#E5D3C3] bg-[#FDF8F5] shadow-2xl sm:rounded-3xl" @click.stop>
        <div class="flex items-center justify-between border-b border-[#E5D3C3] bg-[#3E2723] px-5 py-3.5 text-[#FDF8F5]">
            <h2 class="font-display text-lg font-bold sm:text-xl">Kelola Testimoni Pelanggan</h2>
            <button type="button" @click="testimonialModalOpen = false" class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15 hover:bg-white/25">✕</button>
        </div>

        <div class="kueku-scroll flex-1 space-y-4 overflow-y-auto p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs font-bold text-[#5D4037]" x-text="`Total ${testimonials.length} testimoni tampil di halaman utama`"></p>
                <button type="button" @click="openCreateTestimonialForm()" class="rounded-full bg-[#1E7A44] px-4 py-2 text-xs font-bold text-white hover:bg-[#166035]">
                    + Tambah Testimoni
                </button>
            </div>

            <template x-if="testimonials.length === 0">
                <div class="rounded-2xl border border-[#E5D3C3] bg-white p-6 text-center text-xs font-semibold text-[#8D6E63]">
                    Belum ada testimoni pelanggan. Klik + Tambah Testimoni untuk menambahkan.
                </div>
            </template>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                <template x-for="item in testimonials" :key="item.id">
                    <div class="flex flex-col justify-between rounded-2xl border border-[#E5D3C3] bg-white p-4 shadow-2xs">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold text-[#D97706]" x-text="'★'.repeat(item.rating || 5)"></span>
                                <span class="text-[11px] font-semibold text-[#8D6E63]" x-text="item.city"></span>
                            </div>
                            <p class="mt-2 text-xs leading-relaxed text-[#3E2723] italic" x-text="`“${item.quote}”`"></p>
                        </div>
                        <div class="mt-3 flex items-end justify-between gap-2 border-t border-[#E5D3C3] pt-2.5">
                            <div>
                                <p class="text-xs font-bold text-[#3E2723]" x-text="item.customer_name"></p>
                                <p class="text-[11px] font-semibold text-[#B45309]" x-text="`Menu: ${item.ordered_item}`"></p>
                            </div>
                            <div class="flex shrink-0 gap-1.5">
                                <button type="button" @click="openEditTestimonialForm(item)" class="rounded-lg bg-[#3E2723] px-2.5 py-1 text-[11px] font-bold text-white hover:bg-[#D97706]">Edit</button>
                                <button type="button" @click="deleteTestimonial(item)" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-[11px] font-bold text-red-700">Hapus</button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>

<!-- 8b. Modal Form Tambah / Edit Testimoni (z-50) -->
<div x-show="testimonialFormOpen" x-cloak class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-[#261714]/70" @click="testimonialFormOpen = false" aria-hidden="true"></div>
    <div class="animate-modal-pop relative z-10 flex max-h-[92vh] w-full max-w-lg flex-col overflow-hidden rounded-t-3xl border border-[#E5D3C3] bg-[#FDF8F5] shadow-2xl sm:rounded-3xl" @click.stop>
        <div class="flex items-center justify-between border-b border-[#E5D3C3] bg-[#3E2723] px-5 py-3.5 text-[#FDF8F5]">
            <h3 class="font-display text-lg font-bold" x-text="editingTestimonialId ? 'Edit Testimoni' : 'Tambah Testimoni Baru'"></h3>
            <button type="button" @click="testimonialFormOpen = false" class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15 hover:bg-white/25">✕</button>
        </div>

        <form @submit.prevent="saveTestimonial()" class="kueku-scroll flex-1 space-y-3 overflow-y-auto p-5 text-xs">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block font-bold text-[#3E2723]">Nama Pelanggan *</label>
                    <input type="text" required x-model="testimonialForm.customer_name" placeholder="Contoh: Ibu Rina" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]">
                </div>
                <div>
                    <label class="mb-1 block font-bold text-[#3E2723]">Kota / Wilayah *</label>
                    <input type="text" required x-model="testimonialForm.city" placeholder="Contoh: Kemang, Jakarta Selatan" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label class="mb-1 block font-bold text-[#3E2723]">Menu yang Dipesan *</label>
                    <input type="text" required x-model="testimonialForm.ordered_item" placeholder="Contoh: Fudgy Brownies Sekat" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]">
                </div>
                <div>
                    <label class="mb-1 block font-bold text-[#3E2723]">Rating (1–5) *</label>
                    <select x-model.number="testimonialForm.rating" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm font-bold text-[#3E2723]">
                        <option value="5">5 Bintang</option>
                        <option value="4">4 Bintang</option>
                        <option value="3">3 Bintang</option>
                        <option value="2">2 Bintang</option>
                        <option value="1">1 Bintang</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="mb-1 block font-bold text-[#3E2723]">Isi Ulasan / Testimoni *</label>
                <textarea rows="3" required x-model="testimonialForm.quote" placeholder="Tulis ulasan pelanggan..." class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]"></textarea>
            </div>

            <template x-if="testimonialError">
                <p class="rounded-xl border border-red-200 bg-red-50 p-2.5 font-bold text-red-800" x-text="testimonialError"></p>
            </template>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="testimonialFormOpen = false" class="rounded-full border border-[#E5D3C3] bg-white px-4 py-2 font-bold text-[#5D4037]">Batal</button>
                <button type="submit" :disabled="testimonialSaving" class="rounded-full bg-[#D97706] px-6 py-2 font-bold text-white hover:bg-[#B45309]" x-text="testimonialSaving ? 'Menyimpan...' : 'Simpan Testimoni'"></button>
            </div>
        </form>
    </div>
</div>
