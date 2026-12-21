@props(['title' => 'SIFORLock'])

@php
    $navLinks = [
        ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Ringkasan', 'icon' => 'overview'],
        ['route' => 'doors.index', 'match' => 'doors.*', 'label' => 'Pintu', 'icon' => 'door'],
        ['route' => 'cards.index', 'match' => 'cards.*', 'label' => 'Kartu', 'icon' => 'card'],
        ['route' => 'devices.index', 'match' => 'devices.*', 'label' => 'Perangkat', 'icon' => 'device'],
        ['route' => 'logs.index', 'match' => 'logs.*', 'label' => 'Log', 'icon' => 'log'],
    ];
@endphp

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>{{ $title }} | SIFORLock</title>
        @fonts
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="sky antialiased">
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:inline-flex focus:min-h-11 focus:items-center focus:rounded-lg focus:bg-ink focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-white"
        >Lewati ke konten</a>

        <header class="sky-bar">
            <div class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-2 sm:px-6 md:py-2.5">
                <a
                    href="{{ route('dashboard') }}"
                    class="pressable inline-flex min-h-11 items-center rounded-lg px-2 text-base font-semibold tracking-tight text-ink"
                >SIFORLock</a>

                @auth
                    <nav aria-label="Navigasi utama" class="hidden items-center gap-1 text-sm md:flex">
                        @foreach ($navLinks as $link)
                            @php($active = request()->routeIs($link['match']))
                            <a
                                href="{{ route($link['route']) }}"
                                @if ($active) aria-current="page" @endif
                                @class([
                                    'pressable inline-flex min-h-11 items-center rounded-lg px-3.5 py-2 transition-colors',
                                    'bg-white/95 font-semibold text-ink shadow-xs' => $active,
                                    'font-medium text-ink-secondary hover:bg-white/70' => ! $active,
                                ])
                            >{{ $link['label'] }}</a>
                        @endforeach
                        <form method="POST" action="{{ route('logout') }}" class="ms-2">
                            @csrf
                            <button
                                type="submit"
                                class="pressable inline-flex min-h-11 items-center rounded-lg border border-border-input bg-white/80 px-3.5 py-2 text-sm font-medium text-ink hover:bg-white"
                            >Keluar</button>
                        </form>
                    </nav>

                    <form method="POST" action="{{ route('logout') }}" class="md:hidden">
                        @csrf
                        <button
                            type="submit"
                            class="pressable inline-flex min-h-11 items-center rounded-lg border border-border-input bg-white/85 px-3.5 py-2 text-sm font-medium text-ink"
                        >Keluar</button>
                    </form>
                @endauth
            </div>
        </header>

        <main
            id="main-content"
            @class([
                'mx-auto max-w-5xl px-4 pt-5 sm:px-6 sm:pt-7 md:py-8',
                'pb-28 md:pb-10' => auth()->check(),
                'pb-10' => auth()->guest(),
            ])
        >
            {{ $slot }}
        </main>

        @auth
            <nav aria-label="Navigasi mobile" class="sky-bottom-nav md:hidden">
                <div
                    class="mx-auto grid max-w-lg gap-1 px-2 py-1.5"
                    style="grid-template-columns: repeat({{ count($navLinks) }}, minmax(0, 1fr))"
                >
                    @foreach ($navLinks as $link)
                        @php($active = request()->routeIs($link['match']))
                        <a
                            href="{{ route($link['route']) }}"
                            @if ($active) aria-current="page" @endif
                            @class([
                                'pressable flex min-h-12 flex-col items-center justify-center gap-1 rounded-xl px-1 py-1.5 text-xs transition-colors',
                                'bg-ink text-white font-semibold' => $active,
                                'text-ink-muted font-medium' => ! $active,
                            ])
                        >
                            @if ($link['icon'] === 'overview')
                                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $active ? '2.1' : '1.75' }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="3" width="7" height="7" rx="1.5" />
                                    <rect x="14" y="3" width="7" height="7" rx="1.5" />
                                    <rect x="3" y="14" width="7" height="7" rx="1.5" />
                                    <rect x="14" y="14" width="7" height="7" rx="1.5" />
                                </svg>
                            @elseif ($link['icon'] === 'door')
                                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $active ? '2.1' : '1.75' }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16" />
                                    <path d="M3 21h18" />
                                    <circle cx="15" cy="12" r="1" fill="currentColor" stroke="none" />
                                </svg>
                            @elseif ($link['icon'] === 'card')
                                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $active ? '2.1' : '1.75' }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="2.5" y="5" width="19" height="14" rx="2" />
                                    <path d="M2.5 10h19" />
                                    <path d="M6.5 15h4" />
                                </svg>
                            @elseif ($link['icon'] === 'device')
                                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $active ? '2.1' : '1.75' }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="6" y="6" width="12" height="12" rx="2" />
                                    <path d="M9.5 2.5V6M14.5 2.5V6M9.5 18v3.5M14.5 18v3.5M2.5 9.5H6M2.5 14.5H6M18 9.5h3.5M18 14.5h3.5" />
                                </svg>
                            @else
                                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $active ? '2.1' : '1.75' }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M8 6h13" />
                                    <path d="M8 12h13" />
                                    <path d="M8 18h13" />
                                    <circle cx="4" cy="6" r="1" fill="currentColor" stroke="none" />
                                    <circle cx="4" cy="12" r="1" fill="currentColor" stroke="none" />
                                    <circle cx="4" cy="18" r="1" fill="currentColor" stroke="none" />
                                </svg>
                            @endif
                            <span class="leading-none">{{ $link['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </nav>
        @endauth
    </body>
</html>
