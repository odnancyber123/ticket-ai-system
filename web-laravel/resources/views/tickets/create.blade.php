@extends('layouts.app')

@section('title', 'Buat Tiket Baru — TicketAI')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div>
        <a href="{{ route('tickets.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-neutral-500 hover:text-neutral-900 transition">
            <x-icon name="arrow-left" class="w-3.5 h-3.5" />
            <span>Kembali ke daftar tiket</span>
        </a>
        <h1 class="mt-3 text-xl font-semibold tracking-tight text-neutral-900">Kirim Keluhan atau Ulasan Baru</h1>
        <p class="text-sm text-neutral-500 mt-1">
            Sistem AI akan menganalisis sentimen dan urgensi keluhan Anda secara otomatis agar kasus kritis diprioritaskan.
        </p>
    </div>

    <div class="bg-white border border-neutral-200 rounded-xl shadow-[0_1px_2px_rgba(0,0,0,0.03)] p-6">
        <form id="create-ticket-form" method="POST" action="{{ route('tickets.store') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

            <div>
                <label for="category" class="block text-xs font-medium text-neutral-700 mb-1.5">Kategori Keluhan</label>
                <select id="category" name="category" required
                        class="w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 focus:outline-none">
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->value }}" @selected(old('category') === $category->value)>
                            {{ $category->label() }}
                        </option>
                    @endforeach
                </select>
                @error('category')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="subject" class="block text-xs font-medium text-neutral-700">Judul / Subjek Tiket</label>
                    <span id="subject-count" class="text-[11px] font-mono text-neutral-400 tabular-nums">0 / 150</span>
                </div>
                <input id="subject" name="subject" type="text" value="{{ old('subject') }}" required minlength="5" maxlength="150"
                       placeholder="Contoh: Saldo terpotong dua kali saat checkout VA"
                       class="w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 focus:outline-none">
                @error('subject')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="message" class="block text-xs font-medium text-neutral-700">Detail Keluhan / Ulasan</label>
                    <span id="message-count" class="text-[11px] font-mono text-neutral-400 tabular-nums">0 / 5000</span>
                </div>
                <textarea id="message" name="message" rows="6" required minlength="10" maxlength="5000"
                          placeholder="Jelaskan kronologi kendala atau ulasan Anda secara jelas..."
                          class="w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 focus:outline-none">{{ old('message') }}</textarea>
                @error('message')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-3 border-t border-neutral-200/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <p class="inline-flex items-center gap-1.5 text-xs text-neutral-500">
                    <x-icon name="lock" class="w-3.5 h-3.5 text-neutral-400 shrink-0" />
                    <span>Dilindungi idempotency key untuk mencegah pengiriman ganda.</span>
                </p>
                <button id="submit-ticket-btn" type="submit"
                        class="inline-flex justify-center items-center gap-2 px-4 py-2 rounded-md bg-neutral-900 hover:bg-neutral-800 disabled:opacity-60 disabled:cursor-not-allowed text-white text-sm font-medium transition cursor-pointer">
                    <x-icon name="send" class="w-3.5 h-3.5" />
                    <span>Kirim Tiket</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var form = document.getElementById('create-ticket-form');
        var btn = document.getElementById('submit-ticket-btn');
        var subject = document.getElementById('subject');
        var subjectCount = document.getElementById('subject-count');
        var message = document.getElementById('message');
        var messageCount = document.getElementById('message-count');

        function updateCounts() {
            if (subject && subjectCount) {
                subjectCount.textContent = subject.value.length + ' / 150';
            }
            if (message && messageCount) {
                messageCount.textContent = message.value.length + ' / 5000';
            }
        }

        if (subject) subject.addEventListener('input', updateCounts);
        if (message) message.addEventListener('input', updateCounts);
        updateCounts();

        if (form && btn) {
            form.addEventListener('submit', function () {
                btn.disabled = true;
                btn.textContent = 'Mengirim...';
            });
        }
    })();
</script>
@endpush
