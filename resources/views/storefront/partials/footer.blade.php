<footer id="kontak" class="scroll-mt-20 bg-[#261714] text-[#EFE3D8]">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
        <div class="grid grid-cols-1 gap-10 md:grid-cols-12">
            <!-- Brand, Contacts & Static Bottom-Left WhatsApp Button -->
            <div class="flex flex-col justify-between md:col-span-4">
                <div>
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#D97706] text-white">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true">
                                <path d="M12 3v3" />
                                <path d="M5 10a7 7 0 0 1 14 0" />
                                <path d="M4 10h16a1 1 0 0 1 1 1v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-3a1 1 0 0 1 1-1Z" />
                                <path d="M3 19h18" />
                            </svg>
                        </span>
                        <span class="font-display text-2xl font-bold text-[#FDF8F5]">Kueku</span>
                    </div>

                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-[#D7BFA6]">
                        Spesialis Fudgy Brownies, Brownies Kukus, Bolu Kukus Mekar &amp; Gula Merah, serta Bolu Pisang hangat yang dibuat dengan sepenuh hati dari Dapur Ibu.
                    </p>

                    <div class="mt-5 flex flex-col gap-2.5 text-sm">
                        <a :href="generalWaUrl" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 text-[#EFE3D8] transition-colors hover:text-[#F59E0B]">
                            <span>WhatsApp Ibu: <strong x-text="settings.whatsapp_number"></strong></span>
                        </a>
                        <a href="{{ $settings['instagram_url'] ?? 'https://instagram.com/kueku.dapuribu' }}" :href="settings.instagram_url || 'https://instagram.com/kueku.dapuribu'" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 text-[#EFE3D8] transition-colors hover:text-[#F59E0B]">
                            <span>Instagram: <strong x-text="settings.instagram_handle || '@kueku.dapuribu'">{{ $settings['instagram_handle'] ?? '@kueku.dapuribu' }}</strong></span>
                        </a>
                        <a href="mailto:{{ $settings['contact_email'] ?? 'halo@kueku.id' }}" :href="`mailto:${settings.contact_email || 'halo@kueku.id'}`" class="inline-flex items-center gap-2 text-[#D7BFA6] transition-colors hover:text-[#F59E0B]">
                            <span>Email: <span x-text="settings.contact_email || 'halo@kueku.id'">{{ $settings['contact_email'] ?? 'halo@kueku.id' }}</span></span>
                        </a>
                    </div>
                </div>

                <!-- Static Button at Bottom-Left of Footer (NOT floating) -->
                <div class="mt-6">
                    <a
                        :href="generalWaUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex w-full items-center justify-center gap-2.5 rounded-full bg-[#1E7A44] px-5 py-3 text-sm font-bold text-white shadow-md transition-colors hover:bg-[#166035] sm:w-auto"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z" />
                        </svg>
                        <span>Tanya Dapur Ibu (WhatsApp)</span>
                    </a>
                </div>
            </div>

            <!-- Self-Pickup Location & Delivery Info -->
            <div class="md:col-span-4">
                <h3 class="font-display text-lg font-bold text-[#FDF8F5]">Lokasi Titik Penjemputan (Self-Pickup)</h3>
                <div class="mt-4 space-y-2 text-sm leading-relaxed text-[#D7BFA6]">
                    <p class="font-semibold text-[#FDF8F5]" x-text="settings.pickup_address || 'Jl. Kemang Timur No. 48, Kel. Bangka, Kec. Mampang Prapatan, Jakarta Selatan 12730'"></p>
                    <p class="text-xs text-[#EFE3D8]">
                        Diambil langsung oleh pelanggan sesuai tanggal &amp; sesi Pre-Order (PO) pilihan Anda.
                    </p>
                    <div class="pt-1">
                        <a
                            :href="pickupMapsUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-[38px] items-center gap-1.5 rounded-full border border-[#F59E0B]/50 bg-[#3E2723] px-3.5 py-1.5 text-xs font-bold text-[#F59E0B] transition-colors hover:bg-[#D97706] hover:text-white"
                        >
                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" /><circle cx="12" cy="10" r="3" />
                            </svg>
                            <span>Buka di Google Maps</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Opening Hours & Payment Method Badges -->
            <div class="md:col-span-4">
                <h3 class="font-display text-lg font-bold text-[#FDF8F5]">Jam Buka Dapur</h3>
                <ul class="mt-4 space-y-2.5 text-sm text-[#D7BFA6]">
                    <li class="flex flex-col justify-between gap-0.5 border-b border-[#3E2723] pb-2 sm:flex-row sm:items-center">
                        <span class="font-medium text-[#FDF8F5]">Senin – Jumat</span>
                        <span class="text-xs font-semibold text-[#F59E0B]" x-text="settings.kitchen_hours_weekday || '08.00 – 17.30 WIB'">{{ $settings['kitchen_hours_weekday'] ?? '08.00 – 17.30 WIB' }}</span>
                    </li>
                    <li class="flex flex-col justify-between gap-0.5 border-b border-[#3E2723] pb-2 sm:flex-row sm:items-center">
                        <span class="font-medium text-[#FDF8F5]">Sabtu</span>
                        <span class="text-xs font-semibold text-[#F59E0B]" x-text="settings.kitchen_hours_saturday || '08.00 – 17.00 WIB'">{{ $settings['kitchen_hours_saturday'] ?? '08.00 – 17.00 WIB' }}</span>
                    </li>
                    <li class="flex flex-col justify-between gap-0.5 border-b border-[#3E2723] pb-2 sm:flex-row sm:items-center">
                        <span class="font-medium text-[#FDF8F5]">Minggu</span>
                        <span class="text-xs font-semibold text-[#F59E0B]" x-text="settings.kitchen_hours_sunday || '08.00 – 14.00 WIB (Pickup & PO)'">{{ $settings['kitchen_hours_sunday'] ?? '08.00 – 14.00 WIB (Pickup & PO)' }}</span>
                    </li>
                    <li class="flex flex-col justify-between gap-1 pt-0.5 sm:flex-row sm:items-center">
                        <span class="font-medium text-[#FDF8F5]">Order Online (PO)</span>
                        <span
                            class="inline-flex items-center gap-1.5 text-xs font-bold"
                            :class="liveOrderStatus.isOpen ? 'text-emerald-400' : 'text-rose-400'"
                        >
                            <span x-text="liveOrderStatus.hoursLabel">{{ $orderStatus['operational_hours_label'] }}</span>
                            <span>•</span>
                            <span x-text="liveOrderStatus.isOpen ? 'Buka Order' : 'Close Order'">{{ $orderStatus['is_open'] ? 'Buka Order' : 'Close Order' }}</span>
                        </span>
                    </li>
                </ul>

                <div class="mt-6 space-y-3">
                    <div>
                        <p class="text-xs font-bold tracking-wider text-[#B39686] uppercase">
                            Metode Pembayaran (QRIS &amp; Transfer <span x-text="settings.bank_name"></span>)
                        </p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-[#5D4037] bg-[#3E2723] px-2.5 py-1.5 text-xs font-bold text-[#FDF8F5]">
                                QRIS
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-[#5D4037] bg-[#3E2723] px-2.5 py-1.5 text-xs font-bold text-[#FDF8F5]" x-text="`Transfer ${settings.bank_name}`"></span>
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-bold tracking-wider text-[#B39686] uppercase">Opsi Pengambilan (PO)</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-[#5D4037] bg-[#3E2723] px-2.5 py-1.5 text-xs font-bold text-[#FDF8F5]">Ambil di Rumah (Self-Pickup — Gratis)</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-10 flex flex-col items-start justify-between gap-4 border-t border-[#3E2723] pt-6 text-xs text-[#B39686] sm:flex-row sm:items-center">
            <p>&copy; {{ date('Y') }} Kueku Dapur Ibu. Seluruh hak cipta dilindungi.</p>
            <div class="flex flex-wrap items-center gap-5">
                <button type="button" @click="openTrackModal()" class="inline-flex items-center gap-1 font-semibold text-[#F59E0B] hover:underline">
                    <span>Lacak Pesanan</span>
                </button>
                <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1 hover:text-[#F59E0B]">
                    <span>Dashboard Admin</span>
                </a>
            </div>
        </div>
    </div>
</footer>
