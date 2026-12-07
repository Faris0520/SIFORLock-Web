<x-layouts.app title="Pintu">
    <div class="flex items-center justify-between gap-4">
        <h1 class="text-xl font-semibold">Pintu</h1>
        <a href="{{ route('doors.create') }}" class="rounded-md bg-[#1b1b18] px-4 py-2 text-sm text-white dark:bg-[#eeeeec] dark:text-[#1C1C1A]">Tambah pintu</a>
    </div>
    <div class="surface mt-6 overflow-x-auto px-4">
    <table class="w-full text-left text-sm">
        <thead class="text-[#706f6c] dark:text-[#A1A09A]">
            <tr>
                <th class="py-2 font-medium">Nama</th>
                <th class="py-2 font-medium">Slug</th>
                <th class="py-2 font-medium">Buka</th>
                <th class="py-2 font-medium">Sinkron</th>
                <th class="py-2"></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($doors as $door)
                <tr class="border-t border-[#e3e3e0] dark:border-[#3E3E3A]">
                    <td class="py-3">{{ $door->name }}</td>
                    <td class="py-3">{{ $door->slug }}</td>
                    <td class="py-3">{{ $door->unlock_seconds }} dtk</td>
                    <td class="py-3">{{ $door->needsAttention() ? 'Bermasalah' : 'Sinkron' }}</td>
                    <td class="py-3 text-right"><a href="{{ route('doors.edit', $door) }}">Ubah</a></td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-6 text-[#706f6c]">Belum ada pintu.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    </div>
</x-layouts.app>
