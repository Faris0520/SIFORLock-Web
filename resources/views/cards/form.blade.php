<x-layouts.app :title="$card ? 'Ubah kartu' : 'Tambah kartu'">
    <div class="mx-auto max-w-xl space-y-5">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ $card ? 'Ubah kartu' : 'Tambah kartu' }}</h1>
            <p class="text-sm text-ink-muted">
                {{ $card ? 'Perbarui data pemilik, status aktif, atau daftar pintu yang boleh dibuka.' : 'Pindai kartu lewat reader ESP32 atau isi UID secara manual.' }}
            </p>
        </div>

        @if (! $card && $doors->isNotEmpty())
            <section class="surface space-y-4 p-5 sm:p-6" id="enroll-panel">
                <div class="space-y-1">
                    <h2 class="text-base font-semibold text-ink">Scan kartu dari reader</h2>
                    <p class="text-sm text-ink-muted">Pilih pintu, tekan Scan kartu, lalu tempelkan kartu pada reader ESP32.</p>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="min-w-0 flex-1">
                        <label for="enroll-door-id" class="block text-sm font-medium text-ink">Reader pintu</label>
                        <select id="enroll-door-id" class="field-input mt-1.5">
                            @foreach ($doors as $door)
                                <option value="{{ $door->id }}">{{ $door->name }} ({{ $door->slug }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-col gap-2 sm:flex-row sm:shrink-0">
                        <button type="button" id="enroll-start-btn" class="btn-primary pressable w-full sm:w-auto">Scan kartu</button>
                        <button type="button" id="enroll-cancel-btn" class="btn-secondary pressable hidden w-full sm:w-auto">Batal</button>
                    </div>
                </div>

                <label class="flex min-h-11 items-center gap-3 text-sm text-ink">
                    <input type="checkbox" id="enroll-auto-save" class="h-5 w-5 shrink-0 rounded border-border-input accent-ink">
                    <span>Langsung simpan ke database begitu kartu ditempel</span>
                </label>

                <div id="enroll-status" class="hidden rounded-xl px-3.5 py-2.5 text-sm font-medium"></div>
                <div id="enroll-status-live" role="status" aria-live="polite" class="sr-only"></div>
            </section>
        @endif

        <form id="card-form" method="POST" action="{{ $card ? route('cards.update', $card) : route('cards.store') }}" class="surface space-y-5 p-5 sm:p-7">
            @csrf
            @if ($card)
                @method('PUT')
            @endif

            <div>
                <label for="card-uid-input" class="block text-sm font-medium text-ink">UID</label>
                <input
                    id="card-uid-input"
                    name="uid"
                    type="text"
                    value="{{ old('uid', $card->uid ?? '') }}"
                    required
                    placeholder="04:18:C5:82:5F:2B:80"
                    autocomplete="off"
                    @if ($errors->has('uid')) aria-invalid="true" aria-describedby="card-uid-error" @else aria-describedby="card-uid-hint" @endif
                    class="field-input mt-1.5 font-mono uppercase tabular-nums"
                >
                <p id="card-uid-hint" class="mt-1.5 text-xs text-ink-muted">Titik dua boleh dipakai. Yang disimpan tanpa pemisah.</p>
                @error('uid')
                    <p id="card-uid-error" role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="card-holder-input" class="block text-sm font-medium text-ink">Nama pemilik (opsional)</label>
                <input
                    id="card-holder-input"
                    name="holder_name"
                    type="text"
                    value="{{ old('holder_name', $card->holder_name ?? '') }}"
                    placeholder="Dr. Budi Santoso"
                    class="field-input mt-1.5"
                >
            </div>

            <fieldset class="space-y-1">
                <legend class="text-sm font-medium text-ink">Pintu yang boleh dibuka</legend>
                @forelse ($doors as $door)
                    <label class="flex min-h-11 items-center gap-3 rounded-lg px-2 py-2 text-sm text-ink">
                        <input
                            type="checkbox"
                            name="door_ids[]"
                            value="{{ $door->id }}"
                            @checked(in_array($door->id, old('door_ids', $card ? $card->doors->pluck('id')->all() : []), false))
                            class="h-5 w-5 shrink-0 rounded border-border-input accent-ink"
                        >
                        <span class="min-w-0 break-words">{{ $door->name }}</span>
                    </label>
                @empty
                    <p class="pt-1 text-sm text-ink-muted">Belum ada pintu. Kartu ini tidak akan membuka pintu mana pun.</p>
                @endforelse
            </fieldset>

            <div class="border-t border-border-subtle pt-3">
                <input type="hidden" name="is_active" value="0">
                <label class="flex min-h-11 items-center gap-3 text-sm text-ink">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $card->is_active ?? true)) class="h-5 w-5 shrink-0 rounded border-border-input accent-ink">
                    <span>Kartu aktif (diizinkan membuka pintu terpilih)</span>
                </label>
            </div>

            <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:items-center">
                <a href="{{ route('cards.index') }}" class="btn-secondary pressable w-full sm:w-auto">Batal</a>
                <button type="submit" class="btn-primary pressable w-full sm:w-auto">Simpan</button>
            </div>
        </form>
    </div>

    @if (! $card && $doors->isNotEmpty())
        <script>
            (() => {
                const startUrl = @json(route('cards.enroll.start'));
                const statusUrl = @json(route('cards.enroll.status'));
                const cancelUrl = @json(route('cards.enroll.cancel'));
                const csrfToken = @json(csrf_token());

                const doorSelect = document.getElementById('enroll-door-id');
                const startBtn = document.getElementById('enroll-start-btn');
                const cancelBtn = document.getElementById('enroll-cancel-btn');
                const autoSaveCheckbox = document.getElementById('enroll-auto-save');
                const statusBox = document.getElementById('enroll-status');
                const statusLive = document.getElementById('enroll-status-live');
                const uidInput = document.getElementById('card-uid-input');
                const holderInput = document.getElementById('card-holder-input');
                const cardForm = document.getElementById('card-form');

                let pollTimer = null;
                let activeDoorId = null;
                let activeDoorName = '';

                function setStatus(message, tone, announce = true) {
                    statusBox.textContent = message;
                    statusBox.className = 'rounded-xl px-3.5 py-2.5 text-sm font-medium ' + (
                        tone === 'success'
                            ? 'bg-success-bg text-success-text'
                            : tone === 'error'
                                ? 'bg-danger-bg text-danger-text'
                                : 'bg-warn-bg text-warn-text'
                    );

                    if (announce && statusLive) {
                        statusLive.textContent = message;
                    }
                }

                function stopPolling() {
                    if (pollTimer !== null) {
                        clearInterval(pollTimer);
                        pollTimer = null;
                    }
                    startBtn.disabled = false;
                    startBtn.textContent = 'Scan kartu';
                    doorSelect.disabled = false;
                    cancelBtn.classList.add('hidden');
                }

                async function cancelEnrollment() {
                    const doorId = activeDoorId;
                    activeDoorId = null;
                    stopPolling();

                    if (!doorId) return;

                    try {
                        await fetch(cancelUrl, {
                            method: 'DELETE',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({ door_id: Number(doorId) }),
                        });
                    } catch (_) {
                        // Abaikan error jaringan saat cancel
                    }
                }

                async function pollStatus() {
                    if (!activeDoorId) return;

                    try {
                        const res = await fetch(`${statusUrl}?door_id=${encodeURIComponent(activeDoorId)}`, {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (!res.ok) return;

                        const data = await res.json();

                        if (data.status === 'waiting') {
                            setStatus(`Tempelkan kartu pada reader ${activeDoorName} (sisa ${data.remaining_seconds} detik).`, 'waiting', false);
                            return;
                        }

                        if (data.status === 'captured') {
                            activeDoorId = null;
                            stopPolling();

                            if (data.already_exists) {
                                const holder = data.existing_holder ? ` (Pemilik: ${data.existing_holder})` : '';
                                setStatus(`Kartu ${data.uid} sudah terdaftar di database${holder}.`, 'error');
                                return;
                            }

                            uidInput.value = data.uid;
                            setStatus(`Kartu ${data.uid} terbaca.`, 'success');

                            if (autoSaveCheckbox.checked) {
                                setStatus(`Kartu ${data.uid} terbaca. Menyimpan ke database…`, 'success');
                                cardForm.requestSubmit();
                            } else {
                                holderInput.focus();
                            }
                            return;
                        }

                        activeDoorId = null;
                        stopPolling();
                        setStatus('Waktu scan habis. Pilih Scan kartu untuk mencoba lagi.', 'error');
                    } catch (_) {
                        // Biarkan polling berikutnya mencoba lagi
                    }
                }

                startBtn.addEventListener('click', async () => {
                    const doorId = Number(doorSelect.value);
                    startBtn.disabled = true;
                    startBtn.textContent = 'Memindai…';
                    doorSelect.disabled = true;

                    try {
                        const res = await fetch(startUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({ door_id: doorId }),
                        });

                        if (!res.ok) {
                            throw new Error('Gagal memulai mode scan. Periksa koneksi lalu coba lagi.');
                        }

                        const data = await res.json();
                        activeDoorId = data.door_id;
                        activeDoorName = data.door_name;

                        cancelBtn.classList.remove('hidden');
                        setStatus(`Tempelkan kartu pada reader ${activeDoorName} (sisa ${data.remaining_seconds} detik).`, 'waiting');

                        pollTimer = setInterval(pollStatus, 1000);
                    } catch (err) {
                        stopPolling();
                        setStatus(err.message || 'Gagal memulai mode scan. Periksa koneksi lalu coba lagi.', 'error');
                    }
                });

                cancelBtn.addEventListener('click', async () => {
                    await cancelEnrollment();
                    statusBox.classList.add('hidden');
                    if (statusLive) {
                        statusLive.textContent = 'Mode scan dibatalkan.';
                    }
                });
            })();
        </script>
    @endif
</x-layouts.app>
