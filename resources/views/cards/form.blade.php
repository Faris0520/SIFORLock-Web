<x-layouts.app :title="$card ? 'Ubah kartu' : 'Tambah kartu'">
    <div class="max-w-lg space-y-6">
        <h1 class="text-xl font-semibold">{{ $card ? 'Ubah kartu' : 'Tambah kartu' }}</h1>

        @if (! $card && $doors->isNotEmpty())
            <section class="surface space-y-3 p-4 text-sm" id="enroll-panel">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-medium">Scan kartu dari reader</h2>
                        <p class="text-xs text-[#706f6c]">Pilih pintu, tekan tombol scan, lalu tempelkan kartu pada reader ESP32.</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-end gap-2">
                    <label class="flex-1 text-xs">
                        Reader pintu
                        <select id="enroll-door-id" class="mt-1 w-full rounded-md border border-[#e3e3e0] bg-white px-3 py-2 text-sm">
                            @foreach ($doors as $door)
                                <option value="{{ $door->id }}">{{ $door->name }} ({{ $door->slug }})</option>
                            @endforeach
                        </select>
                    </label>
                    <button
                        type="button"
                        id="enroll-start-btn"
                        class="rounded-md bg-[#1b1b18] px-4 py-2 text-sm text-white"
                    >Scan kartu</button>
                    <button
                        type="button"
                        id="enroll-cancel-btn"
                        class="hidden rounded-md border border-[#e3e3e0] bg-white px-4 py-2 text-sm text-[#1c2430]"
                    >Batal</button>
                </div>

                <label class="flex items-center gap-2 text-xs text-[#3d4c5c]">
                    <input type="checkbox" id="enroll-auto-save">
                    Langsung simpan ke database begitu kartu ditempel
                </label>

                <div id="enroll-status" class="hidden rounded-md px-3 py-2 text-sm"></div>
            </section>
        @endif

        <form id="card-form" method="POST" action="{{ $card ? route('cards.update', $card) : route('cards.store') }}" class="space-y-4">
            @csrf
            @if ($card)
                @method('PUT')
            @endif
            <label class="block text-sm">
                UID
                <input id="card-uid-input" name="uid" value="{{ old('uid', $card->uid ?? '') }}" required placeholder="04:18:C5:82:5F:2B:80" class="mt-1 w-full rounded-md border border-[#e3e3e0] bg-white px-3 py-2 uppercase dark:border-[#3E3E3A] dark:bg-[#161615]">
                <span class="mt-1 block text-[#706f6c] dark:text-[#A1A09A]">Titik dua boleh dipakai. Yang disimpan tanpa pemisah.</span>
            </label>
            @error('uid')
                <p class="text-sm text-[#F53003]">{{ $message }}</p>
            @enderror
            <label class="block text-sm">
                Nama pemilik
                <input id="card-holder-input" name="holder_name" value="{{ old('holder_name', $card->holder_name ?? '') }}" class="mt-1 w-full rounded-md border border-[#e3e3e0] bg-white px-3 py-2 dark:border-[#3E3E3A] dark:bg-[#161615]">
            </label>
            <fieldset class="space-y-2 text-sm">
                <legend>Pintu yang boleh dibuka</legend>
                @forelse ($doors as $door)
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="door_ids[]" value="{{ $door->id }}" @checked(in_array($door->id, old('door_ids', $card ? $card->doors->pluck('id')->all() : []), false))>
                        {{ $door->name }}
                    </label>
                @empty
                    <p class="text-[#706f6c]">Belum ada pintu. Kartu ini tidak akan membuka pintu mana pun.</p>
                @endforelse
            </fieldset>
            <input type="hidden" name="is_active" value="0">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $card->is_active ?? true))>
                Kartu aktif
            </label>
            <button type="submit" class="rounded-md bg-[#1b1b18] px-4 py-2 text-sm text-white dark:bg-[#eeeeec] dark:text-[#1C1C1A]">Simpan</button>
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
                const uidInput = document.getElementById('card-uid-input');
                const holderInput = document.getElementById('card-holder-input');
                const cardForm = document.getElementById('card-form');

                let pollTimer = null;
                let activeDoorId = null;
                let activeDoorName = '';

                function setStatus(message, tone) {
                    statusBox.textContent = message;
                    statusBox.className = 'rounded-md px-3 py-2 text-sm ' + (
                        tone === 'success'
                            ? 'bg-emerald-50 text-emerald-900 border border-emerald-200'
                            : tone === 'error'
                                ? 'bg-red-50 text-red-800 border border-red-200'
                                : 'bg-amber-50 text-amber-900 border border-amber-200'
                    );
                }

                function stopPolling() {
                    if (pollTimer !== null) {
                        clearInterval(pollTimer);
                        pollTimer = null;
                    }
                    startBtn.disabled = false;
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
                            setStatus(`Tempelkan kartu pada reader ${activeDoorName}... (sisa ${data.remaining_seconds} detik)`, 'waiting');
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
                            setStatus(`Kartu ${data.uid} berhasil terbaca!`, 'success');

                            if (autoSaveCheckbox.checked) {
                                setStatus(`Kartu ${data.uid} berhasil terbaca! Menyimpan ke database...`, 'success');
                                cardForm.requestSubmit();
                            } else {
                                holderInput.focus();
                            }
                            return;
                        }

                        // idle / expired
                        activeDoorId = null;
                        stopPolling();
                        setStatus('Waktu scan habis. Tekan "Scan kartu" untuk mencoba lagi.', 'error');
                    } catch (_) {
                        // Biarkan polling berikutnya mencoba lagi
                    }
                }

                startBtn.addEventListener('click', async () => {
                    const doorId = Number(doorSelect.value);
                    startBtn.disabled = true;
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
                            throw new Error('Gagal memulai mode scan.');
                        }

                        const data = await res.json();
                        activeDoorId = data.door_id;
                        activeDoorName = data.door_name;

                        cancelBtn.classList.remove('hidden');
                        setStatus(`Tempelkan kartu pada reader ${activeDoorName}... (sisa ${data.remaining_seconds} detik)`, 'waiting');

                        pollTimer = setInterval(pollStatus, 1000);
                    } catch (err) {
                        stopPolling();
                        setStatus(err.message || 'Gagal memulai mode scan.', 'error');
                    }
                });

                cancelBtn.addEventListener('click', async () => {
                    await cancelEnrollment();
                    statusBox.classList.add('hidden');
                });
            })();
        </script>
    @endif
</x-layouts.app>
