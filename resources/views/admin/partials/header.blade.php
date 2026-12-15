<header class="sticky top-0 z-30 border-b border-[#E5D3C3] bg-white shadow-xs">
    <div class="bg-[#3E2723] text-[#FDF8F5]">
        <div class="mx-auto flex h-14 max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#D97706] text-white">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 13.87A4 4 0 0 1 7.41 6a5.11 5.11 0 0 1 1.05-1.54 5 5 0 0 1 7.08 0A5.11 5.11 0 0 1 16.59 6 4 4 0 0 1 18 13.87V21H6Z" /><line x1="6" x2="18" y1="17" y2="17" /></svg>
                </span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-baseline gap-x-3">
                        <h1 class="font-display truncate text-base font-bold sm:text-xl">Dashboard Admin Kueku</h1>
                        <span class="hidden text-xs font-semibold text-[#F59E0B] sm:inline" x-text="summary.today_date_label"></span>
                    </div>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <button
                    type="button"
                    @click="soundAlertEnabled = !soundAlertEnabled"
                    :title="soundAlertEnabled ? 'Matikan suara notif pesanan baru' : 'Aktifkan suara notif pesanan baru'"
                    class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1.5 text-[11px] font-semibold transition-colors"
                    :class="soundAlertEnabled ? 'border-emerald-400/50 bg-emerald-500/20 text-emerald-100' : 'border-white/20 bg-white/5 text-[#EFE3D8]/75'"
                >
                    <span class="inline-block h-1.5 w-1.5 rounded-full" :class="soundAlertEnabled ? 'bg-emerald-400' : 'bg-gray-400'"></span>
                    <span class="hidden md:inline" x-text="soundAlertEnabled ? 'Auto • Suara' : 'Auto • Hening'"></span>
                </button>

                <button
                    type="button"
                    @click="refreshDashboard()"
                    class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 text-xs font-semibold text-[#FDF8F5] hover:bg-white/20"
                >
                    <svg class="h-3.5 w-3.5" :class="loadingDashboard ? 'animate-spin' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" /><path d="M3 3v5h5" /><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16" /><path d="M16 16h5v5" /></svg>
                    <span class="hidden sm:inline">Segarkan</span>
                </button>

                <a href="{{ route('storefront') }}" class="inline-flex items-center gap-1 rounded-full bg-[#D97706] px-3.5 py-1.5 text-xs font-bold text-white hover:bg-[#B45309]">
                    <span>Lihat Toko</span>
                </a>

                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1 rounded-full border border-white/20 px-3 py-1.5 text-xs font-semibold text-[#EFE3D8] hover:bg-white/10">
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Bar Aksi Atas -->
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-2.5 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                @click="openManualOrderModal()"
                class="inline-flex items-center gap-1.5 rounded-full bg-[#1E7A44] px-4 py-2 text-xs font-bold text-white shadow-xs transition-colors hover:bg-[#166035] sm:text-sm"
            >
                <span>+ Pesanan Manual</span>
            </button>

            <button
                type="button"
                @click="menuModalOpen = true"
                class="inline-flex items-center gap-1.5 rounded-full border border-[#E5D3C3] bg-[#FDF8F5] px-4 py-2 text-xs font-bold text-[#3E2723] transition-colors hover:border-[#D97706] hover:bg-[#FEF3C7] sm:text-sm"
            >
                <span>Kelola Menu Kue</span>
            </button>

            <button
                type="button"
                @click="testimonialModalOpen = true"
                class="inline-flex items-center gap-1.5 rounded-full border border-[#E5D3C3] bg-[#FDF8F5] px-4 py-2 text-xs font-bold text-[#3E2723] transition-colors hover:border-[#D97706] hover:bg-[#FEF3C7] sm:text-sm"
            >
                <span>Kelola Testimoni</span>
            </button>

            <button
                type="button"
                @click="openSettingsModal()"
                class="inline-flex items-center gap-1.5 rounded-full border border-[#E5D3C3] bg-[#FDF8F5] px-4 py-2 text-xs font-bold text-[#3E2723] transition-colors hover:border-[#D97706] hover:bg-[#FEF3C7] sm:text-sm"
            >
                <span>Pengaturan Toko</span>
            </button>

            <button
                type="button"
                @click="toggleStoreOrderStatus()"
                :disabled="togglingStoreStatus"
                title="Klik untuk mengganti status Buka Order / Close Order Manual"
                class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-2 text-xs font-bold transition-colors sm:text-sm"
                :class="orderStatus.is_open
                    ? 'border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100'
                    : 'border-rose-300 bg-rose-50 text-rose-800 hover:bg-rose-100'"
            >
                <span
                    class="inline-block h-2 w-2 rounded-full"
                    :class="orderStatus.is_open ? 'bg-emerald-600' : 'bg-rose-600'"
                ></span>
                <span x-text="orderStatus.is_open ? 'Status: Buka Order' : (orderStatus.is_manual_closed ? 'Status: Close Order Manual' : 'Status: Tutup (Luar Jam)')"></span>
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="flex items-center gap-1.5 rounded-full border border-[#E5D3C3] bg-[#FDF8F5] px-3 py-1.5">
                <span class="text-[11px] font-bold text-[#5D4037]">Bulan:</span>
                <input
                    type="month"
                    aria-label="Filter bulan laporan"
                    :value="selectedMonth"
                    @change="changeMonth($event.target.value)"
                    class="bg-transparent text-xs font-bold text-[#3E2723] focus:outline-none"
                >
            </div>

            <button
                type="button"
                @click="downloadExcel()"
                class="inline-flex items-center gap-1.5 rounded-full bg-[#1E7A44] px-4 py-2 text-xs font-bold text-white shadow-xs transition-colors hover:bg-[#166035] sm:text-sm"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" /><path d="M14 2v4a2 2 0 0 0 2 2h4" /><path d="M8 13h2" /><path d="M14 13h2" /><path d="M8 17h2" /><path d="M14 17h2" /></svg>
                <span>Export Excel (.xlsx)</span>
            </button>

            <button
                type="button"
                @click="exportMonthlyPdf()"
                class="inline-flex items-center gap-1.5 rounded-full bg-rose-700 px-4 py-2 text-xs font-bold text-white shadow-xs transition-colors hover:bg-rose-800 sm:text-sm"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" /><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6" /><rect x="6" y="14" width="12" height="8" rx="1" /></svg>
                <span>Export PDF</span>
            </button>

            <button
                type="button"
                @click="recapModalOpen = true"
                class="inline-flex items-center gap-1.5 rounded-full bg-[#3E2723] px-4 py-2 text-xs font-bold text-white transition-colors hover:bg-[#D97706] sm:text-sm"
            >
                <span>Rekap Dapur</span>
            </button>
        </div>
    </div>
</header>
