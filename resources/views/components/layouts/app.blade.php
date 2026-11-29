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
    <body class="min-h-screen bg-[#FDFDFC] text-[#1b1b18] antialiased dark:bg-[#0a0a0a] dark:text-[#EDEDEC]">
        <header class="border-b border-[#e3e3e0] dark:border-[#3E3E3A]">
            <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-4">
                <a href="{{ route('dashboard') }}" class="text-sm font-semibold tracking-wide">SIFORLock</a>
                @auth
                    <nav class="flex flex-wrap items-center gap-4 text-sm">
                        <a href="{{ route('dashboard') }}">Ringkasan</a>
                        <a href="{{ route('doors.index') }}">Pintu</a>
                        <a href="{{ route('cards.index') }}">Kartu</a>
                        <a href="{{ route('logs.index') }}">Log</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="text-[#706f6c] dark:text-[#A1A09A]">Keluar</button>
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
