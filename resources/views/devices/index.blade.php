<x-layouts.app title="Perangkat">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-ink sm:text-3xl">Perangkat</h1>
        <p class="mt-0.5 text-sm text-ink-muted">Status ESP32 di setiap pintu. Perubahan kartu dikirim otomatis dalam beberapa detik.</p>
    </div>

    <p id="devices-error" role="alert" class="mt-4 hidden rounded-xl bg-danger-bg px-3.5 py-2.5 text-sm font-medium text-danger-text">
        Status tidak bisa diperbarui. Periksa koneksi ke server atau muat ulang halaman.
    </p>

    @if ($doors->isEmpty())
        <section class="surface mt-5 p-6 text-center sm:mt-6 sm:p-8">
            <h2 class="text-base font-semibold text-ink">Belum ada perangkat</h2>
            <p class="mx-auto mt-1.5 max-w-md text-sm text-ink-muted">Tambahkan pintu dulu, lalu pakai slug-nya di firmware ESP32.</p>
            <div class="mt-5">
                <a href="{{ route('doors.create') }}" class="btn-primary pressable w-full sm:w-auto">Tambah pintu</a>
            </div>
        </section>
    @else
        <div class="mt-5 space-y-4 sm:mt-6">
            @foreach ($doors as $door)
                @php($device = \App\Support\DoorDevice::summary($door))
                <section class="surface space-y-4 p-5 sm:p-6" data-device="{{ $door->id }}" data-sync-url="{{ route('devices.sync', $door) }}">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="min-w-0 text-base font-semibold break-words text-ink">{{ $door->name }}</h2>
                                <span data-badge @class([
                                    'status-badge',
                                    'status-badge-success' => $device['online'],
                                    'status-badge-warn' => ! $device['online'],
                                ])>{{ $device['badge'] }}</span>
                            </div>
                            <p class="mt-0.5 font-mono text-xs break-all text-ink-muted">{{ $door->slug }}</p>
                        </div>
                        <button
                            type="button"
                            data-sync
                            aria-label="Sinkronkan {{ $door->name }} sekarang"
                            class="btn-primary pressable w-full sm:w-auto"
                            @disabled(! $device['online'])
                        >Sinkronkan sekarang</button>
                    </div>

                    <p data-note @class(['text-sm text-ink-muted', 'hidden' => $device['note'] === ''])>{{ $device['note'] }}</p>
                    <p data-result role="status" class="text-sm font-medium text-ink empty:hidden"></p>

                    <dl class="grid grid-cols-2 gap-x-4 gap-y-3 border-t border-border-subtle pt-4 text-sm sm:grid-cols-3">
                        @foreach ($device['fields'] as $label => $value)
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-ink-muted">{{ $label }}</dt>
                                <dd data-field="{{ $label }}" class="mt-0.5 break-words tabular-nums text-ink">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endforeach
        </div>

        <script>
            (() => {
                const statusUrl = @json(route('devices.status'));
                const csrfToken = @json(csrf_token());
                const pollIntervalMs = 3000;
                // Lebih pendek dari masa berlaku permintaan di server, supaya permintaan
                // yang kedaluwarsa tidak terbaca sebagai sinkronisasi yang berhasil.
                const syncTimeoutMs = @json((\App\Support\DoorDevice::SYNC_REQUEST_TTL_SECONDS - 5) * 1000);
                const errorBox = document.getElementById('devices-error');
                const syncStartedAt = new Map();

                function render(device) {
                    const card = document.querySelector(`[data-device="${device.id}"]`);
                    if (!card) return;

                    const badge = card.querySelector('[data-badge]');
                    badge.textContent = device.badge;
                    badge.classList.toggle('status-badge-success', device.online);
                    badge.classList.toggle('status-badge-warn', !device.online);

                    const note = card.querySelector('[data-note]');
                    note.textContent = device.note;
                    note.classList.toggle('hidden', device.note === '');

                    card.querySelectorAll('[data-field]').forEach((field) => {
                        field.textContent = device.fields[field.dataset.field] ?? '-';
                    });

                    const result = card.querySelector('[data-result]');
                    if (syncStartedAt.has(device.id)) {
                        if (performance.now() - syncStartedAt.get(device.id) > syncTimeoutMs) {
                            syncStartedAt.delete(device.id);
                            result.textContent = 'ESP32 tidak menjawab. Periksa perangkat lalu coba lagi.';
                        } else if (!device.sync_pending) {
                            syncStartedAt.delete(device.id);
                            result.textContent = 'Sinkronisasi selesai.';
                        }
                    }

                    const isSyncing = syncStartedAt.has(device.id);
                    const button = card.querySelector('[data-sync]');
                    button.disabled = isSyncing || !device.online;
                    button.textContent = isSyncing ? 'Menyinkronkan…' : 'Sinkronkan sekarang';
                }

                async function poll() {
                    if (!document.hidden) {
                        try {
                            const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
                            if (!res.ok) throw new Error();
                            (await res.json()).devices.forEach(render);
                            errorBox.classList.add('hidden');
                        } catch (_) {
                            errorBox.classList.remove('hidden');
                        }
                    }
                    setTimeout(poll, pollIntervalMs);
                }

                document.querySelectorAll('[data-device]').forEach((card) => {
                    const button = card.querySelector('[data-sync]');
                    const result = card.querySelector('[data-result]');

                    button.addEventListener('click', async () => {
                        button.disabled = true;
                        result.textContent = 'Menunggu ESP32…';

                        try {
                            const res = await fetch(card.dataset.syncUrl, {
                                method: 'POST',
                                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                            });
                            const data = await res.json();
                            if (!res.ok) {
                                result.textContent = data.message || 'Permintaan gagal. Muat ulang halaman lalu coba lagi.';
                                return;
                            }
                            syncStartedAt.set(data.id, performance.now());
                            render(data);
                        } catch (_) {
                            button.disabled = false;
                            result.textContent = 'Permintaan gagal. Periksa koneksi lalu coba lagi.';
                        }
                    });
                });

                setTimeout(poll, pollIntervalMs);
            })();
        </script>
    @endif
</x-layouts.app>
