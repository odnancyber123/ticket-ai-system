@extends('layouts.app')

@section('title', $ticket->ticket_code . ' — TicketAI')

@section('content')
@php
    $isPendingAi = $ticket->status === \App\Enums\TicketStatus::PENDING_AI;
    $probPercent = $ticket->negative_probability !== null ? round($ticket->negative_probability * 100, 1) : 0;
    $latestAnalysis = $ticket->latestAnalysis;
@endphp

<div class="space-y-6">
    <div>
        <a href="{{ route('tickets.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-neutral-500 hover:text-neutral-900 transition">
            <x-icon name="arrow-left" class="w-3.5 h-3.5" />
            <span>Kembali ke daftar tiket</span>
        </a>

        <div class="mt-3 flex flex-wrap items-center gap-2">
            <span class="font-mono text-xs font-semibold text-neutral-600 tabular-nums">{{ $ticket->ticket_code }}</span>
            <x-badge :variantClass="$ticket->priority->badgeClass()" :dotClass="$ticket->priority->dotClass()">
                Prioritas: {{ $ticket->priority->label() }}
            </x-badge>
            <x-badge :variantClass="$ticket->status->badgeClass()" :dotClass="$ticket->status->dotClass()">
                {{ $ticket->status->label() }}
            </x-badge>
            <x-badge :variantClass="$ticket->category->badgeClass()">
                {{ $ticket->category->label() }}
            </x-badge>
            @if ($ticket->is_manually_overridden)
                <x-badge variantClass="bg-neutral-900 text-white border-neutral-900">
                    Manual Override
                </x-badge>
            @endif
            @if ($ticket->needs_ai_recheck)
                <x-badge variantClass="bg-amber-50/70 text-amber-800 border-amber-200/80">
                    Fallback (Perlu Re-Analyze)
                </x-badge>
            @endif
        </div>

        <h1 class="mt-2.5 text-xl font-semibold tracking-tight text-neutral-900">{{ $ticket->subject }}</h1>
        <p class="mt-1 text-xs text-neutral-500 tabular-nums">
            Dikirim oleh <span class="font-medium text-neutral-700">{{ $ticket->user?->name }}</span>
            ({{ $ticket->user?->email }}) &middot; {{ $ticket->created_at?->format('d M Y, H:i') }}
        </p>
    </div>

    @if ($isPendingAi)
        <div id="pending-ai-banner"
             class="rounded-xl border border-neutral-200 bg-white p-4 flex items-center gap-3 shadow-[0_1px_2px_rgba(0,0,0,0.03)]"
             data-snapshot-url="{{ route('tickets.status-snapshot', $ticket) }}"
             data-poll-interval="{{ $pollIntervalMs }}"
             data-poll-max="{{ $pollMaxAttempts }}">
            <x-icon name="loader" class="w-4 h-4 text-neutral-700 animate-spin shrink-0" />
            <div class="text-sm text-neutral-800">
                <p class="font-medium">AI sedang menganalisis sentimen dan urgensi tiket ini</p>
                <p id="pending-ai-subtext" class="text-xs text-neutral-500 mt-0.5">
                    Halaman akan diperbarui secara otomatis segera setelah klasifikasi selesai.
                </p>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <section class="bg-white border border-neutral-200 rounded-xl shadow-[0_1px_2px_rgba(0,0,0,0.03)] p-5 sm:p-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-neutral-500 mb-3">Isi Keluhan / Ulasan</h2>
                <div class="text-sm leading-relaxed text-neutral-800 whitespace-pre-line break-words">{{ $ticket->message }}</div>
            </section>

            <section class="bg-white border border-neutral-200 rounded-xl shadow-[0_1px_2px_rgba(0,0,0,0.03)] p-5 sm:p-6 space-y-5">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div class="flex items-center gap-2">
                        <x-icon name="cpu" class="w-4 h-4 text-neutral-500" />
                        <h2 class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Hasil Analisis AI &amp; Explainability</h2>
                    </div>
                    @if ($latestAnalysis)
                        <x-badge :variantClass="$latestAnalysis->source->badgeClass()">
                            {{ $latestAnalysis->source->label() }}
                        </x-badge>
                    @endif
                </div>

                @if ($ticket->sentiment !== null)
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="rounded-lg bg-neutral-50 border border-neutral-200/80 p-3.5">
                            <p class="text-[11px] font-medium uppercase tracking-wider text-neutral-500">Sentimen</p>
                            <div class="mt-2">
                                <x-badge :variantClass="$ticket->sentiment->badgeClass()" :dotClass="$ticket->sentiment->dotClass()">
                                    {{ $ticket->sentiment->label() }}
                                </x-badge>
                            </div>
                        </div>

                        <div class="rounded-lg bg-neutral-50 border border-neutral-200/80 p-3.5 sm:col-span-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-neutral-500 font-medium">Probabilitas Negatif</span>
                                <span class="font-mono font-semibold text-neutral-900 tabular-nums">{{ number_format($probPercent, 1) }}%</span>
                            </div>
                            <div class="mt-2.5 w-full bg-neutral-200 rounded-full h-1.5 overflow-hidden">
                                <div class="h-1.5 rounded-full {{ $probPercent >= 85 ? 'bg-red-600' : ($probPercent >= 65 ? 'bg-amber-600' : ($probPercent >= 40 ? 'bg-neutral-600' : 'bg-emerald-600')) }}"
                                     style="width: {{ min(100, max(0, $probPercent)) }}%"></div>
                            </div>
                            <p class="mt-2 text-[11px] text-neutral-500 tabular-nums">
                                Model: <span class="font-mono text-neutral-700">{{ $latestAnalysis?->model_version ?? '-' }}</span>
                                &middot; Latency: <span class="font-mono text-neutral-700">{{ $latestAnalysis?->latency_ms ?? 0 }} ms</span>
                            </p>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center gap-1.5 text-xs font-medium text-neutral-600 mb-2">
                            <x-icon name="tag" class="w-3.5 h-3.5 text-neutral-400" />
                            <span>Kata Kunci Pemicu Urgensi</span>
                        </div>
                        @if ($latestAnalysis && count($latestAnalysis->urgency_keywords) > 0)
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($latestAnalysis->urgency_keywords as $keyword)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-mono bg-neutral-100 text-neutral-800 border border-neutral-200">
                                        {{ $keyword }}
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <p class="text-xs text-neutral-500">Tidak ada kata kunci negatif dominan yang terdeteksi.</p>
                        @endif
                    </div>
                @else
                    <p class="text-sm text-neutral-500">Analisis AI belum selesai diproses.</p>
                @endif
            </section>

            <section class="bg-white border border-neutral-200 rounded-xl shadow-[0_1px_2px_rgba(0,0,0,0.03)] overflow-hidden">
                <div class="px-5 py-4 border-b border-neutral-200/80 flex items-center gap-2">
                    <x-icon name="history" class="w-4 h-4 text-neutral-500" />
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Riwayat Analisis (Append-Only)</h2>
                </div>
                @if ($ticket->analyses->isEmpty())
                    <p class="p-5 text-sm text-neutral-500">Belum ada riwayat analisis.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-neutral-200 text-xs">
                            <thead>
                                <tr class="bg-neutral-50/70 text-left text-[11px] font-medium text-neutral-500 uppercase tracking-wider">
                                    <th class="px-4 py-2.5">Waktu</th>
                                    <th class="px-4 py-2.5">Sumber</th>
                                    <th class="px-4 py-2.5">Prioritas</th>
                                    <th class="px-4 py-2.5">Prob. Negatif</th>
                                    <th class="px-4 py-2.5">Model / Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200/80">
                                @foreach ($ticket->analyses as $analysis)
                                    <tr>
                                        <td class="px-4 py-2.5 whitespace-nowrap text-neutral-500 tabular-nums">{{ $analysis->created_at?->format('d M Y, H:i:s') }}</td>
                                        <td class="px-4 py-2.5 whitespace-nowrap">
                                            <x-badge :variantClass="$analysis->source->badgeClass()">
                                                {{ $analysis->source->label() }}
                                            </x-badge>
                                        </td>
                                        <td class="px-4 py-2.5 whitespace-nowrap">
                                            <x-badge :variantClass="$analysis->assigned_priority->badgeClass()" :dotClass="$analysis->assigned_priority->dotClass()">
                                                {{ $analysis->assigned_priority->label() }}
                                            </x-badge>
                                        </td>
                                        <td class="px-4 py-2.5 font-mono text-neutral-800 tabular-nums">{{ number_format($analysis->negative_probability * 100, 1) }}%</td>
                                        <td class="px-4 py-2.5 text-neutral-600">
                                            <div class="font-mono text-[11px] text-neutral-500">{{ $analysis->model_version }}</div>
                                            @if ($analysis->notes)
                                                <div class="mt-0.5 text-neutral-700">{{ $analysis->notes }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <div class="space-y-6">
            @if (auth()->user()->isStaff())
                <section class="bg-white border border-neutral-200 rounded-xl shadow-[0_1px_2px_rgba(0,0,0,0.03)] p-5 space-y-4">
                    <div class="flex items-center gap-2">
                        <x-icon name="check-circle" class="w-4 h-4 text-neutral-500" />
                        <h2 class="text-xs font-semibold uppercase tracking-wider text-neutral-700">Perbarui Status</h2>
                    </div>

                    <form method="POST" action="{{ route('tickets.update-status', $ticket) }}" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="lock_version" value="{{ $ticket->lock_version }}">

                        <div>
                            <label for="status_update" class="block text-xs font-medium text-neutral-700 mb-1">Status Berikutnya</label>
                            <select id="status_update" name="status" required
                                    class="w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 focus:outline-none">
                                @foreach ($allowedStatuses as $nextStatus)
                                    <option value="{{ $nextStatus->value }}">{{ $nextStatus->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="status_reason" class="block text-xs font-medium text-neutral-700 mb-1">Catatan (Opsional)</label>
                            <input id="status_reason" name="reason" type="text" maxlength="255" placeholder="Contoh: Ditindaklanjuti tim finance"
                                   class="w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 focus:outline-none">
                        </div>

                        <button type="submit"
                                class="w-full py-2 px-4 rounded-md border border-neutral-300 bg-white hover:bg-neutral-50 text-neutral-900 text-xs font-semibold transition cursor-pointer">
                            Simpan Status
                        </button>
                    </form>
                </section>

                <section class="bg-white border border-neutral-200 rounded-xl shadow-[0_1px_2px_rgba(0,0,0,0.03)] p-5 space-y-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <x-icon name="sliders" class="w-4 h-4 text-neutral-700" />
                            <h2 class="text-xs font-semibold uppercase tracking-wider text-neutral-900">Manual Override</h2>
                        </div>
                        <p class="text-xs text-neutral-500 mt-1">
                            Mengunci prioritas manual agar tidak ditimpa oleh job AI yang terlambat.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('tickets.override', $ticket) }}" class="space-y-3">
                        @csrf
                        <input type="hidden" name="lock_version" value="{{ $ticket->lock_version }}">

                        <div>
                            <label for="override_priority" class="block text-xs font-medium text-neutral-700 mb-1">Prioritas Baru</label>
                            <select id="override_priority" name="priority" required
                                    class="w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 focus:outline-none">
                                @foreach ($priorities as $priority)
                                    <option value="{{ $priority->value }}" @selected($ticket->priority === $priority)>
                                        {{ $priority->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="override_status" class="block text-xs font-medium text-neutral-700 mb-1">Ubah Status (Opsional)</label>
                            <select id="override_status" name="status"
                                    class="w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 focus:outline-none">
                                <option value="">Pertahankan ({{ $ticket->status->label() }})</option>
                                @foreach ($allowedStatuses as $nextStatus)
                                    <option value="{{ $nextStatus->value }}">{{ $nextStatus->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="override_reason" class="block text-xs font-medium text-neutral-700 mb-1">Alasan Override (Wajib)</label>
                            <textarea id="override_reason" name="override_reason" rows="3" required minlength="5" maxlength="255"
                                      placeholder="Jelaskan alasan penyesuaian prioritas..."
                                      class="w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 focus:outline-none">{{ old('override_reason') }}</textarea>
                        </div>

                        <button type="submit"
                                class="w-full py-2 px-4 rounded-md bg-neutral-900 hover:bg-neutral-800 text-white text-xs font-semibold transition cursor-pointer">
                            Terapkan Manual Override
                        </button>
                    </form>
                </section>
            @endif

            <section class="bg-white border border-neutral-200 rounded-xl shadow-[0_1px_2px_rgba(0,0,0,0.03)] p-5">
                <div class="flex items-center gap-2 mb-4">
                    <x-icon name="shield" class="w-4 h-4 text-neutral-500" />
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Audit Trail</h2>
                </div>
                <ol class="relative border-l border-neutral-200 ml-1.5 space-y-4">
                    @foreach ($ticket->auditLogs as $log)
                        <li class="pl-4">
                            <span class="absolute -left-[5px] mt-1.5 w-2 h-2 rounded-full bg-neutral-400 ring-4 ring-white"></span>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-semibold uppercase tracking-wide text-neutral-800">{{ str_replace('_', ' ', $log->action) }}</span>
                                <span class="text-[11px] font-mono text-neutral-400 tabular-nums">{{ $log->created_at?->format('d M, H:i:s') }}</span>
                            </div>
                            <p class="text-xs text-neutral-600 mt-0.5">{{ $log->reason ?? '-' }}</p>
                            <p class="text-[11px] text-neutral-400 mt-0.5">
                                {{ $log->actor?->name ?? 'Sistem / AI Engine' }}
                            </p>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if ($isPendingAi)
<script>
    (function () {
        var banner = document.getElementById('pending-ai-banner');
        if (!banner) return;

        var url = banner.getAttribute('data-snapshot-url');
        var intervalMs = parseInt(banner.getAttribute('data-poll-interval') || '2000', 10);
        var maxAttempts = parseInt(banner.getAttribute('data-poll-max') || '15', 10);
        var subtext = document.getElementById('pending-ai-subtext');
        var attempts = 0;

        var timer = setInterval(function () {
            attempts += 1;
            if (attempts > maxAttempts) {
                clearInterval(timer);
                if (subtext) {
                    subtext.textContent = 'Analisis membutuhkan waktu lebih lama. Muat ulang halaman beberapa saat lagi.';
                }
                return;
            }

            fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (resp) {
                    if (!resp.ok) throw new Error('HTTP ' + resp.status);
                    return resp.json();
                })
                .then(function (data) {
                    if (data && data.is_pending_ai === false) {
                        clearInterval(timer);
                        window.location.reload();
                    }
                })
                .catch(function () {
                    // Keep polling until maxAttempts
                });
        }, intervalMs);
    })();
</script>
@endif
@endpush
