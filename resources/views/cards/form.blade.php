@php
    $autoEnroll = $autoEnroll ?? false;
    $enrollTtlSeconds = $enrollTtlSeconds ?? \App\Support\CardEnrollment::TTL_SECONDS;
    $singleDoor = ! $card && $doors->count() === 1 ? $doors->first() : null;
@endphp

<x-layouts.app :title="$card ? 'Ubah kartu' : 'Tambah kartu'">
    <div class="mx-auto max-w-xl space-y-5">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ $card ? 'Ubah kartu' : 'Tambah kartu' }}</h1>
            <p class="text-sm text-ink-muted">
                {{ $card ? 'Perbarui data pemilik, status aktif, atau daftar pintu yang boleh dibuka.' : 'Tempelkan kartu pada reader RFID untuk mengisi UID otomatis, atau ketik manual.' }}
            </p>
        </div>

        @if (! $card && $doors->isNotEmpty())
            <section class="surface space-y-4 p-5 sm:p-6" id="enroll-panel">
                <div class="space-y-1">
                    <h2 class="text-base font-semibold text-ink">Tempelkan kartu ke reader RFID</h2>
                    <p class="text-sm text-ink-muted">
                        @if ($singleDoor)
                            Mode scan langsung aktif untuk reader {{ $singleDoor->name }}. Cukup tempelkan kartu, UID akan terisi otomatis.
                        @else
                            Mode scan langsung aktif untuk semua reader. Cukup tempelkan kartu pada salah satu reader, atau pilih reader tertentu di bawah.
                        @endif
                    </p>
                </div>

                <div
                    id="enroll-status"
                    @class([
                        'rounded-xl px-3.5 py-2.5 text-sm font-medium',
                        'bg-warn-bg text-warn-text' => $autoEnroll,
                        'hidden' => ! $autoEnroll,
                    ])
                >
                    @if ($autoEnroll)
                        @if ($singleDoor)
                            Tempelkan kartu pada reader {{ $singleDoor->name }} (sisa {{ $enrollTtlSeconds }} detik).
                        @else
                            Tempelkan kartu pada reader mana saja (sisa {{ $enrollTtlSeconds }} detik).
                        @endif
                    @endif
                </div>
                <div id="enroll-status-live" role="status" aria-live="polite" class="sr-only"></div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="min-w-0 flex-1">
                        <label for="enroll-door-id" class="block text-sm font-medium text-ink">Reader pintu</label>
                        <select id="enroll-door-id" class="field-input mt-1.5">
                            @if ($doors->count() > 1)
                                <option value="">Semua reader ({{ $doors->count() }} pintu)</option>
                            @endif
                            @foreach ($doors as $door)
                                <option value="{{ $door->id }}">{{ $door->name }} ({{ $door->slug }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-col gap-2 sm:flex-row sm:shrink-0">
                        <button type="button" id="enroll-start-btn" class="btn-primary pressable w-full sm:w-auto">
                            {{ $autoEnroll ? 'Menunggu kartu…' : 'Scan kartu' }}
                        </button>
                        <button type="button" id="enroll-cancel-btn" @class(['btn-secondary pressable w-full sm:w-auto', 'hidden' => ! $autoEnroll])>Batal</button>
                    </div>
                </div>

                <label class="flex min-h-11 items-center gap-3 text-sm text-ink">
                    <input type="checkbox" id="enroll-auto-save" class="h-5 w-5 shrink-0 rounded border-border-input accent-ink">
                    <span>Langsung simpan ke database begitu kartu ditempel</span>
                </label>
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
                const autoEnroll = @json($autoEnroll);
                const initialDoorId = @json($singleDoor?->id);
                const initialDoorName = @json($singleDoor ? $singleDoor->name : 'mana saja');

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
                let isWaiting = false;
                let activeDoorId = null;
                let activeDoorName = '';
                let isSubmittingForm = false;

                function selectedDoorId() {
                    return doorSelect.value === '' ? null : Number(doorSelect.value);
                }

                function waitingLabel(doorName, remainingSeconds) {
                    const target = doorName && doorName !== 'semua reader' && doorName !== 'mana saja'
                        ? `reader ${doorName}`
                        : 'reader mana saja';

                    return `Tempelkan kartu pada ${target} (sisa ${remainingSeconds} detik).`;
                }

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

                function checkDoorAccessCheckbox(doorId) {
                    if (!doorId) return;

                    const checkbox = cardForm.querySelector(`input[name="door_ids[]"][value="${doorId}"]`);
                    if (checkbox && !checkbox.checked) {
                        checkbox.checked = true;
                    }
                }

                function stopPolling(buttonLabel = 'Scan ulang') {
                    if (pollTimer !== null) {
                        clearInterval(pollTimer);
                        pollTimer = null;
                    }
                    isWaiting = false;
                    startBtn.disabled = false;
                    startBtn.textContent = buttonLabel;
                    cancelBtn.classList.add('hidden');
                }

                function beginPolling(doorId, doorName) {
                    if (pollTimer !== null) {
                        clearInterval(pollTimer);
                    }
                    isWaiting = true;
                    activeDoorId = doorId;
                    activeDoorName = doorName;
                    startBtn.disabled = true;
                    startBtn.textContent = 'Menunggu kartu…';
                    cancelBtn.classList.remove('hidden');
                    pollTimer = setInterval(pollStatus, 1000);
                }

                async function cancelEnrollment({ keepalive = false } = {}) {
                    const wasWaiting = isWaiting;
                    const doorId = activeDoorId;
                    activeDoorId = null;
                    stopPolling('Scan kartu');

                    if (!wasWaiting) return;

                    try {
                        await fetch(cancelUrl, {
                            method: 'DELETE',
                            keepalive,
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({ door_id: doorId }),
                        });
                    } catch (_) {
                        // Abaikan error jaringan saat cancel
                    }
                }

                async function startEnrollment() {
                    const doorId = selectedDoorId();
                    startBtn.disabled = true;
                    startBtn.textContent = 'Menyiapkan…';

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
                        beginPolling(data.door_id, data.door_name);
                        setStatus(waitingLabel(data.door_name, data.remaining_seconds), 'waiting');
                    } catch (err) {
                        stopPolling('Scan kartu');
                        setStatus(err.message || 'Gagal memulai mode scan. Periksa koneksi lalu coba lagi.', 'error');
                    }
                }

                async function pollStatus() {
                    if (!isWaiting) return;

                    try {
                        const url = activeDoorId !== null
                            ? `${statusUrl}?door_id=${encodeURIComponent(activeDoorId)}`
                            : statusUrl;

                        const res = await fetch(url, {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (!res.ok) return;

                        const data = await res.json();

                        if (data.status === 'waiting') {
                            setStatus(waitingLabel(activeDoorName, data.remaining_seconds), 'waiting', false);
                            return;
                        }

                        if (data.status === 'captured') {
                            const capturedDoorId = data.door_id ?? activeDoorId;
                            const capturedDoorName = data.door_name ?? (
                                activeDoorName && activeDoorName !== 'semua reader' && activeDoorName !== 'mana saja'
                                    ? activeDoorName
                                    : ''
                            );

                            activeDoorId = null;
                            stopPolling('Scan ulang');

                            if (data.already_exists) {
                                const holder = data.existing_holder ? ` (Pemilik: ${data.existing_holder})` : '';
                                setStatus(`Kartu ${data.uid} sudah terdaftar di database${holder}.`, 'error');
                                return;
                            }

                            uidInput.value = data.uid;
                            checkDoorAccessCheckbox(capturedDoorId);

                            const fromDoor = capturedDoorName ? ` dari ${capturedDoorName}` : '';
                            setStatus(`Kartu ${data.uid} terbaca${fromDoor}.`, 'success');

                            if (autoSaveCheckbox.checked) {
                                setStatus(`Kartu ${data.uid} terbaca${fromDoor}. Menyimpan ke database…`, 'success');
                                isSubmittingForm = true;
                                cardForm.requestSubmit();
                            } else {
                                holderInput.focus();
                            }
                            return;
                        }

                        activeDoorId = null;
                        stopPolling('Scan ulang');
                        setStatus('Waktu scan habis. Tekan Scan ulang untuk menempelkan kartu lagi.', 'error');
                    } catch (_) {
                        // Biarkan polling berikutnya mencoba lagi
                    }
                }

                startBtn.addEventListener('click', startEnrollment);

                doorSelect.addEventListener('change', async () => {
                    if (isWaiting) {
                        await cancelEnrollment();
                    }
                    await startEnrollment();
                });

                cancelBtn.addEventListener('click', async () => {
                    await cancelEnrollment();
                    statusBox.classList.add('hidden');
                    if (statusLive) {
                        statusLive.textContent = 'Mode scan dibatalkan.';
                    }
                });

                cardForm.addEventListener('submit', () => {
                    isSubmittingForm = true;
                });

                window.addEventListener('pagehide', () => {
                    if (isWaiting && !isSubmittingForm) {
                        cancelEnrollment({ keepalive: true });
                    }
                });

                if (autoEnroll) {
                    beginPolling(initialDoorId, initialDoorName);
                }
            })();
        </script>
    @endif
</x-layouts.app>
