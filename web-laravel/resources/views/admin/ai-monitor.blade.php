@extends('layouts.app')

@section('title', 'AI Performance & Monitoring — TicketAI')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-neutral-900">AI Performance &amp; Monitoring</h1>
            <p class="text-sm text-neutral-500 mt-1">Status layanan FastAPI, evaluasi model Scikit-Learn, dan kontrol re-analyze tiket fallback.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('admin.ai-monitor.reanalyze') }}">
                @csrf
                <button type="submit"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-md bg-neutral-900 hover:bg-neutral-800 text-white text-xs font-medium transition cursor-pointer">
                    <x-icon name="refresh-cw" class="w-3.5 h-3.5" />
                    <span>Re-Analyze Fallback ({{ $systemMetrics['fallback_count'] }})</span>
                </button>
            </form>

            <form method="POST" action="{{ route('admin.ai-monitor.reload') }}">
                @csrf
                <button type="submit"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-md border border-neutral-300 bg-white hover:bg-neutral-50 text-neutral-700 text-xs font-medium transition cursor-pointer">
                    <x-icon name="server" class="w-3.5 h-3.5 text-neutral-500" />
                    <span>Reload Model AI</span>
                </button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white border border-neutral-200 rounded-xl p-4 shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-neutral-500">Status AI Service</span>
                <x-icon name="server" class="w-4 h-4 text-neutral-400" />
            </div>
            <div class="mt-2.5">
                @if ($health['online'] && $health['model_loaded'])
                    <x-badge variantClass="bg-white text-emerald-700 border-neutral-200 font-medium" dotClass="bg-emerald-600">
                        Online &amp; Ready
                    </x-badge>
                @else
                    <x-badge variantClass="bg-red-50/70 text-red-700 border-red-200/80 font-medium" dotClass="bg-red-600">
                        Offline / Degraded
                    </x-badge>
                @endif
            </div>
            <p class="mt-2 text-xs text-neutral-500">Versi: <span class="font-mono text-neutral-700">{{ $health['model_version'] ?? 'Tidak tersedia' }}</span></p>
        </div>

        <div class="bg-white border border-neutral-200 rounded-xl p-4 shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-neutral-500">Tiket Fallback</span>
                <x-icon name="shield" class="w-4 h-4 text-amber-600" />
            </div>
            <p class="mt-2.5 text-2xl font-semibold tracking-tight text-neutral-900 tabular-nums">{{ number_format($systemMetrics['fallback_count']) }}</p>
            <p class="mt-1 text-xs text-neutral-500 tabular-nums">Dari {{ number_format($systemMetrics['total_tickets']) }} total tiket</p>
        </div>

        <div class="bg-white border border-neutral-200 rounded-xl p-4 shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-neutral-500">Threshold Prioritas</span>
                <x-icon name="sliders" class="w-4 h-4 text-neutral-400" />
            </div>
            <div class="mt-2.5 text-xs space-y-1 font-mono text-neutral-700 tabular-nums">
                <div class="flex justify-between"><span>Critical</span><span>&ge; {{ number_format((float) $thresholds['critical'], 2) }}</span></div>
                <div class="flex justify-between"><span>High</span><span>&ge; {{ number_format((float) $thresholds['high'], 2) }}</span></div>
                <div class="flex justify-between"><span>Medium</span><span>&ge; {{ number_format((float) $thresholds['medium'], 2) }}</span></div>
            </div>
        </div>

        <div class="bg-white border border-neutral-200 rounded-xl p-4 shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-neutral-500">Prediction Cache</span>
                <x-icon name="database" class="w-4 h-4 text-neutral-400" />
            </div>
            <p class="mt-2.5 text-lg font-semibold text-neutral-900">{{ $cacheConfig['enabled'] ? 'Aktif' : 'Nonaktif' }}</p>
            <p class="mt-1 text-xs text-neutral-500 tabular-nums">TTL: {{ $cacheConfig['ttl'] }} detik</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white border border-neutral-200 rounded-xl shadow-[0_1px_2px_rgba(0,0,0,0.03)] p-5 sm:p-6">
            <div class="flex items-center gap-2 mb-4">
                <x-icon name="activity" class="w-4 h-4 text-neutral-500" />
                <h2 class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Metrik Evaluasi Model (Scikit-Learn)</h2>
            </div>

            @if ($modelMetrics)
                <div class="grid grid-cols-2 gap-3 mb-5">
                    <div class="rounded-lg bg-neutral-50 border border-neutral-200/80 p-4">
                        <p class="text-xs text-neutral-500">Accuracy</p>
                        <p class="mt-1.5 text-2xl font-semibold text-neutral-900 tabular-nums">{{ number_format(($modelMetrics['accuracy'] ?? 0) * 100, 2) }}%</p>
                    </div>
                    <div class="rounded-lg bg-neutral-50 border border-neutral-200/80 p-4">
                        <p class="text-xs text-neutral-500">Precision (Negatif)</p>
                        <p class="mt-1.5 text-2xl font-semibold text-neutral-900 tabular-nums">{{ number_format(($modelMetrics['precision_negative'] ?? 0) * 100, 2) }}%</p>
                    </div>
                    <div class="rounded-lg bg-neutral-50 border border-neutral-200/80 p-4">
                        <p class="text-xs text-neutral-500">Recall (Negatif)</p>
                        <p class="mt-1.5 text-2xl font-semibold text-neutral-900 tabular-nums">{{ number_format(($modelMetrics['recall_negative'] ?? 0) * 100, 2) }}%</p>
                    </div>
                    <div class="rounded-lg bg-neutral-50 border border-neutral-200/80 p-4">
                        <p class="text-xs text-neutral-500">F1-Score (Negatif)</p>
                        <p class="mt-1.5 text-2xl font-semibold text-neutral-900 tabular-nums">{{ number_format(($modelMetrics['f1_negative'] ?? 0) * 100, 2) }}%</p>
                    </div>
                </div>

                <p class="text-xs text-neutral-500 tabular-nums">
                    Dataset: <strong class="text-neutral-800">{{ $modelMetrics['dataset_size'] ?? 0 }}</strong> baris
                    (Train: {{ $modelMetrics['train_size'] ?? 0 }}, Test: {{ $modelMetrics['test_size'] ?? 0 }})
                    &middot; Dilatih: <span class="font-mono text-neutral-700">{{ $modelMetrics['trained_at'] ?? '-' }}</span>
                </p>
            @else
                <div class="rounded-lg bg-neutral-50 border border-neutral-200 p-4 flex items-start gap-2.5 text-xs text-neutral-700">
                    <x-icon name="alert-triangle" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
                    <span>Metrik evaluasi model tidak dapat diambil karena layanan FastAPI sedang offline/degraded. Sistem tetap berjalan normal menggunakan Fallback Keyword Scorer.</span>
                </div>
            @endif
        </section>

        <section class="bg-white border border-neutral-200 rounded-xl shadow-[0_1px_2px_rgba(0,0,0,0.03)] p-5 sm:p-6">
            <div class="flex items-center gap-2 mb-4">
                <x-icon name="cpu" class="w-4 h-4 text-neutral-500" />
                <h2 class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Confusion Matrix (2x2)</h2>
            </div>

            @if ($modelMetrics && isset($modelMetrics['confusion_matrix']))
                @php $cm = $modelMetrics['confusion_matrix']; @endphp
                <div class="overflow-x-auto">
                    <table class="min-w-full border border-neutral-200 text-xs text-center tabular-nums">
                        <thead class="bg-neutral-50 text-[11px] font-medium text-neutral-500 uppercase tracking-wider">
                            <tr>
                                <th class="border border-neutral-200 px-3 py-2.5 text-left">Aktual \ Prediksi</th>
                                <th class="border border-neutral-200 px-3 py-2.5">Positif / Netral (0)</th>
                                <th class="border border-neutral-200 px-3 py-2.5">Negatif / Kritis (1)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="border border-neutral-200 px-3 py-2.5 text-left font-medium text-neutral-700 bg-neutral-50/70">Aktual Positif/Netral (0)</td>
                                <td class="border border-neutral-200 px-3 py-2.5 bg-white font-semibold text-neutral-900">
                                    TN: {{ $cm['tn'] }}
                                </td>
                                <td class="border border-neutral-200 px-3 py-2.5 bg-neutral-50/40 text-neutral-600">
                                    FP: {{ $cm['fp'] }}
                                </td>
                            </tr>
                            <tr>
                                <td class="border border-neutral-200 px-3 py-2.5 text-left font-medium text-neutral-700 bg-neutral-50/70">Aktual Negatif/Kritis (1)</td>
                                <td class="border border-neutral-200 px-3 py-2.5 bg-neutral-50/40 text-neutral-600">
                                    FN: {{ $cm['fn'] }}
                                </td>
                                <td class="border border-neutral-200 px-3 py-2.5 bg-white font-semibold text-neutral-900">
                                    TP: {{ $cm['tp'] }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-xs text-neutral-500">Confusion Matrix belum tersedia saat layanan AI offline.</p>
            @endif

            <div class="mt-6">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-neutral-500 mb-3">Distribusi Prioritas Tiket</h3>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    @foreach (\App\Enums\TicketPriority::cases() as $priority)
                        <div class="rounded-lg border border-neutral-200 p-3 text-center">
                            <x-badge :variantClass="$priority->badgeClass()" :dotClass="$priority->dotClass()">
                                {{ $priority->label() }}
                            </x-badge>
                            <p class="mt-2 text-lg font-semibold text-neutral-900 tabular-nums">
                                {{ $systemMetrics['priority_distribution'][$priority->value] ?? 0 }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>
</div>
@endsection
