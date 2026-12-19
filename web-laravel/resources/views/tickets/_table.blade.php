@php
    $actionRoute = $actionRoute ?? route('tickets.index');
@endphp

<div class="bg-white border border-neutral-200 rounded-xl shadow-[0_1px_2px_rgba(0,0,0,0.03)] overflow-hidden">
    <div class="p-4 border-b border-neutral-200/80 bg-neutral-50/50">
        <form method="GET" action="{{ $actionRoute }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-2.5">
            <div class="lg:col-span-2 relative">
                <label for="search" class="sr-only">Cari tiket</label>
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-neutral-400">
                    <x-icon name="search" class="w-4 h-4" />
                </span>
                <input id="search" name="search" type="text" value="{{ $filters['search'] ?? '' }}"
                       placeholder="Cari kode, subjek, atau pesan..."
                       class="w-full rounded-md border border-neutral-300 bg-white pl-9 pr-3 py-1.5 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 focus:outline-none">
            </div>

            <div>
                <label for="priority" class="sr-only">Filter Prioritas</label>
                <select id="priority" name="priority"
                        class="w-full rounded-md border border-neutral-300 bg-white px-2.5 py-1.5 text-sm text-neutral-700 focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 focus:outline-none">
                    <option value="">Semua Prioritas</option>
                    @foreach ($priorities as $priority)
                        <option value="{{ $priority->value }}" @selected(($filters['priority'] ?? '') === $priority->value)>
                            {{ $priority->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status" class="sr-only">Filter Status</label>
                <select id="status" name="status"
                        class="w-full rounded-md border border-neutral-300 bg-white px-2.5 py-1.5 text-sm text-neutral-700 focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 focus:outline-none">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="sentiment" class="sr-only">Filter Sentimen</label>
                <select id="sentiment" name="sentiment"
                        class="w-full rounded-md border border-neutral-300 bg-white px-2.5 py-1.5 text-sm text-neutral-700 focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 focus:outline-none">
                    <option value="">Semua Sentimen</option>
                    @foreach ($sentiments as $sentiment)
                        <option value="{{ $sentiment->value }}" @selected(($filters['sentiment'] ?? '') === $sentiment->value)>
                            {{ $sentiment->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="category" class="sr-only">Filter Kategori</label>
                <select id="category" name="category"
                        class="w-full rounded-md border border-neutral-300 bg-white px-2.5 py-1.5 text-sm text-neutral-700 focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 focus:outline-none">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->value }}" @selected(($filters['category'] ?? '') === $category->value)>
                            {{ $category->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-md bg-neutral-900 hover:bg-neutral-800 text-white text-sm font-medium transition cursor-pointer">
                    <x-icon name="filter" class="w-3.5 h-3.5" />
                    <span>Filter</span>
                </button>
                <a href="{{ $actionRoute }}"
                   class="px-3 py-1.5 rounded-md border border-neutral-300 bg-white hover:bg-neutral-50 text-neutral-700 text-sm font-medium transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    @if ($tickets->isEmpty())
        <div class="py-14 px-6 text-center">
            <div class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-neutral-100 text-neutral-400 mb-3">
                <x-icon name="inbox" class="w-5 h-5" />
            </div>
            <p class="text-sm font-semibold text-neutral-900">Tidak ada tiket yang cocok</p>
            <p class="text-xs text-neutral-500 mt-1">Ubah kriteria filter pencarian atau buat tiket baru.</p>
            <a href="{{ route('tickets.create') }}"
               class="inline-flex items-center gap-1.5 mt-4 px-3.5 py-2 rounded-md bg-neutral-900 hover:bg-neutral-800 text-white text-xs font-medium transition">
                <x-icon name="plus" class="w-3.5 h-3.5" />
                <span>Buat Tiket Baru</span>
            </a>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-neutral-200 text-sm">
                <thead>
                    <tr class="bg-neutral-50/70 text-left text-[11px] font-medium uppercase tracking-wider text-neutral-500">
                        <th class="px-4 py-3">Tiket</th>
                        @if (auth()->user()->isStaff())
                            <th class="px-4 py-3">Pelanggan</th>
                        @endif
                        <th class="px-4 py-3">Prioritas</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Analisis AI</th>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200/80 bg-white">
                    @foreach ($tickets as $ticket)
                        <tr class="hover:bg-neutral-50/70 transition">
                            <td class="px-4 py-3.5 max-w-xs sm:max-w-sm">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-mono text-[11px] font-medium text-neutral-500 tabular-nums">{{ $ticket->ticket_code }}</span>
                                    <span class="text-[11px] text-neutral-500">&middot; {{ $ticket->category->label() }}</span>
                                    @if ($ticket->needs_ai_recheck)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-amber-50 text-amber-800 border border-amber-200/80">
                                            Fallback
                                        </span>
                                    @endif
                                    @if ($ticket->is_manually_overridden)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-neutral-100 text-neutral-700 border border-neutral-200">
                                            Override
                                        </span>
                                    @endif
                                </div>
                                <a href="{{ route('tickets.show', $ticket) }}" class="mt-1 block text-sm font-medium text-neutral-900 hover:underline truncate">
                                    {{ $ticket->subject }}
                                </a>
                            </td>

                            @if (auth()->user()->isStaff())
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="text-sm font-medium text-neutral-800">{{ $ticket->user?->name }}</div>
                                    <div class="text-xs text-neutral-500">{{ $ticket->user?->email }}</div>
                                </td>
                            @endif

                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <x-badge :variantClass="$ticket->priority->badgeClass()" :dotClass="$ticket->priority->dotClass()">
                                    {{ $ticket->priority->label() }}
                                </x-badge>
                            </td>

                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <x-badge :variantClass="$ticket->status->badgeClass()" :dotClass="$ticket->status->dotClass()">
                                    {{ $ticket->status->label() }}
                                </x-badge>
                            </td>

                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if ($ticket->sentiment)
                                    <div class="flex items-center gap-2">
                                        <x-badge :variantClass="$ticket->sentiment->badgeClass()" :dotClass="$ticket->sentiment->dotClass()">
                                            {{ $ticket->sentiment->label() }}
                                        </x-badge>
                                        <span class="text-xs font-mono text-neutral-600 tabular-nums">
                                            {{ number_format(($ticket->negative_probability ?? 0) * 100, 1) }}%
                                        </span>
                                    </div>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-xs text-neutral-500">
                                        <x-icon name="loader" class="w-3.5 h-3.5 animate-spin text-neutral-400" />
                                        <span>Memproses...</span>
                                    </span>
                                @endif
                            </td>

                            <td class="px-4 py-3.5 whitespace-nowrap text-xs text-neutral-500 tabular-nums">
                                <div>{{ $ticket->created_at?->format('d M Y, H:i') }}</div>
                                <div class="text-[11px] text-neutral-400">{{ $ticket->created_at?->diffForHumans() }}</div>
                            </td>

                            <td class="px-4 py-3.5 whitespace-nowrap text-right">
                                <a href="{{ route('tickets.show', $ticket) }}"
                                   class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md border border-neutral-200 bg-white hover:bg-neutral-50 text-xs font-medium text-neutral-700 transition">
                                    <span>Detail</span>
                                    <x-icon name="arrow-up-right" class="w-3.5 h-3.5 text-neutral-400" />
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($tickets->hasPages())
            <div class="px-4 py-3 border-t border-neutral-200/80 bg-neutral-50/40">
                {{ $tickets->links() }}
            </div>
        @endif
    @endif
</div>
