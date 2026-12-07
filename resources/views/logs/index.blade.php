<x-layouts.app title="Log akses">
    <h1 class="text-xl font-semibold">Log akses</h1>
    <form method="GET" action="{{ route('logs.index') }}" class="mt-4 flex items-end gap-3 text-sm">
        <label>
            Pintu
            <select name="door" class="mt-1 block rounded-md border border-[#e3e3e0] bg-white px-3 py-2 dark:border-[#3E3E3A] dark:bg-[#161615]">
                <option value="">Semua</option>
                @foreach ($doors as $door)
                    <option value="{{ $door->id }}" @selected($selectedDoor === $door->id)>{{ $door->name }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="rounded-md border border-[#e3e3e0] bg-white px-4 py-2">Saring</button>
    </form>
    <div class="surface mt-6 overflow-x-auto px-4">
    <table class="w-full text-left text-sm">
        <thead class="text-[#706f6c] dark:text-[#A1A09A]">
            <tr>
                <th class="py-2 font-medium">Waktu</th>
                <th class="py-2 font-medium">Pintu</th>
                <th class="py-2 font-medium">UID</th>
                <th class="py-2 font-medium">Hasil</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($logs as $log)
                <tr class="border-t border-[#e3e3e0] dark:border-[#3E3E3A]">
                    <td class="py-3">{{ $log->accessed_at->timezone(config('app.timezone'))->format('Y-m-d H:i:s') }}</td>
                    <td class="py-3">{{ $log->door->name }}</td>
                    <td class="py-3">{{ $log->card_uid }}</td>
                    <td class="py-3">{{ $log->granted ? 'Diterima' : 'Ditolak' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="py-6 text-[#706f6c]">Belum ada tap.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
</x-layouts.app>
