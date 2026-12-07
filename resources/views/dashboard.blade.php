<x-layouts.app title="Ringkasan">
    <div class="space-y-6">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight text-ink sm:text-3xl">Ringkasan</h1>
            <p class="text-sm text-ink-muted">Status kartu RFID terdaftar pada sistem kunci ruang dosen.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <section class="surface p-5 sm:p-6">
                <p class="text-sm font-medium text-ink-muted">Kartu aktif</p>
                <p class="mt-2.5 text-2xl font-semibold tabular-nums tracking-tight text-ink sm:text-3xl">Aktif: {{ $activeCards }}</p>
                <p class="mt-2 text-sm text-ink-muted">Kartu yang saat ini diizinkan membuka pintu terdaftar.</p>
            </section>

            <section class="surface p-5 sm:p-6">
                <p class="text-sm font-medium text-ink-muted">Semua kartu</p>
                <p class="mt-2.5 text-2xl font-semibold tabular-nums tracking-tight text-ink sm:text-3xl">Total: {{ $totalCards }}</p>
                <p class="mt-2 text-sm text-ink-muted">Mencakup kartu aktif maupun yang sedang diblokir.</p>
            </section>
        </div>

        <section class="surface p-5 sm:p-6">
            <h2 class="text-base font-semibold text-ink">Aksi cepat</h2>
            <p class="mt-1 text-sm text-ink-muted">Daftar kartu baru dari reader ESP32 atau pantau riwayat tap terbaru.</p>
            <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                <a href="{{ route('cards.create') }}" class="btn-primary pressable w-full sm:w-auto">Tambah kartu</a>
                <a href="{{ route('logs.index') }}" class="btn-secondary pressable w-full sm:w-auto">Lihat log akses</a>
            </div>
        </section>
    </div>
</x-layouts.app>
