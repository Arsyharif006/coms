@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex flex-col sm:flex-row items-center justify-between gap-3">
        <div class="text-xs text-muted">
            Menampilkan
            <span class="font-semibold text-primarytext">{{ $paginator->firstItem() ?? 0 }}</span>
            –
            <span class="font-semibold text-primarytext">{{ $paginator->lastItem() ?? 0 }}</span>
            dari
            <span class="font-semibold text-gold">{{ $paginator->total() }}</span>
            data
        </div>

        <div class="flex items-center gap-1.5 flex-wrap">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <span class="px-3 py-1.5 text-xs rounded-lg bg-elevated/50 border border-borderdark/60 text-muted cursor-not-allowed">
                    ← Prev
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                   class="px-3 py-1.5 text-xs rounded-lg bg-elevated border border-borderdark text-secondarytext hover:text-gold hover:border-gold/50 transition">
                    ← Prev
                </a>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2.5 py-1.5 text-xs text-muted">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page"
                                  class="px-3 py-1.5 text-xs font-bold rounded-lg bg-gold text-black shadow shadow-gold/20">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}"
                               class="px-3 py-1.5 text-xs rounded-lg bg-elevated border border-borderdark text-secondarytext hover:text-gold hover:border-gold/50 transition">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                   class="px-3 py-1.5 text-xs rounded-lg bg-elevated border border-borderdark text-secondarytext hover:text-gold hover:border-gold/50 transition">
                    Next →
                </a>
            @else
                <span class="px-3 py-1.5 text-xs rounded-lg bg-elevated/50 border border-borderdark/60 text-muted cursor-not-allowed">
                    Next →
                </span>
            @endif
        </div>
    </nav>
@elseif ($paginator->total() > 0)
    <div class="text-xs text-muted">
        Menampilkan <span class="font-semibold text-primarytext">{{ $paginator->total() }}</span> data
    </div>
@endif
