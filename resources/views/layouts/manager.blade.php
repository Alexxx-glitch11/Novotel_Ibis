<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('portal.manager_default_title')) · {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/dinea-favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/backend-polish.css') }}">
    <style>
        body { font-size: 0.9375rem; line-height: 1.5; }
        .backend-mobile-topbar { position: sticky; top: 0; z-index: 30; border-bottom: 1px solid #eef1f7; }
        .backend-topbar { position: sticky; top: 0; z-index: 30; border-bottom: 1px solid #eef1f7; }
        .backend-sidebar { border-right: 1px solid #eef1f7; }
        @media (min-width: 768px) {
            .backend-sidebar { position: sticky; top: 0; height: 100vh; overflow-y: auto; }
        }
        @media (max-width: 767px) {
            .backend-sidebar { position: fixed; inset: 0 auto 0 0; z-index: 40; height: 100vh; overflow-y: auto; }
        }
        main a.block.rounded-xl:hover {
            background-color: #f8fafc !important;
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/backend-ui-refresh.css') }}">
</head>
<body class="backend-app bg-[#f6f8fc] font-sans text-[#212b3b] antialiased">
    @php
        $outletQuery = request('outlet');
        $outletParams = is_scalar($outletQuery) && ctype_digit((string) $outletQuery) ? ['outlet' => $outletQuery] : [];
        $nav = [
            __('manager.nav_manager') => [
                [__('manager.nav_summary'),       route('manager.dashboard', $outletParams), request()->routeIs('manager.dashboard'), null, null, 'layout-dashboard'],
                [__('manager.nav_reservations'),  route('manager.reservations.index', $outletParams), request()->routeIs('manager.reservations.*'), 'reservations', null, 'calendar'],
                [__('manager.nav_cancellations'), route('manager.cancellations.index', $outletParams), request()->routeIs('manager.cancellations.*'), 'cancellations', 'cancellations', 'x-circle'],
                [__('manager.nav_rates'),         route('manager.tax-service.index', $outletParams), request()->routeIs('manager.tax-service.*'), null, null, 'percent'],
                [__('manager.nav_reports'),       route('manager.reports.index', $outletParams), request()->routeIs('manager.reports.*'), null, null, 'bar-chart'],
                [__('manager.nav_activity'),      route('manager.activities.index', $outletParams), request()->routeIs('manager.activities.*'), null, null, 'activity'],
            ],
            __('manager.nav_outlet_mgmt') => [
                [__('manager.nav_tables'),  route('manager.tables.index', $outletParams),  request()->routeIs('manager.tables.*'), null, null, 'grid'],
                [__('manager.nav_menu'),    route('manager.menu.index', $outletParams),    request()->routeIs('manager.menu.*', 'manager.menu-categories.*'), null, null, 'utensils'],
                [__('manager.nav_outlets'), route('manager.outlets.index', $outletParams), request()->routeIs('manager.outlets.*'), null, null, 'building'],
                [__('manager.nav_events'),  route('manager.events.index', $outletParams), request()->routeIs('manager.events.*'), null, null, 'sparkles'],
            ],
        ];
        $liveActiveChannel = match (true) {
            request()->routeIs('manager.dashboard') => 'dashboard',
            request()->routeIs('manager.reservations.*') => 'reservations',
            request()->routeIs('manager.cancellations.*') => 'cancellations',
            request()->routeIs('manager.reports.*') => 'reports',
            request()->routeIs('manager.activities.*') => 'audit',
            default => '',
        };
        $liveAutoRefresh = request()->routeIs('manager.dashboard', 'manager.reservations.*', 'manager.cancellations.*', 'manager.reports.*', 'manager.activities.*');
        $userName = auth()->user()?->name ?? 'Manager';
        $initials = mb_strtoupper(mb_substr($userName, 0, 2));
        $today = now('Asia/Jakarta')->locale(app()->getLocale())->translatedFormat('l, d F Y');
    @endphp

    {{-- Bar atas (HP) --}}
    <div class="backend-mobile-topbar flex w-full max-w-full items-center justify-between gap-2 bg-white px-4 py-2.5 md:hidden">
        <div class="flex shrink-0 items-center">
            <img src="{{ asset('images/dinea-logo.png') }}" alt="DINEA" style="height:36px;width:auto;max-width:none;" class="block shrink-0 object-contain">
        </div>
        <div class="flex shrink-0 items-center gap-1.5">
            @include('partials.lang-switcher')
            @include('partials.backend-user-pill', ['portalRole' => 'manager'])
            <button id="sidebar-toggle" type="button" aria-label="{{ __('manager.open_menu') }}" class="grid size-10 shrink-0 place-items-center rounded-md text-[#21265d] hover:bg-slate-100">
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </div>

    <div class="md:grid md:min-h-screen md:grid-cols-[244px_minmax(0,1fr)]">
        <aside id="sidebar" class="backend-sidebar fixed inset-y-0 left-0 z-40 hidden w-[244px] flex-col overflow-y-auto bg-white px-[14px] pb-5 pt-0 shadow-xl md:sticky md:top-0 md:flex md:h-screen md:w-auto md:shadow-none">
            <div class="hidden items-center justify-center border-b border-slate-100 px-2.5 md:flex" style="height:70px;">
                <img src="{{ asset('images/dinea-logo.png') }}" alt="DINEA" style="height:58px;width:auto;" class="object-contain">
            </div>
            <p class="mt-4 px-2.5 text-[10px] font-semibold tracking-wider text-slate-400 uppercase">{{ __('portal.nav_main') }}</p>

            @foreach ($nav as $group => $items)
                <p class="mt-3 px-2.5 text-[10px] font-semibold tracking-wider text-slate-400 uppercase">{{ $group }}</p>
                <nav class="mt-2 flex flex-col gap-1">
                    @foreach ($items as [$label, $href, $active, $liveChannel, $livePending, $iconName])
                        <a href="{{ $href }}" @if($liveChannel) data-live-nav="{{ $liveChannel }}" @endif
                           class="group flex min-h-9 items-center gap-2.5 rounded-xl px-3 py-2 text-[13.5px] transition-colors
                                  {{ $active ? 'bg-[#eef2ff] font-semibold text-[#1e1b4b]' : 'font-medium text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}">
                            <span class="shrink-0 transition-colors {{ $active ? 'text-[#21265d]' : 'text-slate-400 group-hover:text-slate-600' }}">
                                @include('partials.backend-icon', ['name' => $iconName, 'class' => 'size-[16px]'])
                            </span>
                            <span class="leading-tight">{{ $label }}</span>
                            @if ($liveChannel)
                                <span class="live-nav-dot" data-live-dot="{{ $liveChannel }}" hidden title="{{ __('portal.new_data') }}"></span>
                            @endif
                        </a>
                    @endforeach
                </nav>
            @endforeach

            @include('partials.backend-sidebar-outlet')
        </aside>

        <div class="flex min-h-screen min-w-0 flex-col">
            {{-- Bar atas (desktop): tanggal, bahasa, avatar --}}
            <header class="backend-topbar hidden h-[70px] items-center justify-end gap-5 bg-white px-10 md:flex">
                <time class="text-sm text-slate-500">{{ $today }}</time>
                @include('partials.lang-switcher')
                @include('partials.backend-user-pill', ['portalRole' => 'manager'])
                <form method="POST" action="{{ route('manager.logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">{{ __('portal.logout') }}</button>
                </form>
            </header>

            <main class="w-full flex-1 px-4 py-6 md:px-10 md:py-8">
                @yield('content')
            </main>
            @include('partials.site-footer')
        </div>
    </div>

    <script>
    (() => {
        document.getElementById('sidebar-toggle')?.addEventListener('click', () => {
            const s = document.getElementById('sidebar');
            s.classList.toggle('hidden');
            s.classList.toggle('flex');
        });

        // Saklar bahasa (bisa ada lebih dari satu di halaman)
        const switchers = document.querySelectorAll('[data-lang-switcher]');
        const closeAll = () => switchers.forEach(s => {
            s.querySelector('[data-lang-menu]').classList.add('hidden');
            s.querySelector('[data-lang-toggle]').setAttribute('aria-expanded', 'false');
        });
        switchers.forEach(s => {
            const toggle = s.querySelector('[data-lang-toggle]');
            const menu = s.querySelector('[data-lang-menu]');
            toggle.addEventListener('click', e => {
                e.stopPropagation();
                const open = toggle.getAttribute('aria-expanded') !== 'true';
                closeAll();
                menu.classList.toggle('hidden', !open);
                toggle.setAttribute('aria-expanded', String(open));
            });
        });
        document.addEventListener('click', closeAll);
        document.addEventListener('keydown', e => { if (e.key === 'Escape') closeAll(); });

        // Form dengan data-confirm meminta konfirmasi sebelum dikirim (delegated)
        document.addEventListener('submit', e => {
            const f = e.target.closest?.('form[data-confirm]');
            if (f && !confirm(f.dataset.confirm)) e.preventDefault();
        });
    })();
    </script>
    @include('partials.backend-live-sync', [
        'liveRole' => 'manager',
        'liveEndpoint' => route('manager.live-status'),
        'liveActiveChannel' => $liveActiveChannel,
        'liveAutoRefresh' => $liveAutoRefresh,
    ])
    @stack('scripts')
</body>
</html>
