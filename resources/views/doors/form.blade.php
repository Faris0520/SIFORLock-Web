<x-layouts.app :title="$door ? 'Ubah pintu' : 'Tambah pintu'">
    <div class="mx-auto max-w-xl space-y-5">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ $door ? 'Ubah pintu' : 'Tambah pintu' }}</h1>
            <p class="text-sm text-ink-muted">
                {{ $door ? 'Perbarui informasi dan durasi buka kunci pintu ini.' : 'Slug digunakan sebagai identitas permanen ESP32 pada endpoint API.' }}
            </p>
        </div>

        <form method="POST" action="{{ $door ? route('doors.update', $door) : route('doors.store') }}" class="surface space-y-5 p-5 sm:p-7">
            @csrf
            @if ($door)
                @method('PUT')
            @endif

            <div>
                <label for="door-name" class="block text-sm font-medium text-ink">Nama</label>
                <input
                    id="door-name"
                    name="name"
                    type="text"
                    value="{{ old('name', $door->name ?? '') }}"
                    placeholder="Ruang Dosen Lantai 2"
                    required
                    @if ($errors->has('name')) aria-invalid="true" aria-describedby="door-name-error" @endif
                    class="field-input mt-1.5"
                >
                @error('name')
                    <p id="door-name-error" role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            @if ($door)
                <div class="space-y-1.5 rounded-xl bg-[#f3f6f9] p-3.5 text-sm">
                    <p class="font-medium text-ink">Slug tetap: <span class="font-mono">{{ $door->slug }}</span></p>
                    <p class="text-xs text-ink-muted break-all">Alamat ESP32: <span class="font-mono">/api/v1/doors/{{ $door->slug }}/sync</span></p>
                </div>
            @else
                <div>
                    <label for="door-slug" class="block text-sm font-medium text-ink">Slug</label>
                    <input
                        id="door-slug"
                        name="slug"
                        type="text"
                        value="{{ old('slug') }}"
                        required
                        placeholder="pintu-1"
                        @if ($errors->has('slug')) aria-invalid="true" aria-describedby="door-slug-error" @else aria-describedby="door-slug-hint" @endif
                        class="field-input mt-1.5 font-mono"
                    >
                    <p id="door-slug-hint" class="mt-1.5 text-xs text-ink-muted">Gunakan huruf kecil, angka, dan tanda hubung. Tidak dapat diubah setelah dibuat.</p>
                    @error('slug')
                        <p id="door-slug-error" role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <div>
                <label for="door-location" class="block text-sm font-medium text-ink">Lokasi (opsional)</label>
                <input
                    id="door-location"
                    name="location"
                    type="text"
                    value="{{ old('location', $door->location ?? '') }}"
                    placeholder="Gedung B, Lantai 2"
                    class="field-input mt-1.5"
                >
            </div>

            <div>
                <label for="door-unlock-seconds" class="block text-sm font-medium text-ink">Lama terbuka (detik)</label>
                <input
                    id="door-unlock-seconds"
                    name="unlock_seconds"
                    type="number"
                    inputmode="numeric"
                    min="1"
                    max="255"
                    value="{{ old('unlock_seconds', $door->unlock_seconds ?? 5) }}"
                    required
                    class="field-input mt-1.5 tabular-nums"
                >
                <p class="mt-1.5 text-xs text-ink-muted">Rentang 1 sampai 255 detik sebelum kunci mengunci kembali.</p>
            </div>

            <div>
                <input type="hidden" name="is_active" value="0">
                <label class="flex min-h-11 items-center gap-3 text-sm text-ink">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $door->is_active ?? true)) class="h-5 w-5 shrink-0 rounded border-border-input accent-ink">
                    <span>Pintu aktif (izinkan kartu terdaftar membuka pintu)</span>
                </label>
            </div>

            <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:items-center">
                <a href="{{ route('doors.index') }}" class="btn-secondary pressable w-full sm:w-auto">Batal</a>
                <button type="submit" class="btn-primary pressable w-full sm:w-auto">Simpan</button>
            </div>
        </form>
    </div>
</x-layouts.app>
