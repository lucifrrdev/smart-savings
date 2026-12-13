@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman"
         class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

        {{-- Informasi jumlah data --}}
        <p class="text-xs sm:text-sm text-gray-600 dark:text-zinc-400">
            Menampilkan
            @if ($paginator->firstItem())
                <span class="font-semibold text-gray-900 dark:text-zinc-200">{{ $paginator->firstItem() }}</span>
                &ndash;
                <span class="font-semibold text-gray-900 dark:text-zinc-200">{{ $paginator->lastItem() }}</span>
            @else
                <span class="font-semibold text-gray-900 dark:text-zinc-200">{{ $paginator->count() }}</span>
            @endif
            dari
            <span class="font-semibold text-gray-900 dark:text-zinc-200">{{ $paginator->total() }}</span>
            data
        </p>

        <div class="flex items-center justify-between gap-2 sm:justify-end">
            {{-- Tombol Sebelumnya --}}
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="Sebelumnya"
                      class="inline-flex items-center gap-2 rounded-xl border border-gray-200 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-3 sm:px-4 py-2 text-xs sm:text-sm font-semibold text-gray-400 dark:text-zinc-500 cursor-not-allowed select-none">
                    <i class="fa-solid fa-chevron-left text-[10px]"></i>
                    Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya"
                   class="inline-flex items-center gap-2 rounded-xl border border-gray-200 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-3 sm:px-4 py-2 text-xs sm:text-sm font-semibold text-gray-700 dark:text-zinc-200 hover:bg-gray-50 dark:hover:bg-zinc-700/80 hover:border-gray-300 dark:hover:border-zinc-600 focus:outline-none focus:ring-2 focus:ring-[#f53003]/40 dark:focus:ring-[#f53003]/50 transition-all">
                    <i class="fa-solid fa-chevron-left text-[10px]"></i>
                    Sebelumnya
                </a>
            @endif

            {{-- Indikator halaman (mobile) --}}
            <span class="sm:hidden text-xs font-semibold text-gray-600 dark:text-zinc-400 px-1">
                Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}
            </span>

            {{-- Nomor halaman (desktop) --}}
            <div class="hidden sm:flex items-center gap-1.5">
                @foreach ($elements as $element)
                    {{-- Pemisah "..." --}}
                    @if (is_string($element))
                        <span aria-disabled="true"
                              class="inline-flex items-center justify-center min-w-9 h-9 px-2 text-sm font-semibold text-gray-400 dark:text-zinc-500 cursor-default select-none">
                            {{ $element }}
                        </span>
                    @endif

                    {{-- Daftar nomor halaman --}}
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page"
                                      class="inline-flex items-center justify-center min-w-9 h-9 px-3 rounded-xl border border-transparent bg-[#f53003] text-white text-sm font-semibold shadow-[0_2px_8px_rgba(245,48,3,0.3)]">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" aria-label="Buka halaman {{ $page }}"
                                   class="inline-flex items-center justify-center min-w-9 h-9 px-3 rounded-xl border border-gray-200 dark:border-zinc-700 bg-white dark:bg-zinc-800 text-sm font-semibold text-gray-700 dark:text-zinc-200 hover:bg-gray-50 dark:hover:bg-zinc-700/80 hover:border-gray-300 dark:hover:border-zinc-600 focus:outline-none focus:ring-2 focus:ring-[#f53003]/40 dark:focus:ring-[#f53003]/50 transition-all">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            {{-- Tombol Selanjutnya --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Selanjutnya"
                   class="inline-flex items-center gap-2 rounded-xl border border-gray-200 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-3 sm:px-4 py-2 text-xs sm:text-sm font-semibold text-gray-700 dark:text-zinc-200 hover:bg-gray-50 dark:hover:bg-zinc-700/80 hover:border-gray-300 dark:hover:border-zinc-600 focus:outline-none focus:ring-2 focus:ring-[#f53003]/40 dark:focus:ring-[#f53003]/50 transition-all">
                    Selanjutnya
                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </a>
            @else
                <span aria-disabled="true" aria-label="Selanjutnya"
                      class="inline-flex items-center gap-2 rounded-xl border border-gray-200 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-3 sm:px-4 py-2 text-xs sm:text-sm font-semibold text-gray-400 dark:text-zinc-500 cursor-not-allowed select-none">
                    Selanjutnya
                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </span>
            @endif
        </div>
    </nav>
@endif
