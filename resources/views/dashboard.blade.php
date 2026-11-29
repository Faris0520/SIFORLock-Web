<x-layouts.app title="Ringkasan">
    <h1 class="text-xl font-semibold">Ringkasan</h1>
    <div class="mt-6 grid gap-4 sm:grid-cols-2">
        <section class="rounded-lg border border-[#e3e3e0] p-4 dark:border-[#3E3E3A]">
            <p class="text-sm text-[#706f6c] dark:text-[#A1A09A]">Kartu aktif</p>
            <p class="mt-2 text-3xl font-semibold">Aktif: {{ $activeCards }}</p>
        </section>
        <section class="rounded-lg border border-[#e3e3e0] p-4 dark:border-[#3E3E3A]">
            <p class="text-sm text-[#706f6c] dark:text-[#A1A09A]">Semua kartu</p>
            <p class="mt-2 text-3xl font-semibold">Total: {{ $totalCards }}</p>
        </section>
    </div>
</x-layouts.app>
