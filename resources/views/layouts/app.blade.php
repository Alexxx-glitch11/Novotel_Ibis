<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="scroll-smooth scroll-pt-20">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('ui.site_title'))</title>
    <link rel="icon" type="image/png" href="{{ asset('images/dinea-favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        html { font-size: 16.5px; }
        body { font-size: 0.95rem; line-height: 1.5; }
    </style>
    @stack('styles')
</head>
<body class="flex min-h-screen flex-col overflow-x-clip bg-white font-sans text-neutral-900 antialiased" style="background:#ffffff;">
        <header class="sticky top-0 z-50 h-20 bg-white" style="background:#ffffff;">
        <div class="flex h-full w-full items-center justify-between px-3 md:px-6">
            <a href="{{ route('home') }}"
               data-staff-login-trigger
               data-login-url="{{ route('login') }}"
               data-is-home="{{ request()->routeIs('home') ? '1' : '0' }}"
               class="flex shrink-0 items-center gap-3 select-none md:gap-4">
                <img src="{{ asset('images/NovoLogo.png') }}" alt="Novotel Hotels & Resorts" class="block h-6 w-auto shrink-0 md:h-11">
                <span class="h-8 w-px shrink-0 bg-[#cfd5d8] md:h-10"></span>
                <img src="{{ asset('images/IbisLogo.png') }}" alt="ibis" class="block h-7 w-auto shrink-0 md:h-12">
            </a>

            {{-- Tombol hamburger (hanya di HP) --}}
            <button id="nav-toggle" type="button" aria-label="{{ __('ui.open_menu') }}" aria-expanded="false" aria-controls="main-nav"
                    class="grid size-10 place-items-center rounded-md text-neutral-800 hover:bg-black/5 md:hidden">
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16"/>
                </svg>
            </button>

            <nav id="main-nav" aria-label="{{ __('portal.nav_main') }}"
                 class="absolute inset-x-0 top-20 hidden flex-col gap-1 border-t border-black/5 bg-white px-4 pt-2 pb-5 text-base text-[#555] shadow-md
                        md:static md:flex md:flex-row md:items-center md:gap-10 md:border-0 md:bg-transparent md:p-0 md:text-[1.05rem] md:shadow-none">
                 @php
                    $navLinks = [
                        ['key' => 'home',         'label' => __('ui.nav_home'),            'href' => route('home'),                    'active' => request()->routeIs('home')],
                        ['key' => 'restaurant',   'label' => __('ui.nav_restaurant'),      'href' => route('home') . '#pilih-restoran', 'active' => request()->routeIs('reservasi.*')],
                        ['key' => 'reservations', 'label' => __('ui.nav_my_reservations'), 'href' => route('guest.reservations'),      'active' => request()->routeIs('guest.*')],
                    ];
                    $locale = app()->getLocale();
                @endphp

                @foreach ($navLinks as $link)
                    <a href="{{ $link['href'] }}"
                       data-nav-key="{{ $link['key'] }}"
                       class="relative w-fit py-2 transition-colors hover:text-neutral-900 md:py-1
                              after:absolute after:-bottom-0.5 after:left-0 after:h-0.5 after:w-full after:origin-left after:bg-neutral-900 after:transition-transform hover:after:scale-x-100
                              {{ $link['active'] ? 'text-neutral-900 after:scale-x-100' : 'after:scale-x-0' }}">
                        {{ $link['label'] }}
                    </a>
                @endforeach

                <div class="relative mt-2 md:mt-0" id="lang-switcher" translate="no">
    <button type="button" id="lang-toggle" aria-haspopup="true" aria-expanded="false" aria-label="{{ __('ui.language') }}"
            class="flex cursor-pointer items-center gap-2 rounded-md px-1.5 py-1 text-neutral-800 hover:bg-black/5">
        @include('partials.flag', ['code' => $locale])
        <span class="text-sm font-medium uppercase">{{ $locale }}</span>
        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
    </button>

    <ul id="lang-menu" class="absolute top-full right-0 z-50 mt-2 hidden min-w-44 overflow-hidden rounded-lg bg-white py-1 shadow-lg ring-1 ring-black/5">
        @foreach (['id' => 'Indonesia', 'en' => 'English'] as $code => $name)
            <li>
                <a href="{{ route('lang.switch', $code) }}"
                   class="flex items-center gap-3 px-4 py-2 text-sm text-neutral-700 hover:bg-neutral-100 {{ $locale === $code ? 'font-semibold text-neutral-900' : '' }}">
                    @include('partials.flag', ['code' => $code])
                    {{ $name }}
                </a>
            </li>
        @endforeach
    </ul>
</div>
            </nav>
        </div>
    </header>

    <main class="flex-1">@yield('content')</main>

    @include('partials.site-footer')

    <script src="{{ asset('js/home.js') }}?v=2" defer></script>
    @stack('scripts')
</body>
</html>
