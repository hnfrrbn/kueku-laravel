<section id="beranda" class="relative overflow-hidden bg-gradient-to-b from-[#FDF8F5] via-[#F7EFE9]/75 to-[#FDF8F5] pt-6 pb-10 sm:pt-12 sm:pb-16 lg:pt-16 lg:pb-20">
    <div aria-hidden="true" class="pointer-events-none absolute -top-24 right-0 h-80 w-80 rounded-full bg-[#D97706]/12 blur-3xl"></div>
    <div aria-hidden="true" class="pointer-events-none absolute bottom-0 -left-24 h-72 w-72 rounded-full bg-[#3E2723]/8 blur-3xl"></div>

    <div class="relative mx-auto grid max-w-7xl grid-cols-1 items-center gap-8 px-4 sm:gap-10 sm:px-6 lg:grid-cols-12 lg:gap-12 lg:px-8">
        <div class="lg:col-span-6">
            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex max-w-full items-center gap-2 rounded-full border border-[#3E2723] bg-[#3E2723] px-3 py-1.5 text-[11px] leading-tight font-extrabold tracking-wide text-[#FDF8F5] shadow-xs sm:px-3.5 sm:text-xs">
                    <span class="inline-block h-2 w-2 shrink-0 rounded-full bg-[#F59E0B]"></span>
                    <span>SISTEM PRE-ORDER (PO) • FRESH FROM OVEN</span>
                </div>
                <div class="inline-flex max-w-full items-center gap-1.5 rounded-full border border-[#D97706]/40 bg-[#FEF3C7]/70 px-3 py-1.5 text-[11px] leading-tight font-bold tracking-wide text-[#B45309] shadow-xs sm:px-3.5 sm:text-xs">
                    <svg class="h-3.5 w-3.5 shrink-0 text-[#D97706] sm:h-4 sm:w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" />
                        <path d="m9 12 2 2 4-4" />
                    </svg>
                    <span>100% Bahan Premium &amp; Tanpa Pengawet</span>
                </div>
                <div class="inline-flex max-w-full items-center gap-1.5 rounded-full border border-[#D97706]/40 bg-white px-3 py-1.5 text-[11px] leading-tight font-bold tracking-wide text-[#3E2723] shadow-xs sm:px-3.5 sm:text-xs">
                    <svg class="h-3.5 w-3.5 shrink-0 text-[#D97706] sm:h-4 sm:w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10" /><polyline points="12 6 12 12 16 14" />
                    </svg>
                    <span x-text="`Jam Order: ${liveOrderStatus.hoursLabel}`">Jam Order: {{ $orderStatus['operational_hours_label'] }}</span>
                    <span
                        class="rounded-full px-2 py-0.5 text-[10px] font-extrabold"
                        :class="liveOrderStatus.isOpen ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
                        x-text="liveOrderStatus.isOpen ? 'Buka' : 'Tutup'"
                    >{{ $orderStatus['is_open'] ? 'Buka' : 'Tutup' }}</span>
                </div>
            </div>

            <h1 class="font-display mt-5 text-3xl leading-[1.12] font-bold tracking-tight text-[#3E2723] sm:text-5xl lg:text-[3.25rem]">
                Dipanggang Hangat dari Dapur Ibu,
                <span class="text-[#D97706] italic">Lumer di Setiap Gigitan</span>
            </h1>

            <p class="mt-4 max-w-xl text-base leading-relaxed text-[#5D4037] sm:mt-5 sm:text-lg">
                Nikmati Fudgy Brownies shiny crust yang pekat, Brownies Kukus super lembut, Bolu Kukus Mekar &amp; Gula Merah harum alami, hingga Bolu Pisang panggang hangat — dibuat segar sesuai antrean slot harian.
            </p>

            <div class="mt-6 inline-flex flex-wrap items-center gap-3 rounded-2xl border border-[#E5D3C3] bg-white/85 px-4 py-2.5 shadow-xs backdrop-blur-xs">
                <div class="flex items-center gap-0.5 text-[#D97706]" aria-hidden="true">
                    @for ($s = 0; $s < 5; $s++)
                        <svg class="h-4 w-4 fill-[#D97706]" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" /></svg>
                    @endfor
                </div>
                <p class="text-xs font-bold text-[#3E2723] sm:text-sm">4.9/5 Rating Pelanggan • 1.200+ Loyang Terjual</p>
            </div>

            <div class="mt-7 flex flex-col gap-3 sm:flex-row sm:items-center sm:gap-4">
                <a href="#katalog" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-[#D97706] px-7 py-3.5 text-base font-bold text-white shadow-lg shadow-[#D97706]/25 transition-all hover:bg-[#B45309] hover:shadow-xl active:scale-[0.98]">
                    <span>Pesan Kue Segar Sekarang</span>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14" /><path d="m12 5 7 7-7 7" />
                    </svg>
                </a>

                <button type="button" @click="openTrackModal()" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-full border border-[#3E2723]/25 bg-white px-6 py-3.5 text-sm font-bold text-[#3E2723] transition-colors hover:border-[#D97706] hover:bg-[#F7EFE9]">
                    <svg class="h-4 w-4 text-[#D97706]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" />
                    </svg>
                    <span>Lacak Status Pre-Order</span>
                </button>
            </div>
        </div>

        <div class="lg:col-span-6">
            <div class="mx-auto max-w-xl lg:max-w-none">
                <div class="overflow-hidden rounded-3xl border border-[#E5D3C3] bg-[#F7EFE9] shadow-2xl shadow-[#3E2723]/12">
                    <img
                        src="{{ asset('images/hero-dapur-ibu.jpg') }}"
                        alt="Fudgy Brownies, Bolu Pisang Panggang, dan Bolu Kukus Mekar hangat dari Dapur Ibu Kueku"
                        x-on:error="handleImageError($event)"
                        class="aspect-[4/3] w-full object-cover"
                    >
                </div>

                <div class="mt-4 w-full rounded-2xl border border-amber-900/10 bg-white px-4 py-3.5 shadow-sm sm:mt-5 sm:px-5 sm:py-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span class="inline-block h-2 w-2 shrink-0 rounded-full bg-emerald-600"></span>
                                <p class="text-[11px] font-extrabold tracking-wider text-[#B45309] uppercase">
                                    Slot Oven Terbatas Setiap Hari
                                </p>
                            </div>
                            <p class="font-display mt-1 text-sm leading-snug font-bold text-[#3E2723] sm:text-base">
                                Fudgy Brownies Sekat &amp; Bolu Pisang Wijsman
                            </p>
                        </div>
                        <a
                            href="#katalog"
                            class="inline-flex min-h-[44px] w-full shrink-0 items-center justify-center rounded-full bg-[#3E2723] px-5 py-2.5 text-sm font-bold text-white shadow-xs transition-colors hover:bg-[#D97706] sm:w-auto sm:text-xs"
                        >
                            Pilih Menu
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
