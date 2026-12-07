<x-layouts.app title="Kartu">
    <div class="flex items-center justify-between gap-4">
        <h1 class="text-xl font-semibold">Kartu</h1>
        <a href="{{ route('cards.create') }}" class="rounded-md bg-[#1b1b18] px-4 py-2 text-sm text-white dark:bg-[#eeeeec] dark:text-[#1C1C1A]">Tambah kartu</a>
    </div>
    <div class="surface mt-6 overflow-x-auto px-4">
    <table class="w-full text-left text-sm">
        <thead class="text-[#706f6c] dark:text-[#A1A09A]">
            <tr>
                <th class="py-2 font-medium">UID</th>
                <th class="py-2 font-medium">Pemilik</th>
                <th class="py-2 font-medium">Status</th>
                <th class="py-2 font-medium">Pintu</th>
                <th class="py-2"></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($cards as $card)
                <tr class="border-t border-[#e3e3e0] dark:border-[#3E3E3A]">
                    <td class="py-3">{{ $card->uid }}</td>
                    <td class="py-3">{{ $card->holder_name ?: '—' }}</td>
                    <td class="py-3">{{ $card->is_active ? 'Aktif' : 'Diblokir' }}</td>
                    <td class="py-3">{{ $card->doors->pluck('name')->join(', ') ?: '—' }}</td>
                    <td class="py-3 text-right">
                        <a href="{{ route('cards.edit', $card) }}">Ubah</a>
                        <form method="POST" action="{{ route('cards.destroy', $card) }}" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="ml-3 text-[#F53003]">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-6 text-[#706f6c]">Belum ada kartu.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    </div>
</x-layouts.app>
