@extends('layouts.app')

@section('title', 'Kueku • Dapur Ibu Artisanal Home Bakery')

@section('content')
<div
    x-data="kuekuStorefront({
        products: @js($products),
        settings: @js($settings),
        poCutoff: @js($poCutoff),
        orderStatus: @js($orderStatus),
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
