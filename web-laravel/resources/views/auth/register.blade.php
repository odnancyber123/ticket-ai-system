@extends('layouts.app')

@section('title', 'Daftar Akun — TicketAI')

@section('content')
<div class="w-full max-w-sm mx-auto">
    <div class="mb-7 text-center">
        <div class="inline-flex items-center justify-center w-10 h-10 rounded-lg bg-neutral-900 text-white mb-4">
            <x-icon name="layers" class="w-5 h-5" />
        </div>
        <h1 class="text-xl font-semibold tracking-tight text-neutral-900">Buat Akun Customer</h1>
        <p class="text-sm text-neutral-500 mt-1">Kirim dan pantau progres tiket layanan Anda</p>
    </div>

    <div class="bg-white border border-neutral-200 rounded-xl shadow-[0_1px_2px_rgba(0,0,0,0.03)] p-6">
        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf

            <div>
                <label for="name" class="block text-xs font-medium text-neutral-700 mb-1.5">Nama Lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus
                       class="w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 focus:outline-none">
                @error('name')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-xs font-medium text-neutral-700 mb-1.5">Alamat Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required
                       class="w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 focus:outline-none">
                @error('email')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-medium text-neutral-700 mb-1.5">Kata Sandi</label>
                <input id="password" name="password" type="password" required
                       class="w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 focus:outline-none">
                @error('password')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-medium text-neutral-700 mb-1.5">Konfirmasi Kata Sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required
                       class="w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 focus:outline-none">
            </div>

            <button type="submit"
                    class="w-full py-2 px-4 rounded-md bg-neutral-900 hover:bg-neutral-800 text-white text-sm font-medium transition cursor-pointer">
                Daftar Sekarang
            </button>
        </form>

        <p class="mt-5 text-center text-xs text-neutral-500">
            Sudah memiliki akun?
            <a href="{{ route('login') }}" class="font-medium text-neutral-900 hover:underline">Masuk di sini</a>
        </p>
    </div>
</div>
@endsection
