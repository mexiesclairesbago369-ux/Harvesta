@if ($paginator->hasPages())
    @php
        $link = 'inline-flex h-10 min-w-10 items-center justify-center rounded-md border border-line bg-white px-3 text-sm font-medium text-ink motion-safe:transition-colors motion-safe:duration-150 hover:bg-forest-soft';
        $disabled = 'inline-flex h-10 min-w-10 items-center justify-center rounded-md border border-line bg-ivory px-3 text-sm font-medium text-muted/60';
    @endphp
    <nav role="navigation" aria-label="Pagination" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between" data-print-hide>
        <p class="num text-sm text-muted">
            Showing {{ number_format($paginator->firstItem()) }}–{{ number_format($paginator->lastItem()) }}
            of {{ number_format($paginator->total()) }}
        </p>

        <ul class="flex flex-wrap items-center gap-1.5">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="{{ $disabled }}" aria-disabled="true">Previous</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $link }}">Previous</a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="hidden sm:block"><span class="px-1.5 text-muted" aria-hidden="true">…</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li class="hidden sm:block">
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="num inline-flex h-10 min-w-10 items-center justify-center rounded-md border border-forest/20 bg-forest-soft px-3 text-sm font-semibold text-forest">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="num {{ $link }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $link }}">Next</a>
                @else
                    <span class="{{ $disabled }}" aria-disabled="true">Next</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
