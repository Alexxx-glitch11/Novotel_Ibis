<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('portal.admin_default_title')) · {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/dinea-favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/backend-polish.css') }}">
    <style>
        body.admin-app { font-size: 0.9375rem; line-height: 1.5; background: #f6f8fc; color: #212b3b; }
        .backend-mobile-topbar { position: sticky; top: 0; z-index: 30; border-bottom: 1px solid #eef1f7; }
        .backend-topbar { position: sticky; top: 0; z-index: 30; border-bottom: 1px solid #eef1f7; }
        .backend-sidebar { border-right: 1px solid #eef1f7; }
        @media (min-width: 768px) {
            .backend-sidebar { position: sticky; top: 0; height: 100vh; overflow-y: auto; }
        }
        @media (max-width: 767px) {
            .backend-sidebar { position: fixed; inset: 0 auto 0 0; z-index: 40; height: 100vh; overflow-y: auto; }
        }
        .admin-main h2, .admin-main h3 { font-weight: 700; }
        .admin-alert ul { list-style: disc; }
        .admin-area-row, .admin-content-row {
            transition: background-color 140ms ease, border-color 140ms ease;
        }
        .admin-area-row:hover { background-color: #f8fafc; }
        .admin-content-row:hover { background-color: #f8fafc; border-color: #cbd5e1; }
    </style>
    <script defer src="{{ asset('js/admin.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('css/backend-ui-refresh.css') }}">
</head>
<body class="admin-app backend-app bg-[#f6f8fc] font-sans text-[#212b3b] antialiased">
    @php
        $outletQuery = request('outlet');
        $outletParams = is_scalar($outletQuery) && ctype_digit((string) $outletQuery) ? ['outlet' => $outletQuery] : [];
        $navItems = [
            [__('portal.nav_overview'), route('admin.dashboard', $outletParams), request()->routeIs('admin.dashboard'), 'cancellations', 'layout-dashboard'],
            [__('portal.nav_reservations'), route('admin.reservations.index', $outletParams), request()->routeIs('admin.reservations.*'), 'reservations', 'calendar'],
            [__('manager.nav_rates'), route('admin.tax-service.index', $outletParams), request()->routeIs('admin.tax-service.*'), null, 'percent'],
            [__('manager.nav_reports'), route('admin.reports.index', $outletParams), request()->routeIs('admin.reports.*'), null, 'bar-chart'],
            [__('portal.nav_outlets_areas'), route('admin.outlets.index', $outletParams), request()->routeIs('admin.outlets.*', 'admin.areas.*'), null, 'building'],
            [__('portal.nav_tables'), route('admin.tables.index', $outletParams), request()->routeIs('admin.tables.*'), null, 'grid'],
            [__('portal.nav_menu'), route('admin.menu.index', $outletParams), request()->routeIs('admin.menu.*'), null, 'utensils'],
            [__('portal.nav_users'), route('admin.users.index', $outletParams), request()->routeIs('admin.users.*'), null, 'users'],
            [__('portal.nav_events'), route('admin.content.index', $outletParams), request()->routeIs('admin.content.*'), null, 'sparkles'],
            [__('portal.nav_settings'), route('admin.configuration.index', $outletParams), request()->routeIs('admin.configuration.*'), null, 'sliders'],
            [__('portal.nav_audit'), route('admin.audit.index', $outletParams), request()->routeIs('admin.audit.*'), null, 'file-text'],
        ];
        $liveActiveChannel = match (true) {
            request()->routeIs('admin.dashboard') => 'dashboard',
            request()->routeIs('admin.reservations.*') => 'reservations',
            request()->routeIs('admin.reports.*') => 'reports',
            request()->routeIs('admin.audit.*') => 'audit',
            default => '',
        };
        $liveSeenChannels = request()->routeIs('admin.dashboard') ? ['cancellations'] : [];
        $liveAutoRefresh = request()->routeIs('admin.dashboard', 'admin.reservations.*', 'admin.reports.*', 'admin.audit.*');
        $userName = auth()->user()?->name ?? 'Admin';
        $initials = mb_strtoupper(mb_substr($userName, 0, 2));
        $today = now('Asia/Jakarta')->locale(app()->getLocale())->translatedFormat('l, d F Y');
    @endphp

    {{-- Top bar (Mobile) --}}
    <div class="backend-mobile-topbar flex w-full max-w-full items-center justify-between gap-2 bg-white px-4 py-2.5 md:hidden">
        <div class="flex shrink-0 items-center">
            <img src="{{ asset('images/dinea-logo.png') }}" alt="DINEA" style="height:36px;width:auto;max-width:none;" class="block shrink-0 object-contain">
        </div>
        <div class="flex shrink-0 items-center gap-1.5">
            @include('partials.lang-switcher')
            @include('partials.backend-user-pill', ['portalRole' => 'admin'])
            <button id="admin-sidebar-toggle" type="button" aria-label="{{ __('portal.menu_open') }}" class="grid size-10 shrink-0 place-items-center rounded-md text-[#21265d] hover:bg-slate-100">
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </div>

    <div class="md:grid md:min-h-screen md:grid-cols-[244px_minmax(0,1fr)]">
        <aside id="admin-sidebar" class="backend-sidebar fixed inset-y-0 left-0 z-40 hidden w-[244px] flex-col overflow-y-auto bg-white px-[14px] pb-5 pt-0 shadow-xl md:sticky md:top-0 md:flex md:h-screen md:w-auto md:shadow-none">
            <div class="hidden items-center justify-center border-b border-slate-100 px-2.5 md:flex" style="height:70px;">
                <img src="{{ asset('images/dinea-logo.png') }}" alt="DINEA" style="height:58px;width:auto;" class="object-contain">
            </div>

            <p class="mt-4 px-2.5 text-[10px] font-semibold tracking-wider text-slate-400 uppercase">{{ __('portal.nav_main') }}</p>
            <p class="mt-3 px-2.5 text-[10px] font-semibold tracking-wider text-slate-400 uppercase">{{ __('portal.admin_role') }}</p>

            <nav class="mt-2 flex flex-col gap-1" aria-label="{{ __('portal.nav_admin') }}">
                @foreach ($navItems as [$label, $href, $active, $liveChannel, $iconName])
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

            @include('partials.backend-sidebar-outlet')
        </aside>

        <div class="flex min-h-screen min-w-0 flex-col">
            <header class="backend-topbar hidden h-[70px] items-center justify-end gap-5 bg-white px-10 md:flex">
                <time class="text-sm text-slate-500">{{ $today }}</time>
                @include('partials.lang-switcher')
                @include('partials.backend-user-pill', ['portalRole' => 'admin'])
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        {{ __('portal.logout') }}
                    </button>
                </form>
            </header>

            <main class="admin-main flex-1">
                @if (session('success'))<div class="admin-alert is-success" role="status">{{ session('success') }}</div>@endif
                @if (session('error'))<div class="admin-alert is-error" role="alert">{{ session('error') }}</div>@endif
                @if ($errors->any())<div class="admin-alert is-error" role="alert"><strong>{{ __('portal.check_input_again') }}</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                @yield('content')
            </main>
            @include('partials.site-footer')
        </div>
    </div>

    <script>
        document.getElementById('admin-sidebar-toggle')?.addEventListener('click', function () {
            var sidebar = document.getElementById('admin-sidebar');
            sidebar?.classList.toggle('hidden');
            sidebar?.classList.toggle('flex');
        });

        (() => {
            const switchers = document.querySelectorAll('[data-lang-switcher]');
            const closeAll = () => switchers.forEach(s => {
                s.querySelector('[data-lang-menu]')?.classList.add('hidden');
                s.querySelector('[data-lang-toggle]')?.setAttribute('aria-expanded', 'false');
            });
            switchers.forEach(s => {
                const toggle = s.querySelector('[data-lang-toggle]');
                const menu = s.querySelector('[data-lang-menu]');
                toggle?.addEventListener('click', e => {
                    e.stopPropagation();
                    const open = toggle.getAttribute('aria-expanded') !== 'true';
                    closeAll();
                    menu?.classList.toggle('hidden', !open);
                    toggle.setAttribute('aria-expanded', String(open));
                });
            });
            document.addEventListener('click', closeAll);
            document.addEventListener('keydown', e => { if (e.key === 'Escape') closeAll(); });
        })();
    </script>
    @include('partials.backend-live-sync', [
        'liveRole' => 'admin',
        'liveEndpoint' => route('admin.live-status'),
        'liveActiveChannel' => $liveActiveChannel,
        'liveSeenChannels' => $liveSeenChannels,
        'liveAutoRefresh' => $liveAutoRefresh,
    ])
    @stack('scripts')
</body>
</html>
