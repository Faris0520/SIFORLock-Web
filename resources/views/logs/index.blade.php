<x-layouts.app title="Log akses">
    <div class="space-y-1">
        <h1 class="text-2xl font-semibold tracking-tight text-ink sm:text-3xl">Log akses</h1>
        <p class="text-sm text-ink-muted">Riwayat tempelan kartu terbaru dari pembaca RFID di setiap pintu.</p>
    </div>

    <form method="GET" action="{{ route('logs.index') }}" class="surface mt-5 p-4 sm:p-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="min-w-0 flex-1 sm:max-w-xs">
                <label for="log-door-filter" class="block text-sm font-medium text-ink">Pintu</label>
                <select id="log-door-filter" name="door" class="field-input mt-1.5">
                    <option value="">Semua pintu</option>
                    @foreach ($doors as $door)
                        <option value="{{ $door->id }}" @selected($selectedDoor === $door->id)>{{ $door->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-col gap-2 sm:flex-row">
                <button type="submit" class="btn-primary pressable w-full sm:w-auto">Saring</button>
                @if ($selectedDoor)
                    <a href="{{ route('logs.index') }}" class="btn-secondary pressable w-full sm:w-auto">Reset</a>
                @endif
            </div>
        </div>
    </form>

    @if ($logs->isEmpty())
        @php($selectedDoorName = $selectedDoor ? optional($doors->firstWhere('id', $selectedDoor))->name : null)
        <section class="surface mt-5 p-6 text-center sm:p-8">
            <h2 class="text-base font-semibold text-ink">
                {{ $selectedDoorName ? 'Belum ada tap untuk ' . $selectedDoorName : 'Belum ada tap' }}
            </h2>
            <p class="mx-auto mt-1.5 max-w-md text-sm text-ink-muted">
                {{ $selectedDoorName
                    ? 'Tidak ada riwayat akses yang cocok dengan saringan pintu ini.'
                    : 'Riwayat akses akan muncul otomatis setelah kartu ditempel pada reader ESP32.' }}
            </p>
            @if ($selectedDoor)
                <div class="mt-5">
                    <a href="{{ route('logs.index') }}" class="btn-secondary pressable w-full sm:w-auto">Tampilkan semua log</a>
                </div>
            @endif
        </section>
    @else
        {{-- Mobile & small tablet card reflow (1 col on phone, 2 cols on sm) --}}
        <div class="mt-5 grid gap-3 sm:grid-cols-2 md:hidden">
            @foreach ($logs as $log)
                @php($holderLabel = $log->card ? ($log->card->holder_name ?: 'Tanpa nama') : 'Kartu tidak terdaftar')
                @php($hasHolderName = filled($log->card?->holder_name))
                <article class="surface space-y-2.5 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h2 class="text-sm font-semibold text-ink break-words">{{ $log->door->name }}</h2>
                            <p @class([
                                'mt-0.5 text-sm break-words',
                                'text-ink' => $hasHolderName,
                                'text-ink-muted' => ! $hasHolderName,
                            ])>{{ $holderLabel }}</p>
                        </div>
                        @if ($log->granted)
                            <span class="status-badge status-badge-success shrink-0">
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                </svg>
                                Diterima
                            </span>
                        @else
                            <span class="status-badge status-badge-danger shrink-0">
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                                </svg>
                                Ditolak
                            </span>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-xs">
                        <span class="font-mono font-medium tabular-nums text-ink break-all">{{ $log->card_uid }}</span>
                        <time
                            datetime="{{ $log->accessed_at->toIso8601String() }}"
                            class="tabular-nums text-ink-muted"
                        >{{ $log->accessed_at->timezone(config('app.timezone'))->format('Y-m-d H:i:s') }}</time>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Desktop table --}}
        <div class="surface mt-5 hidden overflow-hidden md:block">
            <table class="w-full text-start text-sm">
                <thead class="border-b border-border-subtle text-ink-muted">
                    <tr>
                        <th scope="col" class="px-5 py-3.5 text-start font-medium">Waktu</th>
                        <th scope="col" class="px-4 py-3.5 text-start font-medium">Pintu</th>
                        <th scope="col" class="px-4 py-3.5 text-start font-medium">Pemilik</th>
                        <th scope="col" class="px-4 py-3.5 text-start font-medium">UID</th>
                        <th scope="col" class="px-5 py-3.5 text-start font-medium">Hasil</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @foreach ($logs as $log)
                        @php($holderLabel = $log->card ? ($log->card->holder_name ?: 'Tanpa nama') : 'Kartu tidak terdaftar')
                        @php($hasHolderName = filled($log->card?->holder_name))
                        <tr>
                            <td class="px-5 py-3.5 tabular-nums text-ink-secondary">
                                <time datetime="{{ $log->accessed_at->toIso8601String() }}">
                                    {{ $log->accessed_at->timezone(config('app.timezone'))->format('Y-m-d H:i:s') }}
                                </time>
                            </td>
                            <td class="px-4 py-3.5 font-medium text-ink">{{ $log->door->name }}</td>
                            <td @class([
                                'px-4 py-3.5',
                                'text-ink' => $hasHolderName,
                                'text-ink-muted' => ! $hasHolderName,
                            ])>{{ $holderLabel }}</td>
                            <td class="px-4 py-3.5 font-mono text-xs tabular-nums text-ink">{{ $log->card_uid }}</td>
                            <td class="px-5 py-3.5">
                                @if ($log->granted)
                                    <span class="status-badge status-badge-success">
                                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                        </svg>
                                        Diterima
                                    </span>
                                @else
                                    <span class="status-badge status-badge-danger">
                                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                                        </svg>
                                        Ditolak
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-5">{{ $logs->links('components.pagination') }}</div>
    @endif
</x-layouts.app>
