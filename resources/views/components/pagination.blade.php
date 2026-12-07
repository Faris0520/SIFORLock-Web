@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="surface p-3.5 sm:px-5 sm:py-3.5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-center text-sm tabular-nums text-ink-muted sm:text-start">
                Menampilkan <span class="font-semibold text-ink">{{ $paginator->firstItem() }}</span>–<span class="font-semibold text-ink">{{ $paginator->lastItem() }}</span>
                dari <span class="font-semibold text-ink">{{ $paginator->total() }}</span> hasil
            </p>

            <div class="grid grid-cols-2 gap-3 sm:flex sm:items-center sm:gap-2">
                @if ($paginator->onFirstPage())
                    <span
                        aria-disabled="true"
                        class="btn-secondary opacity-50 cursor-not-allowed"
                    >Sebelumnya</span>
                @else
                    <a
                        href="{{ $paginator->previousPageUrl() }}"
                        rel="prev"
                        class="btn-secondary pressable"
                    >Sebelumnya</a>
                @endif

                <div class="hidden items-center gap-1 sm:flex">
                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span aria-disabled="true" class="inline-flex min-h-11 min-w-11 items-center justify-center px-2 text-sm text-ink-muted">{{ $element }}</span>
                        @endif

                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span
                                        aria-current="page"
                                        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg bg-ink px-3 text-sm font-semibold tabular-nums text-white"
                                    >{{ $page }}</span>
                                @else
                                    <a
                                        href="{{ $url }}"
                                        aria-label="Halaman {{ $page }}"
                                        class="pressable inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-border-input bg-white px-3 text-sm font-medium tabular-nums text-ink hover:bg-[#f3f6f9]"
                                    >{{ $page }}</a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach
                </div>

                @if ($paginator->hasMorePages())
                    <a
                        href="{{ $paginator->nextPageUrl() }}"
                        rel="next"
                        class="btn-secondary pressable"
                    >Berikutnya</a>
                @else
                    <span
                        aria-disabled="true"
                        class="btn-secondary opacity-50 cursor-not-allowed"
                    >Berikutnya</span>
                @endif
            </div>
        </div>
    </nav>
@endif
