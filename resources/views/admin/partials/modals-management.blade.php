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
                <div class="inline-flex flex-wrap rounded-full border border-[#E5D3C3] bg-white p-1">
                    <button
                        type="button"
                        @click="menuTab = 'all'"
                        class="rounded-full px-3.5 py-1.5 text-xs font-bold transition-colors"
                        :class="menuTab === 'all' ? 'bg-[#3E2723] text-white' : 'text-[#5D4037] hover:bg-[#F7EFE9]'"
                        x-text="`Semua Menu (${products.length})`"
                    ></button>
                    <button
                        type="button"
                        @click="menuTab = 'single'"
                        class="rounded-full px-3.5 py-1.5 text-xs font-bold transition-colors"
                        :class="menuTab === 'single' ? 'bg-[#3E2723] text-white' : 'text-[#5D4037] hover:bg-[#F7EFE9]'"
                        x-text="`Kue Satuan (${singleProductsCount})`"
                    ></button>
                    <button
                        type="button"
                        @click="menuTab = 'bundle'"
                        class="rounded-full px-3.5 py-1.5 text-xs font-bold transition-colors"
                        :class="menuTab === 'bundle' ? 'bg-[#D97706] text-white' : 'text-[#B45309] hover:bg-[#FEF3C7]'"
                        x-text="`Paket Hemat (${bundleProductsCount})`"
                    ></button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button x-show="menuTab === 'bundle'" x-cloak type="button" @click="openCreateProductForm(true)" class="rounded-full bg-[#D97706] px-4 py-2 text-xs font-bold text-white hover:bg-[#B45309]">
                        + Tambah Paket Hemat
                    </button>
                    <button type="button" @click="openCreateProductForm(false)" class="rounded-full bg-[#1E7A44] px-4 py-2 text-xs font-bold text-white hover:bg-[#166035]">
                        + Tambah Menu Kue
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                <template x-for="product in filteredMenuProducts" :key="product.id">
                    <div class="flex gap-3 rounded-2xl border bg-white p-3.5 shadow-2xs" :class="product.is_bundle ? 'border-[#D97706]/50 bg-[#FFFBF5]' : 'border-[#E5D3C3]'">
                        <img :src="product.image" :alt="product.name" class="h-20 w-20 shrink-0 rounded-xl object-cover">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-[10px] font-extrabold tracking-wider text-[#B45309] uppercase" x-text="product.category"></span>
                                        <template x-if="product.is_bundle">
                                            <span class="rounded bg-[#FEF3C7] px-1.5 py-0.5 text-[10px] font-extrabold text-[#B45309]">Paket Bundling</span>
                                        </template>
                                    </div>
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
                                <button type="button" @click="openEditProductForm(product)" class="rounded-lg bg-[#3E2723] px-2.5 py-1 text-[11px] font-bold text-white hover:bg-[#D97706]" x-text="product.is_bundle ? 'Ubah Harga & Paket' : 'Edit'"></button>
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
                        <option value="Paket Hantaran">Paket Hantaran</option>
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

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#3E2723]">Min. Pesan</label>
                    <input type="number" min="1" x-model.number="productForm.min_order" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm font-bold text-[#3E2723]">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#3E2723]">Kuota Harian</label>
                    <input type="number" min="1" x-model.number="productForm.daily_quota" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm font-bold text-[#3E2723]">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#3E2723]">Sisa Slot</label>
                    <input type="number" min="0" x-model.number="productForm.remaining_slot" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm font-bold text-[#3E2723]">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-[#3E2723]">Harga Coret (Opsional)</label>
                    <input type="number" min="0" x-model.number="productForm.original_price" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 text-sm text-[#3E2723]">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <label class="flex items-center gap-2 text-xs font-bold text-[#3E2723]">
                    <input type="checkbox" x-model="productForm.is_bundle" class="h-4 w-4 rounded">
                    <span>Tampilkan di Seksi Paket Hemat</span>
                </label>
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

<!-- 7. Modal Pengaturan Toko & Promo -->
<div x-show="settingsModalOpen" x-cloak class="fixed inset-0 z-40 flex items-end justify-center p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-[#261714]/65" @click="settingsModalOpen = false" aria-hidden="true"></div>
    <div class="animate-modal-pop relative z-10 flex max-h-[92vh] w-full max-w-6xl flex-col overflow-hidden rounded-t-3xl border border-[#E5D3C3] bg-[#FDF8F5] shadow-2xl sm:rounded-3xl" @click.stop>
        <div class="flex items-center justify-between border-b border-[#E5D3C3] bg-[#3E2723] px-5 py-3.5 text-[#FDF8F5]">
            <h2 class="font-display text-lg font-bold sm:text-xl">Pengaturan Toko (WA, SeaBank, QRIS) &amp; Kode Promo</h2>
            <button type="button" @click="settingsModalOpen = false" class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15 hover:bg-white/25">✕</button>
        </div>

        <div class="kueku-scroll grid flex-1 grid-cols-1 gap-6 overflow-y-auto p-5 lg:grid-cols-12">
            <!-- Pengaturan Toko -->
            <div class="space-y-4 rounded-2xl border border-[#E5D3C3] bg-white p-4 lg:col-span-6">
                <h3 class="font-display text-base font-bold text-[#3E2723]">Pengaturan Pembayaran, WA &amp; PO</h3>

                <form @submit.prevent="saveSettings()" class="space-y-3 text-xs">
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
                            <label class="mb-1 block font-bold">Min. Gratis Ongkir (Rp)</label>
                            <input type="number" min="0" required x-model.number="settingsForm.free_shipping_min" class="w-full rounded-xl border border-[#E5D3C3] px-3 py-2">
                        </div>
                        <div>
                            <label class="mb-1 block font-bold">Ongkir Kurir Instan (Rp)</label>
                            <input type="number" min="0" required x-model.number="settingsForm.courier_fee" class="w-full rounded-xl border border-[#E5D3C3] px-3 py-2">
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
            </div>

            <!-- Kelola Kode Promo -->
            <div class="space-y-4 rounded-2xl border border-[#E5D3C3] bg-white p-4 lg:col-span-6">
                <h3 class="font-display text-base font-bold text-[#3E2723]">Kelola Kode Promo</h3>

                <form @submit.prevent="createPromo()" class="space-y-2.5 rounded-2xl border border-[#E5D3C3] bg-[#FDF8F5] p-3.5 text-xs">
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <input type="text" required x-model="promoForm.code" placeholder="Kode Promo (mis: LEBARAN20)" class="rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 font-bold uppercase">
                        <select x-model="promoForm.type" class="rounded-xl border border-[#E5D3C3] bg-white px-3 py-2 font-bold">
                            <option value="percent">Persentase (%)</option>
                            <option value="fixed">Nominal Potongan (Rp)</option>
                        </select>
                    </div>
                    <input type="text" required x-model="promoForm.description" placeholder="Deskripsi promo..." class="w-full rounded-xl border border-[#E5D3C3] bg-white px-3 py-2">
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="mb-0.5 block text-[10px] font-bold">Nilai</label>
                            <input type="number" min="1" required x-model.number="promoForm.value" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-2.5 py-1.5">
                        </div>
                        <div>
                            <label class="mb-0.5 block text-[10px] font-bold">Min. Belanja</label>
                            <input type="number" min="0" x-model.number="promoForm.min_purchase" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-2.5 py-1.5">
                        </div>
                        <div>
                            <label class="mb-0.5 block text-[10px] font-bold">Maks. Diskon</label>
                            <input type="number" min="0" x-model.number="promoForm.max_discount" placeholder="Opsional" class="w-full rounded-xl border border-[#E5D3C3] bg-white px-2.5 py-1.5">
                        </div>
                    </div>
                    <template x-if="promoError"><p class="font-bold text-red-700" x-text="promoError"></p></template>
                    <button type="submit" :disabled="promoSaving" class="w-full rounded-full bg-[#1E7A44] py-2 font-bold text-white hover:bg-[#166035]">+ Tambah Kode Promo</button>
                </form>

                <div class="space-y-2">
                    <template x-for="promo in promos" :key="promo.id">
                        <div class="flex items-center justify-between gap-3 rounded-2xl border border-[#E5D3C3] bg-[#FDF8F5] p-3 text-xs">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="rounded-md bg-[#3E2723] px-2 py-0.5 font-mono font-bold text-white" x-text="promo.code"></span>
                                    <span class="font-bold text-[#B45309]" x-text="promo.type === 'percent' ? `${promo.value}%` : formatRupiah(promo.value)"></span>
                                    <span class="text-[11px] text-[#8D6E63]" x-text="`Dipakai: ${promo.used_count}×`"></span>
                                </div>
                                <p class="mt-1 text-[#5D4037]" x-text="promo.description"></p>
                            </div>
                            <div class="flex shrink-0 items-center gap-1.5">
                                <button type="button" @click="togglePromo(promo)" class="rounded-lg border px-2.5 py-1 font-bold" :class="promo.is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-gray-300 bg-gray-100 text-gray-600'" x-text="promo.is_active ? 'Aktif' : 'Nonaktif'"></button>
                                <button type="button" @click="deletePromo(promo)" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 font-bold text-red-700">Hapus</button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>
