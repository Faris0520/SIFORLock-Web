<x-layouts.app title="Ringkasan">
    <h1 class="text-2xl font-semibold tracking-tight">Ringkasan</h1>
    <div class="mt-8 grid gap-4 sm:grid-cols-2">
        <section class="surface px-6 py-6">
            <p class="text-sm text-[#3d4c5c]">Kartu aktif</p>
            <p class="mt-3 text-4xl font-semibold tabular-nums tracking-tight">Aktif: {{ $activeCards }}</p>
        </section>
        <section class="surface px-6 py-6">
            <p class="text-sm text-[#3d4c5c]">Semua kartu</p>
            <p class="mt-3 text-4xl font-semibold tabular-nums tracking-tight">Total: {{ $totalCards }}</p>
        </section>
    </div>
</x-layouts.app>
