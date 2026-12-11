<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sesi Kedaluwarsa (419) • Kueku Dapur Ibu</title>
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="flex min-h-[100dvh] items-center justify-center bg-[#FDF8F5] px-4 py-12 font-sans text-[#3E2723] antialiased">
    <div class="w-full max-w-md rounded-3xl border border-[#E5D3C3] bg-white p-7 text-center shadow-xl sm:p-8">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-[#FEF3C7] text-2xl font-extrabold text-[#B45309]">
            419
        </div>
        <h1 class="mt-5 font-serif text-2xl font-bold text-[#3E2723] sm:text-3xl">Sesi Halaman Kedaluwarsa</h1>
        <p class="mt-2.5 text-sm leading-relaxed text-[#5D4037]">
            Halaman dibiarkan terbuka terlalu lama sehingga token keamanan (CSRF) perlu diperbarui. Silakan muat ulang halaman sebelum melanjutkan pesanan Anda.
        </p>
        <div class="mt-6 flex flex-col gap-2.5 sm:flex-row sm:justify-center">
            <button type="button" onclick="window.location.reload()" class="inline-flex min-h-[44px] items-center justify-center rounded-full bg-[#D97706] px-6 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-[#B45309]">
                Muat Ulang Halaman
            </button>
            <a href="{{ url('/') }}" class="inline-flex min-h-[44px] items-center justify-center rounded-full border border-[#E5D3C3] bg-[#FDF8F5] px-5 py-2.5 text-sm font-bold text-[#3E2723] hover:bg-[#F7EFE9]">
                Kembali ke Beranda
            </a>
        </div>
    </div>
</body>
</html>
