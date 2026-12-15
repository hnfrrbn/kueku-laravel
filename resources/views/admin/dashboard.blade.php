@extends('layouts.app')

@section('title', 'Dashboard Admin • Kueku Dapur Ibu')

@section('content')
<div x-data="kuekuAdmin(@js($initialPayload))" class="min-h-screen bg-[#FDF8F5] text-[#3E2723]">
    @include('admin.partials.header')

    <main class="mx-auto max-w-7xl space-y-5 px-4 py-5 sm:px-6 lg:px-8">
        <template x-if="newOrderAlertBanner">
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border-2 border-emerald-400 bg-emerald-50 px-4 py-3 text-emerald-950 shadow-sm">
                <div class="flex items-center gap-2.5 text-xs sm:text-sm">
                    <span class="inline-flex h-2.5 w-2.5 shrink-0 animate-ping rounded-full bg-emerald-600"></span>
                    <div>
                        <p class="font-extrabold">
                            Pesanan Baru Masuk (<span x-text="newOrderAlertBanner.count"></span>)!
                            <span class="font-mono text-[#D97706]" x-text="`#${newOrderAlertBanner.latestCode}`"></span>
                        </p>
                        <p class="text-[11px] font-medium text-emerald-800" x-text="`Pemesan: ${newOrderAlertBanner.customerName} • Cek tabel Menunggu Konfirmasi atau Daftar Pesanan.`"></p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="dismissNewOrderBanner()"
                    class="rounded-full border border-emerald-300 bg-white px-3.5 py-1 text-xs font-bold text-emerald-900 hover:bg-emerald-100"
                >Tandai Sudah Dilihat</button>
            </div>
        </template>

        @include('admin.partials.summary-cards')
        @include('admin.partials.slot-grid')
        @include('admin.partials.orders-tables')
    </main>

    @include('admin.partials.modals')
    @include('admin.partials.modals-management')

    <!-- Printable Monthly Sales Report (untuk tombol Export PDF) -->
    <div id="printable-monthly-report" class="hidden space-y-5 bg-white p-6 text-[#3E2723]">
        <div class="flex items-start justify-between border-b-2 border-[#3E2723] pb-4">
            <div>
                <h1 class="font-display text-2xl font-extrabold">KUEKU • DAPUR IBU</h1>
                <p class="text-sm font-semibold text-[#5D4037]">Laporan Penjualan Bulanan</p>
            </div>
            <div class="text-right text-xs">
                <p class="font-bold text-[#3E2723]" x-text="`Periode: ${summary.selected_month_label || selectedMonth}`"></p>
                <p class="text-[#5D4037]" x-text="`Dicetak: ${summary.today_date_label || ''}`"></p>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-4">
            <div class="rounded-xl border border-[#E5D3C3] p-3">
                <p class="text-[11px] font-bold text-[#8D6E63] uppercase">Total Pendapatan</p>
                <p class="font-display mt-1 text-xl font-extrabold tabular-nums" x-text="formatRupiah(summary.this_month?.revenue ?? 0)"></p>
            </div>
            <div class="rounded-xl border border-[#E5D3C3] p-3">
                <p class="text-[11px] font-bold text-[#8D6E63] uppercase">Pesanan Terkonfirmasi</p>
                <p class="font-display mt-1 text-xl font-extrabold tabular-nums" x-text="`${summary.this_month?.order_count ?? 0} pesanan`"></p>
            </div>
            <div class="rounded-xl border border-[#E5D3C3] p-3">
                <p class="text-[11px] font-bold text-[#8D6E63] uppercase">Total Kue Terjual</p>
                <p class="font-display mt-1 text-xl font-extrabold tabular-nums" x-text="`${summary.this_month?.items_sold ?? 0} kue`"></p>
            </div>
        </div>

        <div>
            <h2 class="mb-2 text-sm font-extrabold uppercase">Rekap Harian Bulan <span x-text="summary.selected_month_label"></span></h2>
            <table class="w-full border-collapse border border-[#D7BFA6] text-left text-xs">
                <thead class="bg-[#F7EFE9]">
                    <tr class="divide-x divide-[#D7BFA6] border-b border-[#D7BFA6]">
                        <th class="px-3 py-2">Tanggal</th>
                        <th class="px-3 py-2 text-right">Pesanan</th>
                        <th class="px-3 py-2 text-right">Kue Terjual</th>
                        <th class="px-3 py-2 text-right">Pendapatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#D7BFA6]">
                    <template x-for="row in selectedMonthDailyRows" :key="row.date">
                        <tr class="divide-x divide-[#D7BFA6]">
                            <td class="px-3 py-1.5 font-semibold" x-text="row.date_label"></td>
                            <td class="px-3 py-1.5 text-right tabular-nums" x-text="row.order_count"></td>
                            <td class="px-3 py-1.5 text-right tabular-nums" x-text="row.items_sold"></td>
                            <td class="px-3 py-1.5 text-right font-bold tabular-nums" x-text="formatRupiah(row.revenue)"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <div>
            <h2 class="mb-2 text-sm font-extrabold uppercase">Detail Transaksi Bulan <span x-text="summary.selected_month_label"></span></h2>
            <table class="w-full border-collapse border border-[#D7BFA6] text-left text-xs">
                <thead class="bg-[#F7EFE9]">
                    <tr class="divide-x divide-[#D7BFA6] border-b border-[#D7BFA6]">
                        <th class="px-2.5 py-2">Kode</th>
                        <th class="px-2.5 py-2">Tanggal</th>
                        <th class="px-2.5 py-2">Pemesan</th>
                        <th class="px-2.5 py-2">Rincian Kue</th>
                        <th class="px-2.5 py-2">Status</th>
                        <th class="px-2.5 py-2 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#D7BFA6]">
                    <template x-for="row in selectedMonthOrderRows" :key="row.order_code">
                        <tr class="divide-x divide-[#D7BFA6]">
                            <td class="whitespace-nowrap px-2.5 py-1.5 font-mono font-bold" x-text="row.order_code"></td>
                            <td class="whitespace-nowrap px-2.5 py-1.5" x-text="row.order_date_label"></td>
                            <td class="px-2.5 py-1.5 font-semibold" x-text="row.customer_name"></td>
                            <td class="px-2.5 py-1.5" x-text="row.items_summary"></td>
                            <td class="whitespace-nowrap px-2.5 py-1.5" x-text="row.status"></td>
                            <td class="whitespace-nowrap px-2.5 py-1.5 text-right font-bold tabular-nums" x-text="formatRupiah(row.total_amount)"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Toast Notification -->
    <div
        x-show="toastMessage"
        x-cloak
        x-transition
        class="fixed bottom-5 left-1/2 z-50 -translate-x-1/2 rounded-full bg-[#3E2723] px-5 py-2.5 text-xs font-bold text-[#FDF8F5] shadow-xl sm:text-sm"
        x-text="toastMessage"
    ></div>
</div>
@endsection
