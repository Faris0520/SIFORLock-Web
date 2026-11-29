<x-layouts.app :title="$card ? 'Ubah kartu' : 'Tambah kartu'">
    <form method="POST" action="{{ $card ? route('cards.update', $card) : route('cards.store') }}" class="max-w-lg space-y-4">
        @csrf
        @if ($card)
            @method('PUT')
        @endif
        <h1 class="text-xl font-semibold">{{ $card ? 'Ubah kartu' : 'Tambah kartu' }}</h1>
        <label class="block text-sm">
            UID
            <input name="uid" value="{{ old('uid', $card->uid ?? '') }}" required placeholder="04:18:C5:82:5F:2B:80" class="mt-1 w-full rounded-md border border-[#e3e3e0] bg-white px-3 py-2 uppercase dark:border-[#3E3E3A] dark:bg-[#161615]">
            <span class="mt-1 block text-[#706f6c] dark:text-[#A1A09A]">Titik dua boleh dipakai. Yang disimpan tanpa pemisah.</span>
        </label>
        @error('uid')
            <p class="text-sm text-[#F53003]">{{ $message }}</p>
        @enderror
        <label class="block text-sm">
            Nama pemilik
            <input name="holder_name" value="{{ old('holder_name', $card->holder_name ?? '') }}" class="mt-1 w-full rounded-md border border-[#e3e3e0] bg-white px-3 py-2 dark:border-[#3E3E3A] dark:bg-[#161615]">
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
</x-layouts.app>
