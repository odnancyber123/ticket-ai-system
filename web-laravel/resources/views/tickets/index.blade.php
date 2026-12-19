@extends('layouts.app')

@section('title', (auth()->user()->isStaff() ? 'Antrean Tiket' : 'Tiket Saya') . ' — TicketAI')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-neutral-900">
                {{ auth()->user()->isStaff() ? 'Antrean Prioritas Tiket' : 'Daftar Tiket Saya' }}
            </h1>
            <p class="text-sm text-neutral-500 mt-1">Filter, cari, dan kelola tiket berdasarkan tingkat urgensi dan status.</p>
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

    @include('tickets._table', ['actionRoute' => route('tickets.index')])
</div>
@endsection
