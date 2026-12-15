@extends('layouts.app')

@section('title', 'Kueku • Dapur Ibu Artisanal Home Bakery')

@section('content')
<div
    x-data="kuekuStorefront({
        products: @js($products),
        settings: @js($settings),
        poCutoff: @js($poCutoff),
        orderStatus: @js($orderStatus),
        selectedDate: @js($selectedDate),
        selectedDateSlots: @js($selectedDateSlots),
    })"
    class="flex min-h-[100dvh] flex-col overflow-x-clip"
>
    @include('storefront.partials.navbar')

    <main class="flex-1">
        <!-- Banner Status Operasional / Close Order -->
        <div
            x-show="!liveOrderStatus.isOpen"
            @if ($orderStatus['is_open']) x-cloak @endif
            role="alert"
            aria-live="polite"
            class="border-b border-rose-200 bg-rose-50 px-4 py-3 text-rose-950 sm:px-6 lg:px-8"
        >
            <div class="mx-auto flex max-w-7xl flex-col justify-between gap-2.5 sm:flex-row sm:items-center">
                <div class="flex items-start gap-2.5 sm:items-center">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600 sm:mt-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10" /><line x1="12" x2="12" y1="8" y2="12" /><line x1="12" x2="12.01" y1="16" y2="16" />
                    </svg>
                    <div class="text-xs sm:text-sm">
                        <p class="font-extrabold text-rose-950" x-text="liveOrderStatus.bannerTitle">
                            {{ $orderStatus['banner_title'] ?? '' }}
                        </p>
                        <p class="mt-0.5 font-medium text-rose-900" x-text="liveOrderStatus.bannerMessage">
                            {{ $orderStatus['banner_message'] ?? '' }}
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <span class="rounded-full border border-rose-200 bg-white px-3 py-1 text-[11px] font-bold text-rose-800" x-text="`Jam Order: ${liveOrderStatus.hoursLabel}`">
                        Jam Order: {{ $orderStatus['operational_hours_label'] }}
                    </span>
                    <a
                        :href="generalWaUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center rounded-full bg-rose-700 px-3 py-1 text-[11px] font-bold text-white hover:bg-rose-800"
                    >Tanya Dapur Ibu</a>
                </div>
            </div>
        </div>

        @include('storefront.partials.hero')
        @include('storefront.partials.catalog')
        @include('storefront.partials.testimonials-faq')
    </main>

    @include('storefront.partials.footer')

    @include('storefront.partials.variant-modal')
    @include('storefront.partials.cart-drawer')
    @include('storefront.partials.payment-modal')
    @include('storefront.partials.track-modal')

    <!-- Printable Buyer Order Receipt (Nota Pesanan / PDF) -->
    <div id="printable-buyer-receipt" class="hidden space-y-5 bg-white p-6 text-[#3E2723]">
        <template x-if="receiptOrder">
            <div class="mx-auto max-w-2xl space-y-4">
                <div class="flex items-start justify-between border-b-2 border-[#3E2723] pb-4">
                    <div>
                        <h1 class="font-display text-2xl font-extrabold">KUEKU • DAPUR IBU</h1>
                        <p class="text-xs font-semibold text-[#5D4037]">Nota Pembelian Pre-Order (Self-Pickup)</p>
                        <p class="mt-1 text-[11px] text-[#5D4037]" x-text="settings.pickup_address || 'Jl. Kemang Timur No. 48, Jakarta Selatan'"></p>
                    </div>
                    <div class="text-right text-xs">
                        <p class="font-mono text-lg font-extrabold text-[#D97706]" x-text="`#${receiptOrder.order_code}`"></p>
                        <p class="font-bold text-[#3E2723]" x-text="`Status: ${receiptOrder.status_label}`"></p>
                        <p class="text-[#8D6E63]" x-text="`Waktu Pesan: ${receiptOrder.created_wib || '-'}`"></p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 rounded-xl border border-[#E5D3C3] bg-[#FDF8F5] p-3.5 text-xs">
                    <div class="space-y-1">
                        <p class="text-[10px] font-bold tracking-wider text-[#8D6E63] uppercase">Data Pemesan</p>
                        <p class="font-bold text-[#3E2723]" x-text="receiptOrder.customer_name"></p>
                        <p class="text-[#5D4037]" x-text="`WA: ${receiptOrder.customer_phone}`"></p>
                    </div>
                    <div class="space-y-1">
                        <p class="text-[10px] font-bold tracking-wider text-[#8D6E63] uppercase">Jadwal &amp; Pengambilan</p>
                        <p class="font-bold text-[#3E2723]" x-text="`${formatDate(receiptOrder.delivery_date)} (${receiptOrder.delivery_session})`"></p>
                        <p class="text-[#5D4037]">Metode: Ambil di Rumah (Gratis) • Bayar: <strong x-text="receiptOrder.payment_method"></strong></p>
                    </div>
                </div>

                <table class="w-full border-collapse border border-[#D7BFA6] text-left text-xs">
                    <thead class="bg-[#F7EFE9]">
                        <tr class="divide-x divide-[#D7BFA6] border-b border-[#D7BFA6]">
                            <th class="px-3 py-2">Kue &amp; Varian</th>
                            <th class="px-3 py-2 text-center">Qty</th>
                            <th class="px-3 py-2 text-right">Harga</th>
                            <th class="px-3 py-2 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#D7BFA6]">
                        <template x-for="item in (receiptOrder.items || [])" :key="item.id">
                            <tr class="divide-x divide-[#D7BFA6]">
                                <td class="px-3 py-2">
                                    <p class="font-bold text-[#3E2723]" x-text="item.product_name"></p>
                                    <p class="text-[11px] text-[#5D4037]" x-text="`${item.variant_name} • ${item.topping_name}${item.note ? ' (' + item.note + ')' : ''}`"></p>
                                </td>
                                <td class="px-3 py-2 text-center font-bold tabular-nums" x-text="item.quantity"></td>
                                <td class="px-3 py-2 text-right tabular-nums" x-text="formatRupiah(item.price)"></td>
                                <td class="px-3 py-2 text-right font-bold tabular-nums" x-text="formatRupiah(item.subtotal)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>

                <div class="flex items-center justify-between border-t-2 border-[#3E2723] pt-3 text-sm font-extrabold">
                    <span>Total Pembayaran (Ongkir Gratis)</span>
                    <span class="font-display text-lg tabular-nums" x-text="formatRupiah(receiptOrder.total_amount)"></span>
                </div>

                <template x-if="receiptOrder.greeting_card">
                    <div class="rounded-xl border border-dashed border-[#D97706] bg-[#FEF3C7]/40 p-3 text-xs">
                        <span class="font-bold text-[#B45309]">Kartu Ucapan:</span>
                        <span class="italic" x-text="`“${receiptOrder.greeting_card}”`"></span>
                    </div>
                </template>

                <p class="pt-2 text-center text-[11px] text-[#8D6E63]">
                    Terima kasih telah memesan di Kueku • Dapur Ibu Artisanal Home Bakery. Tunjukkan nota atau kode pesanan ini saat pengambilan.
                </p>
            </div>
        </template>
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
