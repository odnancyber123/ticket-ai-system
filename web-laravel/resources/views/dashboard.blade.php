@extends('layouts.app')

@section('title', 'Dashboard — TicketAI')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-neutral-900">
                {{ auth()->user()->isStaff() ? 'Dashboard Prioritas CS & AI' : 'Dashboard Tiket Saya' }}
            </h1>
            <p class="text-sm text-neutral-500 mt-1">
                {{ auth()->user()->isStaff()
                    ? 'Antrean terurut otomatis berdasarkan tingkat urgensi AI tertinggi lalu waktu masuk terlama.'
                    : 'Pantau progres dan hasil klasifikasi otomatis untuk setiap keluhan Anda.' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if (auth()->user()->isStaff())
                <a href="{{ route('tickets.export', request()->query()) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-md border border-neutral-300 bg-white hover:bg-neutral-50 text-neutral-700 text-xs font-medium transition">
                    <x-icon name="download" class="w-3.5 h-3.5 text-neutral-500" />
                    <span>Ekspor CSV</span>
                </a>
            @endif
            <a href="{{ route('tickets.create') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-md bg-neutral-900 hover:bg-neutral-800 text-white text-xs font-medium transition">
                <x-icon name="plus" class="w-3.5 h-3.5" />
                <span>Buat Tiket Baru</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <div class="bg-white border border-neutral-200 rounded-xl p-4 shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-neutral-500">Total Tiket</span>
                <x-icon name="inbox" class="w-4 h-4 text-neutral-400" />
            </div>
            <p class="mt-2.5 text-2xl font-semibold tracking-tight text-neutral-900 tabular-nums">{{ number_format($metrics['total_tickets']) }}</p>
            <p class="mt-1 text-xs text-neutral-500 tabular-nums">{{ number_format($metrics['resolved_count']) }} selesai</p>
        </div>

        <div class="bg-white border border-neutral-200 rounded-xl p-4 shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-neutral-500">Critical / Escalated</span>
                <x-icon name="alert-triangle" class="w-4 h-4 text-red-600" />
            </div>
            <p class="mt-2.5 text-2xl font-semibold tracking-tight text-red-700 tabular-nums">{{ number_format($metrics['critical_escalated']) }}</p>
            <p class="mt-1 text-xs text-neutral-500">Perlu penanganan segera</p>
        </div>

        <div class="bg-white border border-neutral-200 rounded-xl p-4 shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-neutral-500">Pending AI</span>
                <x-icon name="clock" class="w-4 h-4 text-neutral-400" />
            </div>
            <p class="mt-2.5 text-2xl font-semibold tracking-tight text-neutral-900 tabular-nums">{{ number_format($metrics['pending_ai']) }}</p>
            <p class="mt-1 text-xs text-neutral-500">Dalam antrean klasifikasi</p>
        </div>

        <div class="bg-white border border-neutral-200 rounded-xl p-4 shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-neutral-500">Rata-rata Prob. Negatif</span>
                <x-icon name="gauge" class="w-4 h-4 text-neutral-400" />
            </div>
            <p class="mt-2.5 text-2xl font-semibold tracking-tight text-neutral-900 tabular-nums">{{ number_format($metrics['avg_negative_probability'] * 100, 1) }}%</p>
            <p class="mt-1 text-xs text-neutral-500">Indeks sentimen aktif</p>
        </div>

        <div class="bg-white border border-neutral-200 rounded-xl p-4 shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-neutral-500">Tiket Fallback</span>
                <x-icon name="shield" class="w-4 h-4 text-amber-600" />
            </div>
            <p class="mt-2.5 text-2xl font-semibold tracking-tight text-neutral-900 tabular-nums">{{ number_format($metrics['fallback_count']) }}</p>
            <p class="mt-1 text-xs text-neutral-500">Menunggu re-analyze AI</p>
        </div>
    </div>

    @include('tickets._table', ['actionRoute' => route('dashboard')])
</div>
@endsection
