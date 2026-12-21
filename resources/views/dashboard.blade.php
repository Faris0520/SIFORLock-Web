<x-layouts.app title="Ringkasan">
    <div class="space-y-6">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight text-ink sm:text-3xl">Ringkasan</h1>
            <p class="text-sm text-ink-muted">Buka pintu dari sini dan pantau kartu RFID terdaftar pada sistem kunci ruang dosen.</p>
        </div>

        <section class="surface p-5 sm:p-6" aria-labelledby="open-heading">
            <h2 id="open-heading" class="text-base font-semibold text-ink">Buka pintu</h2>
            <p class="mt-1 text-sm text-ink-muted">
                Perintah dikirim ke ESP32 pintu yang online dan tiba dalam beberapa detik. Setiap perintah dicatat atas nama akun yang menekannya.
            </p>

            <p id="open-error" role="alert" class="mt-4 hidden rounded-xl bg-danger-bg px-3.5 py-2.5 text-sm font-medium text-danger-text">
                Status pintu tidak bisa diperbarui. Periksa koneksi ke server atau muat ulang halaman.
            </p>

            @if ($doors->isEmpty())
                <div class="mt-4">
                    <p class="text-sm font-medium text-ink">Belum ada pintu.</p>
                    <p class="mt-1 max-w-md text-sm text-ink-muted">Tambahkan pintu dulu, lalu pasang ESP32-nya agar pintu bisa dibuka dari sini.</p>
                    <a href="{{ route('doors.create') }}" class="btn-primary pressable mt-4 w-full sm:w-auto">Tambah pintu</a>
                </div>
            @else
                <ul class="mt-4 divide-y divide-border-subtle border-t border-border-subtle">
                    @foreach ($doors as $door)
                        @php($device = \App\Support\DoorDevice::summary($door))
                        <li
                            class="py-4"
                            data-door="{{ $door->id }}"
                            data-door-name="{{ $door->name }}"
                            data-unlock-seconds="{{ $door->unlock_seconds }}"
                            data-open-url="{{ route('doors.open', $door) }}"
                        >
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="min-w-0 text-base font-semibold break-words text-ink">{{ $door->name }}</h3>
                                        <span data-badge @class([
                                            'status-badge',
                                            'status-badge-success' => $device['online'],
                                            'status-badge-warn' => ! $device['online'],
                                        ])>{{ $device['badge'] }}</span>
                                    </div>
                                    @if ($door->location)
                                        <p class="mt-0.5 text-sm break-words text-ink-muted">{{ $door->location }}</p>
                                    @endif
                                </div>
                                <button
                                    type="button"
                                    data-open
                                    aria-label="Buka pintu {{ $door->name }}"
                                    aria-describedby="open-note-{{ $door->id }}"
                                    class="btn-primary pressable w-full sm:w-auto"
                                    @disabled(! $device['can_open'])
                                >Buka pintu</button>
                            </div>

                            <p id="open-note-{{ $door->id }}" data-note @class(['mt-2 text-sm text-ink-muted', 'hidden' => $device['open_note'] === ''])>{{ $device['open_note'] }}</p>
                            <p data-result role="status" class="mt-2 text-sm font-medium text-ink empty:hidden"></p>
                            <p data-last data-empty="Belum ada perintah buka dari dashboard." class="mt-2 text-xs text-ink-muted">{{ $device['open']['summary'] ?? 'Belum ada perintah buka dari dashboard.' }}</p>
                        </li>
                    @endforeach
                </ul>

                <dialog
                    id="confirm-open-dialog"
                    class="confirm-dialog"
                    data-user="{{ auth()->user()->name }}"
                    aria-labelledby="confirm-open-title"
                    aria-describedby="confirm-open-message"
                >
                    <h2 id="confirm-open-title" data-title class="text-lg font-semibold text-ink">Buka pintu?</h2>
                    <p id="confirm-open-message" data-message class="mt-2 text-sm text-ink-muted"></p>
                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button type="button" data-cancel class="btn-secondary pressable w-full sm:w-auto">Batal</button>
                        <button type="button" data-submit class="btn-primary pressable w-full sm:w-auto">Buka pintu</button>
                    </div>
                </dialog>
            @endif
        </section>

        <div class="grid gap-4 sm:grid-cols-2">
            <section class="surface p-5 sm:p-6">
                <p class="text-sm font-medium text-ink-muted">Kartu aktif</p>
                <p class="mt-2.5 text-2xl font-semibold tabular-nums tracking-tight text-ink sm:text-3xl">Aktif: {{ $activeCards }}</p>
                <p class="mt-2 text-sm text-ink-muted">Kartu yang saat ini diizinkan membuka pintu terdaftar.</p>
            </section>

            <section class="surface p-5 sm:p-6">
                <p class="text-sm font-medium text-ink-muted">Semua kartu</p>
                <p class="mt-2.5 text-2xl font-semibold tabular-nums tracking-tight text-ink sm:text-3xl">Total: {{ $totalCards }}</p>
                <p class="mt-2 text-sm text-ink-muted">Mencakup kartu aktif maupun yang sedang diblokir.</p>
            </section>
        </div>

        <section class="surface p-5 sm:p-6">
            <h2 class="text-base font-semibold text-ink">Aksi cepat</h2>
            <p class="mt-1 text-sm text-ink-muted">Daftar kartu baru dari reader ESP32 atau pantau riwayat tap terbaru.</p>
            <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                <a href="{{ route('cards.create') }}" class="btn-primary pressable w-full sm:w-auto">Tambah kartu</a>
                <a href="{{ route('logs.index') }}" class="btn-secondary pressable w-full sm:w-auto">Lihat log akses</a>
            </div>
        </section>
    </div>

    @if ($doors->isNotEmpty())
        <script>
            (() => {
                const statusUrl = @json(route('devices.status'));
                const csrfToken = @json(csrf_token());
                const pollIntervalMs = 3000;
                const errorBox = document.getElementById('open-error');
                const dialog = document.getElementById('confirm-open-dialog');
                // id pintu -> id perintah yang sedang ditunggu jawabannya dari server
                const waiting = new Map();
                let targetRow = null;
                let triggerButton = null;

                function render(device) {
                    const row = document.querySelector(`[data-door="${device.id}"]`);
                    if (!row) return;

                    const badge = row.querySelector('[data-badge]');
                    badge.textContent = device.badge;
                    badge.classList.toggle('status-badge-success', device.online);
                    badge.classList.toggle('status-badge-warn', !device.online);

                    const note = row.querySelector('[data-note]');
                    note.textContent = device.open_note;
                    note.classList.toggle('hidden', device.open_note === '');

                    const last = row.querySelector('[data-last]');
                    last.textContent = device.open ? device.open.summary : last.dataset.empty;

                    const result = row.querySelector('[data-result]');
                    const watched = waiting.get(device.id);
                    if (watched !== undefined && device.open && device.open.id === watched) {
                        if (device.open.state === 'sent') {
                            waiting.delete(device.id);
                            result.textContent = 'Perintah buka sudah dikirim ke ESP32.';
                        } else if (device.open.state === 'expired') {
                            waiting.delete(device.id);
                            result.textContent = 'ESP32 tidak mengambil perintah. Periksa perangkat lalu coba lagi.';
                        }
                    }

                    const isWaiting = waiting.has(device.id);
                    const button = row.querySelector('[data-open]');
                    button.disabled = isWaiting || !device.can_open;
                    button.textContent = isWaiting ? 'Menunggu ESP32…' : 'Buka pintu';
                }

                async function refresh() {
                    try {
                        const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) throw new Error();
                        (await res.json()).devices.forEach(render);
                        errorBox.classList.add('hidden');
                    } catch (_) {
                        errorBox.classList.remove('hidden');
                    }
                }

                async function poll() {
                    if (!document.hidden) {
                        await refresh();
                    }
                    setTimeout(poll, pollIntervalMs);
                }

                async function sendOpen(row) {
                    const button = row.querySelector('[data-open]');
                    const result = row.querySelector('[data-result]');
                    const restore = () => {
                        button.disabled = false;
                        button.textContent = 'Buka pintu';
                    };

                    button.disabled = true;
                    button.textContent = 'Mengirim…';
                    result.textContent = 'Mengirim perintah…';

                    try {
                        const res = await fetch(row.dataset.openUrl, {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                        });

                        if (res.status === 429) {
                            result.textContent = 'Terlalu sering menekan tombol. Tunggu sebentar lalu coba lagi.';
                            restore();
                            return;
                        }
                        if (res.status === 401 || res.status === 419) {
                            result.textContent = 'Sesi berakhir. Muat ulang halaman lalu masuk lagi.';
                            restore();
                            return;
                        }

                        const data = await res.json();
                        if (!res.ok) {
                            result.textContent = data.message || 'Permintaan gagal. Muat ulang halaman lalu coba lagi.';
                            await refresh();
                            return;
                        }

                        waiting.set(data.id, data.open.id);
                        result.textContent = 'Menunggu ESP32…';
                        render(data);
                    } catch (_) {
                        result.textContent = 'Permintaan gagal. Periksa koneksi lalu coba lagi.';
                        restore();
                    }
                }

                document.querySelectorAll('[data-door]').forEach((row) => {
                    row.querySelector('[data-open]').addEventListener('click', (event) => {
                        targetRow = row;
                        triggerButton = event.currentTarget;
                        dialog.querySelector('[data-title]').textContent = `Buka ${row.dataset.doorName}?`;
                        dialog.querySelector('[data-message]').textContent =
                            `ESP32 membuka kunci selama ${row.dataset.unlockSeconds} detik setelah menerima perintah. `
                            + `Pembukaan ini dicatat atas nama ${dialog.dataset.user}.`;
                        dialog.showModal();
                        dialog.querySelector('[data-cancel]').focus();
                    });
                });

                dialog.querySelector('[data-submit]').addEventListener('click', () => {
                    const row = targetRow;
                    dialog.close();
                    if (row) sendOpen(row);
                });

                dialog.querySelector('[data-cancel]').addEventListener('click', () => dialog.close());

                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog) dialog.close();
                });

                dialog.addEventListener('close', () => {
                    targetRow = null;
                    if (triggerButton && triggerButton.isConnected && !triggerButton.disabled) {
                        triggerButton.focus();
                    }
                    triggerButton = null;
                });

                document.addEventListener('visibilitychange', () => {
                    if (!document.hidden) refresh();
                });

                setTimeout(poll, pollIntervalMs);
            })();
        </script>
    @endif
</x-layouts.app>
