<x-layouts.app title="Pintu">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink sm:text-3xl">Pintu</h1>
            <p class="mt-0.5 text-sm text-ink-muted">Kelola perangkat ESP32 dan pantau status sinkronisasi.</p>
        </div>
        <a href="{{ route('doors.create') }}" class="btn-primary pressable w-full sm:w-auto">Tambah pintu</a>
    </div>

    @if ($doors->isEmpty())
        <section class="surface mt-5 p-6 text-center sm:mt-6 sm:p-8">
            <h2 class="text-base font-semibold text-ink">Belum ada pintu</h2>
            <p class="mx-auto mt-1.5 max-w-md text-sm text-ink-muted">
                Tambahkan pintu pertama untuk menghubungkan pembaca RFID ESP32 dan mengatur akses kartu.
            </p>
            <div class="mt-5">
                <a href="{{ route('doors.create') }}" class="btn-primary pressable w-full sm:w-auto">Tambah pintu</a>
            </div>
        </section>
    @else
        {{-- Mobile & small tablet card reflow (1 col on phone, 2 cols on sm) --}}
        <div class="mt-5 grid gap-3 sm:grid-cols-2 md:hidden">
            @foreach ($doors as $door)
                @php($attention = $door->needsAttention())
                <article class="surface flex flex-col justify-between gap-4 p-4">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="min-w-0 text-base font-semibold text-ink break-words">{{ $door->name }}</h2>
                            @if ($attention)
                                <span class="status-badge status-badge-warn shrink-0">
                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 6a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 6Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                                    </svg>
                                    Bermasalah
                                </span>
                            @else
                                <span class="status-badge status-badge-success shrink-0">
                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                    </svg>
                                    Sinkron
                                </span>
                            @endif
                        </div>

                        <dl class="grid grid-cols-2 gap-x-3 gap-y-2.5 text-sm">
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-ink-muted">Slug</dt>
                                <dd class="mt-0.5 font-mono text-xs text-ink break-all">{{ $door->slug }}</dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-ink-muted">Lama buka</dt>
                                <dd class="mt-0.5 tabular-nums text-ink">{{ $door->unlock_seconds }} dtk</dd>
                            </div>
                            @if ($door->location)
                                <div class="col-span-2 min-w-0">
                                    <dt class="text-xs font-medium text-ink-muted">Lokasi</dt>
                                    <dd class="mt-0.5 text-ink break-words">{{ $door->location }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>

                    <a href="{{ route('doors.edit', $door) }}" class="btn-secondary pressable w-full">Ubah pintu</a>
                </article>
            @endforeach
        </div>

        {{-- Desktop table --}}
        <div class="surface mt-6 hidden overflow-hidden md:block">
            <table class="w-full text-start text-sm">
                <thead class="border-b border-border-subtle text-ink-muted">
                    <tr>
                        <th scope="col" class="px-5 py-3.5 text-start font-medium">Nama</th>
                        <th scope="col" class="px-4 py-3.5 text-start font-medium">Slug</th>
                        <th scope="col" class="px-4 py-3.5 text-start font-medium">Buka</th>
                        <th scope="col" class="px-4 py-3.5 text-start font-medium">Sinkron</th>
                        <th scope="col" class="px-5 py-3.5 text-end font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @foreach ($doors as $door)
                        @php($attention = $door->needsAttention())
                        <tr>
                            <td class="px-5 py-3.5 font-medium text-ink">{{ $door->name }}</td>
                            <td class="px-4 py-3.5 font-mono text-xs text-ink-secondary">{{ $door->slug }}</td>
                            <td class="px-4 py-3.5 tabular-nums text-ink">{{ $door->unlock_seconds }} dtk</td>
                            <td class="px-4 py-3.5">
                                @if ($attention)
                                    <span class="status-badge status-badge-warn">
                                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 6a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 6Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                                        </svg>
                                        Bermasalah
                                    </span>
                                @else
                                    <span class="status-badge status-badge-success">
                                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                        </svg>
                                        Sinkron
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-2.5 text-end">
                                <a href="{{ route('doors.edit', $door) }}" class="btn-secondary pressable">Ubah</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.app>
