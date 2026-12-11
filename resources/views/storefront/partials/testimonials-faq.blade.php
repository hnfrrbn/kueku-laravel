<section id="testimoni" class="scroll-mt-24 border-t border-[#E5D3C3] bg-[#F7EFE9] py-12 sm:py-16">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="text-center">
            <p class="text-xs font-bold tracking-widest text-[#D97706] uppercase">Cerita Pelanggan Kueku</p>
            <h2 class="font-display mt-1.5 text-2xl font-bold text-[#3E2723] sm:text-4xl">
                Dipercaya Ratusan Keluarga untuk Momen Spesial
            </h2>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($testimonials as $testimonial)
                <article class="flex flex-col justify-between rounded-3xl border border-[#E5D3C3] bg-[#FDF8F5] p-5 shadow-xs">
                    <div>
                        <div class="flex items-center gap-0.5 text-[#D97706]" aria-label="Rating {{ $testimonial->rating }} dari 5">
                            @for ($i = 0; $i < $testimonial->rating; $i++)
                                <svg class="h-4 w-4 fill-[#D97706]" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" /></svg>
                            @endfor
                        </div>
                        <p class="mt-3 text-sm leading-relaxed text-[#3E2723] italic">&ldquo;{{ $testimonial->quote }}&rdquo;</p>
                    </div>
                    <div class="mt-4 border-t border-[#E5D3C3] pt-3">
                        <p class="text-sm font-bold text-[#3E2723]">{{ $testimonial->customer_name }}</p>
                        <p class="text-xs text-[#8D6E63]">{{ $testimonial->city }}</p>
                        <p class="mt-1 text-[11px] font-semibold text-[#B45309]">Memesan: {{ $testimonial->ordered_item }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section id="faq" class="scroll-mt-24 bg-[#FDF8F5] py-12 sm:py-16">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
        <div class="text-center">
            <p class="text-xs font-bold tracking-widest text-[#D97706] uppercase">Pertanyaan Umum</p>
            <h2 class="font-display mt-1.5 text-2xl font-bold text-[#3E2723] sm:text-4xl">
                Sering Ditanyakan Sebelum Memesan
            </h2>
        </div>

        <div class="mt-8 space-y-3">
            @foreach ($faqs as $index => $faq)
                <div class="overflow-hidden rounded-2xl border border-[#E5D3C3] bg-white shadow-2xs">
                    <button
                        type="button"
                        @click="openFaqIndex = (openFaqIndex === {{ $index }} ? -1 : {{ $index }})"
                        class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left font-bold text-[#3E2723] hover:bg-[#FDF8F5]"
                    >
                        <span class="text-sm sm:text-base">{{ $faq['question'] }}</span>
                        <svg
                            class="h-4 w-4 shrink-0 text-[#D97706] transition-transform duration-200"
                            :class="openFaqIndex === {{ $index }} ? 'rotate-180' : ''"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                        >
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </button>
                    <div x-show="openFaqIndex === {{ $index }}" x-cloak class="border-t border-[#E5D3C3] bg-[#FDF8F5]/60 px-5 py-4 text-xs leading-relaxed text-[#5D4037] sm:text-sm">
                        {{ $faq['answer'] }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
