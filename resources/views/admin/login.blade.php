@extends('layouts.app')

@section('title', 'Login Admin • Kueku Dapur Ibu')

@section('content')
<div class="flex min-h-screen flex-col items-center justify-center bg-[#FDF8F5] px-4 py-12" x-data="{ email: '{{ old('email', '') }}', password: '' }">
    <div class="w-full max-w-md overflow-hidden rounded-3xl border border-[#E5D3C3] bg-white shadow-xl">
        <div class="bg-gradient-to-r from-[#3E2723] to-[#5D4037] px-6 py-6 text-[#FDF8F5]">
            <a href="{{ route('storefront') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#F59E0B] hover:underline">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7" /><path d="M19 12H5" /></svg>
                <span>Kembali ke Toko Kueku</span>
            </a>

            <div class="mt-4 flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#D97706] text-white">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2" /><path d="M7 11V7a5 5 0 0 1 10 0v4" /></svg>
                </span>
                <div>
                    <h1 class="font-display text-2xl font-bold">Dashboard Admin Kueku</h1>
                    <p class="text-xs text-[#EFE3D8]">Masuk untuk kelola pesanan, slot harian, menu &amp; laporan</p>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.login.submit') }}" class="space-y-4 p-6">
            @csrf

            <div>
                <label for="admin-email" class="mb-1 block text-xs font-bold text-[#3E2723]">Email Admin</label>
                <input
                    id="admin-email"
                    name="email"
                    type="email"
                    required
                    x-model="email"
                    placeholder="admin@kueku.id"
                    class="w-full rounded-xl border border-[#E5D3C3] bg-[#FDF8F5] px-3.5 py-2.5 text-sm text-[#3E2723] focus:border-[#D97706] focus:outline-none"
                >
            </div>

            <div>
                <label for="admin-password" class="mb-1 block text-xs font-bold text-[#3E2723]">Kata Sandi</label>
                <input
                    id="admin-password"
                    name="password"
                    type="password"
                    required
                    x-model="password"
                    placeholder="••••••••"
                    class="w-full rounded-xl border border-[#E5D3C3] bg-[#FDF8F5] px-3.5 py-2.5 text-sm text-[#3E2723] focus:border-[#D97706] focus:outline-none"
                >
            </div>

            <label class="flex items-center gap-2 text-xs font-semibold text-[#5D4037]">
                <input type="checkbox" name="remember" class="h-4 w-4 rounded border-[#E5D3C3] text-[#D97706] focus:ring-[#D97706]">
                <span>Ingat sesi login saya</span>
            </label>

            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs font-semibold text-red-800">
                    {{ $errors->first() }}
                </div>
            @endif

            <button
                type="submit"
                class="w-full rounded-full bg-[#D97706] py-3 text-sm font-bold text-white shadow-md transition-colors hover:bg-[#B45309]"
            >Masuk Dashboard Admin</button>

            <div class="rounded-2xl border border-[#E5D3C3] bg-[#F7EFE9] p-3.5 text-xs text-[#5D4037]">
                <p class="font-bold text-[#3E2723]">Akun Pengelola Default:</p>
                <p class="mt-0.5 font-mono">admin@kueku.id / admin123</p>
                <button
                    type="button"
                    @click="email = 'admin@kueku.id'; password = 'admin123'"
                    class="mt-2 rounded-full bg-[#3E2723] px-3 py-1 text-[11px] font-bold text-white hover:bg-[#D97706]"
                >Isi Otomatis Akun Demo</button>
            </div>
        </form>
    </div>
</div>
@endsection
