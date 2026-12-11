@extends('layouts.app')

@section('title', 'Kueku • Dapur Ibu Artisanal Home Bakery')

@section('content')
<div
    x-data="kuekuStorefront({
        products: @js($products),
        settings: @js($settings),
        poCutoff: @js($poCutoff),
    })"
    class="min-h-screen flex flex-col"
>
    @include('storefront.partials.navbar')

    <main class="flex-1">
        @include('storefront.partials.hero')
        @include('storefront.partials.bundles')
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
