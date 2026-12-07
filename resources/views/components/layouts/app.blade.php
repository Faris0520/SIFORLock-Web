@props(['title' => 'SIFORLock'])

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }}</title>
        @fonts
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="sky antialiased">
        <header class="sky-bar">
            <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-3">
                <a href="{{ route('dashboard') }}" class="rounded-md px-2.5 py-2 text-sm font-semibold tracking-wide focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1c2430]">SIFORLock</a>
                @auth
                    <nav class="flex flex-wrap items-center gap-1 text-sm">
                        @foreach ([
                            ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Ringkasan'],
                            ['route' => 'doors.index', 'match' => 'doors.*', 'label' => 'Pintu'],
                            ['route' => 'cards.index', 'match' => 'cards.*', 'label' => 'Kartu'],
                            ['route' => 'logs.index', 'match' => 'logs.*', 'label' => 'Log'],
                        ] as $link)
                            <a
                                href="{{ route($link['route']) }}"
                                @class([
                                    'rounded-md px-2.5 py-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1c2430]',
                                    'bg-white/90 font-medium text-[#1c2430]' => request()->routeIs($link['match']),
                                    'text-[#243140] hover:bg-white/70' => ! request()->routeIs($link['match']),
                                ])
                            >{{ $link['label'] }}</a>
                        @endforeach
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-md px-2.5 py-2 text-[#3d4c5c] hover:bg-white/70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1c2430]">Keluar</button>
                        </form>
                    </nav>
                @endauth
            </div>
        </header>
        <main class="mx-auto max-w-5xl px-4 py-8">
            {{ $slot }}
        </main>
    </body>
</html>
