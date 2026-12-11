<header class="sticky top-0 z-40 border-b border-[#E5D3C3]/80 bg-[#FDF8F5]/95 backdrop-blur-md">
    <div class="bg-[#3E2723] px-4 py-1.5 text-center text-[11px] font-medium text-[#FDF8F5] sm:text-xs">
        <span>
            Promo Pelanggan Baru: Gunakan kode
            <strong class="rounded bg-[#D97706] px-1.5 py-0.5 font-bold text-white">KUEBARU</strong>
            untuk diskon 10% hari ini!
        </span>
    </div>

    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        <a href="#beranda" class="group flex items-center gap-2.5 focus:outline-none" aria-label="Beranda Kueku">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-[#D97706] to-[#B45309] text-white shadow-sm transition-transform duration-200 group-hover:scale-105">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true">
                    <path d="M12 3v3" />
                    <path d="M5 10a7 7 0 0 1 14 0" />
                    <path d="M4 10h16a1 1 0 0 1 1 1v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-3a1 1 0 0 1 1-1Z" />
                    <path d="M3 19h18" />
                </svg>
            </span>
            <div class="flex flex-col">
                <span class="font-display text-xl font-bold tracking-tight text-[#3E2723] sm:text-2xl">Kueku</span>
                <span class="hidden text-[10px] font-semibold tracking-widest text-[#8D6E63] uppercase sm:block">Dapur Ibu • Artisanal Bakery</span>
            </div>
        </a>

        <nav aria-label="Navigasi utama" class="hidden items-center gap-6 lg:flex">
            <a href="#beranda" class="text-sm font-medium text-[#5D4037] transition-colors hover:text-[#D97706]">Beranda</a>
            <a href="#bundling" class="text-sm font-medium text-[#5D4037] transition-colors hover:text-[#D97706]">Paket Hemat</a>
            <a href="#katalog" class="text-sm font-medium text-[#5D4037] transition-colors hover:text-[#D97706]">Katalog</a>
            <a href="#testimoni" class="text-sm font-medium text-[#5D4037] transition-colors hover:text-[#D97706]">Testimoni</a>
            <a href="#faq" class="text-sm font-medium text-[#5D4037] transition-colors hover:text-[#D97706]">FAQ</a>
        </nav>

        <div class="flex items-center gap-2 sm:gap-2.5">
            <button
                type="button"
                @click="openTrackModal()"
                class="inline-flex items-center gap-1.5 rounded-full border border-[#E5D3C3] bg-[#F7EFE9] px-3 py-2 text-xs font-semibold text-[#3E2723] transition-all hover:border-[#D97706] hover:bg-[#EFE3D8] sm:px-3.5 sm:text-sm"
            >
                <svg class="h-4 w-4 text-[#D97706]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 10V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l2-1.14" />
                    <path d="m7.5 4.27 9 5.15" />
                    <polyline points="3.29 7 12 12 20.71 7" />
                    <line x1="12" y1="22" x2="12" y2="12" />
                    <circle cx="18.5" cy="15.5" r="2.5" />
                    <path d="M20.27 17.27 22 19" />
                </svg>
                <span class="hidden sm:inline">Lacak Pesanan</span>
                <span class="sm:hidden">Lacak</span>
            </button>

            <button
                type="button"
                @click="cartOpen = true"
                class="relative inline-flex items-center gap-2 rounded-full bg-[#3E2723] px-3.5 py-2 text-xs font-semibold text-[#FDF8F5] shadow-sm transition-all hover:bg-[#5D4037] active:scale-95 sm:px-4 sm:text-sm"
            >
                <svg class="h-4 w-4 text-[#F59E0B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z" />
                    <path d="M3 6h18" />
                    <path d="M16 10a4 4 0 0 1-8 0" />
                </svg>
                <span class="hidden sm:inline">Keranjang</span>
                <span
                    data-testid="cart-badge"
                    class="inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-xs font-bold tabular-nums"
                    :class="totalCartItems > 0 ? 'bg-[#D97706] text-white' : 'bg-[#5D4037] text-[#EFE3D8]'"
                    x-text="totalCartItems"
                ></span>
            </button>

            <a
                href="{{ route('admin.dashboard') }}"
                title="Dashboard Admin"
                class="hidden items-center gap-1 rounded-full border border-[#E5D3C3] px-2.5 py-2 text-xs font-medium text-[#8D6E63] transition-colors hover:border-[#3E2723] hover:text-[#3E2723] md:inline-flex"
            >
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" />
                    <path d="m9 12 2 2 4-4" />
                </svg>
                <span>Admin</span>
            </a>

            <button
                type="button"
                @click="mobileMenuOpen = !mobileMenuOpen"
                :aria-expanded="mobileMenuOpen"
                aria-label="Toggle menu navigasi"
                class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-[#E5D3C3] bg-[#F7EFE9] text-[#3E2723] lg:hidden"
            >
                <svg x-show="!mobileMenuOpen" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="4" x2="20" y1="12" y2="12" /><line x1="4" x2="20" y1="6" y2="6" /><line x1="4" x2="20" y1="18" y2="18" />
                </svg>
                <svg x-show="mobileMenuOpen" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 6 6 18" /><path d="m6 6 12 12" />
                </svg>
            </button>
        </div>
    </div>

    <nav x-show="mobileMenuOpen" x-cloak aria-label="Navigasi seluler" class="border-t border-[#E5D3C3] bg-[#FDF8F5] px-4 py-3 lg:hidden">
        <div class="flex flex-col gap-1">
            <a href="#beranda" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-semibold text-[#3E2723] hover:bg-[#F7EFE9]">Beranda</a>
            <a href="#bundling" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-semibold text-[#3E2723] hover:bg-[#F7EFE9]">Paket Hemat</a>
            <a href="#katalog" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-semibold text-[#3E2723] hover:bg-[#F7EFE9]">Katalog</a>
            <a href="#testimoni" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-semibold text-[#3E2723] hover:bg-[#F7EFE9]">Testimoni</a>
            <a href="#faq" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-semibold text-[#3E2723] hover:bg-[#F7EFE9]">FAQ</a>
            <a href="{{ route('admin.dashboard') }}" class="mt-1 flex items-center gap-2 rounded-xl border border-[#E5D3C3] bg-[#F7EFE9] px-3 py-2 text-sm font-semibold text-[#5D4037]">
                <span>Masuk Dashboard Admin</span>
            </a>
        </div>
    </nav>
</header>
