<x-layouts.app :title="$door ? 'Ubah pintu' : 'Tambah pintu'">
    <form method="POST" action="{{ $door ? route('doors.update', $door) : route('doors.store') }}" class="max-w-lg space-y-4">
        @csrf
        @if ($door)
            @method('PUT')
        @endif
        <h1 class="text-xl font-semibold">{{ $door ? 'Ubah pintu' : 'Tambah pintu' }}</h1>
        <label class="block text-sm">
            Nama
            <input name="name" value="{{ old('name', $door->name ?? '') }}" required class="mt-1 w-full rounded-md border border-[#e3e3e0] bg-white px-3 py-2 dark:border-[#3E3E3A] dark:bg-[#161615]">
        </label>
        @error('name')
            <p class="text-sm text-[#F53003]">{{ $message }}</p>
        @enderror
        @if ($door)
            <p class="text-sm">Slug tetap: {{ $door->slug }}</p>
            <p class="text-sm text-[#706f6c]">Alamat ESP32: /api/v1/doors/{{ $door->slug }}/sync</p>
        @else
            <label class="block text-sm">
                Slug
                <input name="slug" value="{{ old('slug') }}" required placeholder="pintu-1" class="mt-1 w-full rounded-md border border-[#e3e3e0] bg-white px-3 py-2 dark:border-[#3E3E3A] dark:bg-[#161615]">
            </label>
            @error('slug')
                <p class="text-sm text-[#F53003]">{{ $message }}</p>
            @enderror
        @endif
        <label class="block text-sm">
            Lokasi
            <input name="location" value="{{ old('location', $door->location ?? '') }}" class="mt-1 w-full rounded-md border border-[#e3e3e0] bg-white px-3 py-2 dark:border-[#3E3E3A] dark:bg-[#161615]">
        </label>
        <label class="block text-sm">
            Lama terbuka (detik)
            <input name="unlock_seconds" type="number" min="1" max="255" value="{{ old('unlock_seconds', $door->unlock_seconds ?? 5) }}" required class="mt-1 w-full rounded-md border border-[#e3e3e0] bg-white px-3 py-2 dark:border-[#3E3E3A] dark:bg-[#161615]">
        </label>
        <input type="hidden" name="is_active" value="0">
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $door->is_active ?? true))>
            Pintu aktif
        </label>
        <button type="submit" class="rounded-md bg-[#1b1b18] px-4 py-2 text-sm text-white dark:bg-[#eeeeec] dark:text-[#1C1C1A]">Simpan</button>
    </form>
</x-layouts.app>
