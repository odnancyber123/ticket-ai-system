@extends('layouts.app')

@section('title', 'Masuk — TicketAI')

@section('content')
<div class="w-full max-w-sm mx-auto">
    <div class="mb-7 text-center">
        <div class="inline-flex items-center justify-center w-10 h-10 rounded-lg bg-neutral-900 text-white mb-4">
            <x-icon name="layers" class="w-5 h-5" />
        </div>
        <h1 class="text-xl font-semibold tracking-tight text-neutral-900">Masuk ke TicketAI</h1>
        <p class="text-sm text-neutral-500 mt-1">Manajemen prioritas tiket &amp; deteksi sentimen otomatis</p>
    </div>

    <div class="bg-white border border-neutral-200 rounded-xl shadow-[0_1px_2px_rgba(0,0,0,0.03)] p-6">
        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-xs font-medium text-neutral-700 mb-1.5">Alamat Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                       placeholder="nama@perusahaan.com"
                       class="w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 focus:outline-none">
                @error('email')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-medium text-neutral-700 mb-1.5">Kata Sandi</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 focus:outline-none">
                @error('password')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between pt-0.5">
                <label class="inline-flex items-center gap-2 text-xs text-neutral-600 cursor-pointer">
                    <input type="checkbox" name="remember" value="1" class="rounded border-neutral-300 text-neutral-900 focus:ring-neutral-900">
                    <span>Ingat sesi saya</span>
                </label>
            </div>

            <button type="submit"
                    class="w-full py-2 px-4 rounded-md bg-neutral-900 hover:bg-neutral-800 text-white text-sm font-medium transition cursor-pointer">
                Masuk
            </button>
        </form>

        <p class="mt-5 text-center text-xs text-neutral-500">
            Belum memiliki akun?
            <a href="{{ route('register') }}" class="font-medium text-neutral-900 hover:underline">Daftar sebagai Customer</a>
        </p>

        @if (app()->isLocal())
            <div class="mt-5 pt-4 border-t border-neutral-200/80 text-[11px] text-neutral-500 space-y-1.5">
                <p class="font-medium text-neutral-700">Akun Demo Lokal (Password: <code class="font-mono text-neutral-800">Password123!</code>)</p>
                <div class="grid grid-cols-1 gap-1 font-mono text-neutral-600">
                    <div>Admin &nbsp;&nbsp;&nbsp;: admin@ticketai.test</div>
                    <div>CS Agent : agent@ticketai.test</div>
                    <div>Customer : customer@ticketai.test</div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
