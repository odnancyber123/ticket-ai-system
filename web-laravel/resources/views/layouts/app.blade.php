<!DOCTYPE html>
<html lang="id" class="h-full bg-neutral-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TicketAI — Sistem Deteksi Ulasan Negatif & Prioritas Tiket')</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-full bg-neutral-50 text-neutral-900 antialiased selection:bg-neutral-900 selection:text-white">
@auth
    <div class="min-h-screen flex flex-col lg:flex-row">
        {{-- Desktop Sidebar --}}
        <aside class="hidden lg:flex lg:flex-col lg:w-60 lg:fixed lg:inset-y-0 bg-white border-r border-neutral-200">
            <div class="h-14 flex items-center gap-2.5 px-5 border-b border-neutral-200/80">
                <span class="inline-flex items-center justify-center w-7 h-7 rounded-md bg-neutral-900 text-white">
                    <x-icon name="layers" class="w-4 h-4" />
                </span>
                <a href="{{ route('dashboard') }}" class="font-semibold text-[15px] tracking-tight text-neutral-900">
                    TicketAI
                </a>
            </div>

            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto" aria-label="Navigasi utama">
                <p class="px-2.5 pb-1 text-[11px] font-medium uppercase tracking-wider text-neutral-400">Workspace</p>

                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-2.5 px-2.5 py-2 rounded-md text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-neutral-100 text-neutral-900' : 'text-neutral-600 hover:bg-neutral-50 hover:text-neutral-900' }}">
                    <x-icon name="layout-dashboard" class="w-4 h-4 shrink-0 {{ request()->routeIs('dashboard') ? 'text-neutral-900' : 'text-neutral-400' }}" />
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('tickets.index') }}"
                   class="flex items-center gap-2.5 px-2.5 py-2 rounded-md text-sm font-medium transition {{ request()->routeIs('tickets.index', 'tickets.show') ? 'bg-neutral-100 text-neutral-900' : 'text-neutral-600 hover:bg-neutral-50 hover:text-neutral-900' }}">
                    <x-icon name="inbox" class="w-4 h-4 shrink-0 {{ request()->routeIs('tickets.index', 'tickets.show') ? 'text-neutral-900' : 'text-neutral-400' }}" />
                    <span>{{ auth()->user()->isStaff() ? 'Antrean Tiket' : 'Tiket Saya' }}</span>
                </a>

                <a href="{{ route('tickets.create') }}"
                   class="flex items-center gap-2.5 px-2.5 py-2 rounded-md text-sm font-medium transition {{ request()->routeIs('tickets.create') ? 'bg-neutral-100 text-neutral-900' : 'text-neutral-600 hover:bg-neutral-50 hover:text-neutral-900' }}">
                    <x-icon name="plus-circle" class="w-4 h-4 shrink-0 {{ request()->routeIs('tickets.create') ? 'text-neutral-900' : 'text-neutral-400' }}" />
                    <span>Buat Tiket</span>
                </a>

                @if (auth()->user()->isAdmin())
                    <div class="pt-4">
                        <p class="px-2.5 pb-1 text-[11px] font-medium uppercase tracking-wider text-neutral-400">Sistem</p>
                        <a href="{{ route('admin.ai-monitor.index') }}"
                           class="flex items-center gap-2.5 px-2.5 py-2 rounded-md text-sm font-medium transition {{ request()->routeIs('admin.ai-monitor.*') ? 'bg-neutral-100 text-neutral-900' : 'text-neutral-600 hover:bg-neutral-50 hover:text-neutral-900' }}">
                            <x-icon name="activity" class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.ai-monitor.*') ? 'text-neutral-900' : 'text-neutral-400' }}" />
                            <span>AI Monitor</span>
                        </a>
                    </div>
                @endif
            </nav>

            <div class="p-3 border-t border-neutral-200/80">
                <div class="flex items-center gap-2.5 px-2 py-1.5">
                    <div class="w-8 h-8 rounded-full bg-neutral-100 border border-neutral-200 flex items-center justify-center text-neutral-600 shrink-0">
                        <x-icon name="user" class="w-4 h-4" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-semibold text-neutral-900 truncate">{{ auth()->user()->name }}</p>
                        <p class="text-[11px] text-neutral-500 truncate">{{ auth()->user()->role->label() }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="mt-2">
                    @csrf
                    <button type="submit"
                            class="w-full flex items-center justify-center gap-2 px-3 py-1.5 rounded-md border border-neutral-200 bg-white hover:bg-neutral-50 text-xs font-medium text-neutral-700 transition cursor-pointer">
                        <x-icon name="log-out" class="w-3.5 h-3.5 text-neutral-500" />
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Mobile Header --}}
        <header class="lg:hidden sticky top-0 z-30 bg-white border-b border-neutral-200">
            <div class="h-14 px-4 flex items-center justify-between">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-semibold text-sm tracking-tight text-neutral-900">
                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-md bg-neutral-900 text-white">
                        <x-icon name="layers" class="w-4 h-4" />
                    </span>
                    <span>TicketAI</span>
                </a>

                <button type="button"
                        id="mobile-menu-toggle"
                        class="inline-flex items-center justify-center p-2 rounded-md text-neutral-600 hover:bg-neutral-100 focus:outline-none focus:ring-2 focus:ring-neutral-900"
                        aria-expanded="false"
                        aria-controls="mobile-menu">
                    <span class="sr-only">Buka menu navigasi</span>
                    <x-icon name="menu" class="w-5 h-5" />
                </button>
            </div>

            <div id="mobile-menu" class="hidden border-t border-neutral-200 bg-white px-4 py-3 space-y-1">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('dashboard') ? 'bg-neutral-100 text-neutral-900' : 'text-neutral-600 hover:bg-neutral-50' }}">
                    <x-icon name="layout-dashboard" class="w-4 h-4" />
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('tickets.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('tickets.index', 'tickets.show') ? 'bg-neutral-100 text-neutral-900' : 'text-neutral-600 hover:bg-neutral-50' }}">
                    <x-icon name="inbox" class="w-4 h-4" />
                    <span>{{ auth()->user()->isStaff() ? 'Antrean Tiket' : 'Tiket Saya' }}</span>
                </a>
                <a href="{{ route('tickets.create') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('tickets.create') ? 'bg-neutral-100 text-neutral-900' : 'text-neutral-600 hover:bg-neutral-50' }}">
                    <x-icon name="plus-circle" class="w-4 h-4" />
                    <span>Buat Tiket</span>
                </a>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.ai-monitor.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('admin.ai-monitor.*') ? 'bg-neutral-100 text-neutral-900' : 'text-neutral-600 hover:bg-neutral-50' }}">
                        <x-icon name="activity" class="w-4 h-4" />
                        <span>AI Monitor</span>
                    </a>
                @endif
                <div class="pt-3 mt-2 border-t border-neutral-200 flex items-center justify-between">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-neutral-900 truncate">{{ auth()->user()->name }}</p>
                        <p class="text-[11px] text-neutral-500">{{ auth()->user()->role->label() }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border border-neutral-200 text-xs font-medium text-neutral-700">
                            <x-icon name="log-out" class="w-3.5 h-3.5" />
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        {{-- Main Content --}}
        <div class="flex-1 lg:pl-60 flex flex-col min-h-screen">
            <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-7">
                @if (session('success'))
                    <div class="mb-5 flex items-start gap-2.5 rounded-lg border border-neutral-200 bg-white px-4 py-3 text-sm text-neutral-800 shadow-[0_1px_2px_rgba(0,0,0,0.03)]" role="alert">
                        <x-icon name="check-circle" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" />
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-5 flex items-start gap-2.5 rounded-lg border border-red-200 bg-red-50/50 px-4 py-3 text-sm text-red-800" role="alert">
                        <x-icon name="alert-triangle" class="w-4 h-4 text-red-600 shrink-0 mt-0.5" />
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 rounded-lg border border-red-200 bg-red-50/50 px-4 py-3 text-sm text-red-800" role="alert">
                        <div class="flex items-center gap-2 font-medium mb-1">
                            <x-icon name="alert-triangle" class="w-4 h-4 text-red-600 shrink-0" />
                            <span>Periksa kembali input Anda:</span>
                        </div>
                        <ul class="list-disc list-inside space-y-0.5 text-xs pl-6">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="border-t border-neutral-200/80 bg-white/60">
                <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 text-xs text-neutral-500 flex flex-col sm:flex-row justify-between items-center gap-2">
                    <span>TicketAI &mdash; Sistem Deteksi Ulasan Negatif &amp; Prioritas Tiket</span>
                    <span class="font-mono text-[11px] text-neutral-400">Laravel + FastAPI Scikit-Learn</span>
                </div>
            </footer>
        </div>
    </div>
@else
    <div class="min-h-screen flex flex-col">
        <main class="flex-1 flex flex-col justify-center px-4 py-10">
            @if (session('success'))
                <div class="w-full max-w-sm mx-auto mb-4 flex items-start gap-2.5 rounded-lg border border-neutral-200 bg-white px-4 py-3 text-sm text-neutral-800" role="alert">
                    <x-icon name="check-circle" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" />
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="w-full max-w-sm mx-auto mb-4 flex items-start gap-2.5 rounded-lg border border-red-200 bg-red-50/50 px-4 py-3 text-sm text-red-800" role="alert">
                    <x-icon name="alert-triangle" class="w-4 h-4 text-red-600 shrink-0 mt-0.5" />
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
@endauth

<script>
    (function () {
        var toggle = document.getElementById('mobile-menu-toggle');
        var menu = document.getElementById('mobile-menu');
        if (toggle && menu) {
            toggle.addEventListener('click', function () {
                var expanded = toggle.getAttribute('aria-expanded') === 'true';
                toggle.setAttribute('aria-expanded', String(!expanded));
                menu.classList.toggle('hidden');
            });
        }
    })();
</script>
@stack('scripts')
</body>
</html>
