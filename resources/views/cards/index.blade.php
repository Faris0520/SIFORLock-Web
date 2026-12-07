<x-layouts.app title="Kartu">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink sm:text-3xl">Kartu</h1>
            <p class="mt-0.5 text-sm text-ink-muted">Daftar kartu RFID, pemilik, dan izin akses pintunya.</p>
        </div>
        <a href="{{ route('cards.create') }}" class="btn-primary pressable w-full sm:w-auto">Tambah kartu</a>
    </div>

    @if ($cards->isEmpty())
        <section class="surface mt-5 p-6 text-center sm:mt-6 sm:p-8">
            <h2 class="text-base font-semibold text-ink">Belum ada kartu</h2>
            <p class="mx-auto mt-1.5 max-w-md text-sm text-ink-muted">
                Daftarkan kartu RFID pertama dengan memindai dari reader ESP32 atau memasukkan UID secara manual.
            </p>
            <div class="mt-5">
                <a href="{{ route('cards.create') }}" class="btn-primary pressable w-full sm:w-auto">Tambah kartu</a>
            </div>
        </section>
    @else
        {{-- Mobile & small tablet card reflow (1 col on phone, 2 cols on sm) --}}
        <div class="mt-5 grid gap-3 sm:grid-cols-2 md:hidden">
            @foreach ($cards as $card)
                @php($confirmItem = $card->holder_name ? $card->uid . ' (' . $card->holder_name . ')' : $card->uid)
                <article class="surface flex flex-col justify-between gap-4 p-4">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="min-w-0 font-mono text-sm font-semibold tabular-nums text-ink break-all">{{ $card->uid }}</h2>
                            @if ($card->is_active)
                                <span class="status-badge status-badge-success shrink-0">
                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                    </svg>
                                    Aktif
                                </span>
                            @else
                                <span class="status-badge status-badge-danger shrink-0">
                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                                    </svg>
                                    Diblokir
                                </span>
                            @endif
                        </div>

                        <dl class="space-y-2 text-sm">
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-ink-muted">Pemilik</dt>
                                <dd class="mt-0.5 text-ink break-words">{{ $card->holder_name ?: 'Tanpa nama' }}</dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-ink-muted">Pintu</dt>
                                <dd class="mt-0.5 text-ink break-words">{{ $card->doors->pluck('name')->join(', ') ?: 'Belum diatur' }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <a href="{{ route('cards.edit', $card) }}" class="btn-secondary pressable w-full">Ubah</a>
                        <form
                            method="POST"
                            action="{{ route('cards.destroy', $card) }}"
                            data-confirm-delete
                            data-confirm-item="{{ $confirmItem }}"
                            data-confirm-message="Akses pintu untuk kartu ini ikut dihapus dan tidak dapat dikembalikan."
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger-outline pressable w-full">Hapus</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Desktop table --}}
        <div class="surface mt-6 hidden overflow-hidden md:block">
            <table class="w-full text-start text-sm">
                <thead class="border-b border-border-subtle text-ink-muted">
                    <tr>
                        <th scope="col" class="px-5 py-3.5 text-start font-medium">UID</th>
                        <th scope="col" class="px-4 py-3.5 text-start font-medium">Pemilik</th>
                        <th scope="col" class="px-4 py-3.5 text-start font-medium">Status</th>
                        <th scope="col" class="px-4 py-3.5 text-start font-medium">Pintu</th>
                        <th scope="col" class="px-5 py-3.5 text-end font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @foreach ($cards as $card)
                        @php($confirmItem = $card->holder_name ? $card->uid . ' (' . $card->holder_name . ')' : $card->uid)
                        <tr>
                            <td class="px-5 py-3.5 font-mono text-xs font-medium tabular-nums text-ink">{{ $card->uid }}</td>
                            <td class="px-4 py-3.5 text-ink">{{ $card->holder_name ?: 'Tanpa nama' }}</td>
                            <td class="px-4 py-3.5">
                                @if ($card->is_active)
                                    <span class="status-badge status-badge-success">
                                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                        </svg>
                                        Aktif
                                    </span>
                                @else
                                    <span class="status-badge status-badge-danger">
                                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                                        </svg>
                                        Diblokir
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-ink-secondary">{{ $card->doors->pluck('name')->join(', ') ?: 'Belum diatur' }}</td>
                            <td class="px-5 py-2.5 text-end">
                                <div class="inline-flex items-center justify-end gap-3">
                                    <a href="{{ route('cards.edit', $card) }}" class="btn-secondary pressable">Ubah</a>
                                    <form
                                        method="POST"
                                        action="{{ route('cards.destroy', $card) }}"
                                        data-confirm-delete
                                        data-confirm-item="{{ $confirmItem }}"
                                        data-confirm-message="Akses pintu untuk kartu ini ikut dihapus dan tidak dapat dikembalikan."
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger-outline pressable">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <dialog
            id="confirm-delete-dialog"
            class="confirm-dialog"
            aria-labelledby="confirm-delete-title"
            aria-describedby="confirm-delete-message"
        >
            <h2 id="confirm-delete-title" data-confirm-title class="text-lg font-semibold text-ink">Hapus kartu?</h2>
            <p id="confirm-delete-message" data-confirm-message class="mt-2 text-sm text-ink-muted">
                Akses pintu untuk kartu ini ikut dihapus dan tidak dapat dikembalikan.
            </p>
            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button type="button" data-confirm-cancel class="btn-secondary pressable w-full sm:w-auto">Batal</button>
                <button type="button" data-confirm-submit class="btn-danger-solid pressable w-full sm:w-auto">Hapus kartu</button>
            </div>
        </dialog>
    @endif
</x-layouts.app>
