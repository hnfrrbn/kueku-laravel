<section class="space-y-3">
    <!-- Baris 1: 3 Kartu Pendapatan -->
    <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
        <button
            type="button"
            @click="openReportsModal('Harian')"
            class="rounded-2xl border border-[#E5D3C3] bg-white p-4 text-left shadow-xs transition-all hover:border-[#D97706] hover:shadow-md"
        >
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-[#8D6E63]">Pendapatan Hari Ini</span>
                <span class="rounded-lg bg-emerald-50 px-2 py-1 text-[11px] font-bold text-emerald-700">Harian</span>
            </div>
            <p class="font-display mt-1.5 text-2xl font-extrabold text-[#3E2723] tabular-nums" x-text="formatRupiah(summary.today?.revenue ?? 0)"></p>
            <div class="mt-1 flex items-center justify-between text-xs text-[#5D4037]">
                <span x-text="`${summary.today?.order_count ?? 0} pesanan • ${summary.today?.items_sold ?? 0} kue`"></span>
                <span class="font-bold text-[#B45309]">Rincian &rarr;</span>
            </div>
            <p class="mt-1 text-[11px] font-semibold text-[#6D4C41] tabular-nums" x-text="`QRIS: ${formatRupiah(summary.today?.qris_revenue ?? 0)} • Transfer: ${formatRupiah(summary.today?.transfer_revenue ?? 0)}`"></p>
        </button>

        <button
            type="button"
            @click="openReportsModal('Bulanan')"
            class="rounded-2xl border border-[#E5D3C3] bg-white p-4 text-left shadow-xs transition-all hover:border-[#D97706] hover:shadow-md"
        >
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-[#8D6E63]" x-text="`Pendapatan Bulanan (${summary.selected_month_label || 'Bulan Ini'})`"></span>
                <span class="rounded-lg bg-[#FEF3C7] px-2 py-1 text-[11px] font-bold text-[#B45309]">Bulanan</span>
            </div>
            <p class="font-display mt-1.5 text-2xl font-extrabold text-[#3E2723] tabular-nums" x-text="formatRupiah(summary.this_month?.revenue ?? 0)"></p>
            <div class="mt-1 flex items-center justify-between text-xs text-[#5D4037]">
                <span x-text="`${summary.this_month?.order_count ?? 0} pesanan • ${summary.this_month?.items_sold ?? 0} kue`"></span>
                <span class="font-bold text-[#B45309]">Rincian &rarr;</span>
            </div>
            <p class="mt-1 text-[11px] font-semibold text-[#6D4C41] tabular-nums" x-text="`QRIS: ${formatRupiah(summary.this_month?.qris_revenue ?? 0)} • Transfer: ${formatRupiah(summary.this_month?.transfer_revenue ?? 0)}`"></p>
        </button>

        <button
            type="button"
            @click="openReportsModal('Tahunan')"
            class="rounded-2xl border border-[#D97706]/35 bg-[#FEF3C7]/40 p-4 text-left shadow-xs transition-all hover:border-[#D97706] hover:shadow-md"
        >
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-[#B45309]" x-text="`Pendapatan Tahunan (${summary.current_year || ''})`"></span>
                <span class="rounded-lg bg-[#D97706] px-2 py-1 text-[11px] font-bold text-white">Tahunan</span>
            </div>
            <p class="font-display mt-1.5 text-2xl font-extrabold text-[#3E2723] tabular-nums" x-text="formatRupiah(summary.this_year?.revenue ?? 0)"></p>
            <div class="mt-1 flex items-center justify-between text-xs text-[#5D4037]">
                <span x-text="`${summary.this_year?.order_count ?? 0} pesanan • ${summary.this_year?.items_sold ?? 0} kue`"></span>
                <span class="font-bold text-[#B45309]">Rincian &rarr;</span>
            </div>
        </button>
    </div>

    <!-- Baris 2: 2 Kartu Operasional -->
    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
        <div class="flex items-center justify-between rounded-2xl border border-[#E5D3C3] bg-white px-5 py-3.5 shadow-xs">
            <div>
                <p class="text-xs font-bold text-[#8D6E63]">Jadwal Produksi Hari Ini</p>
                <p class="font-display mt-0.5 text-xl font-extrabold text-[#3E2723] tabular-nums" x-text="`${summary.today_prod_total ?? 0} Loyang / Box`"></p>
                <p class="mt-0.5 text-xs text-[#5D4037]" x-text="`Total kue aktif dijadwalkan untuk hari ini (${summary.today_date_label || ''})`"></p>
            </div>
            <button
                type="button"
                @click="recapModalOpen = true"
                class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-[#F7EFE9] px-3.5 py-2 text-xs font-bold text-[#3E2723] hover:bg-[#FEF3C7]"
            >
                <span>Lihat Rekap</span>
            </button>
        </div>

        <div class="flex items-center justify-between rounded-2xl border border-amber-300 bg-[#FEF3C7]/45 px-5 py-3.5 shadow-xs">
            <div>
                <p class="text-xs font-bold text-[#B45309]">Menunggu Bayar WA</p>
                <p class="font-display mt-0.5 text-xl font-extrabold text-[#3E2723] tabular-nums" x-text="`${summary.pending_count ?? 0} Pesanan Belum ACC`"></p>
                <p class="mt-0.5 text-xs text-[#5D4037]">
                    Potensi omzet: <strong x-text="formatRupiah(summary.pending_potential_revenue ?? 0)"></strong>
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-amber-500 text-white">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10" /><polyline points="12 6 12 12 16 14" /></svg>
            </span>
        </div>
    </div>
</section>
