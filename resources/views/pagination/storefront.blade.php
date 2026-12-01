@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex flex-col items-center justify-between gap-4 sm:flex-row">
        <p class="text-sm text-muted">
            Showing <span class="font-medium text-ink-900">{{ $paginator->firstItem() }}</span>
            to <span class="font-medium text-ink-900">{{ $paginator->lastItem() }}</span>
            of <span class="font-medium text-ink-900">{{ $paginator->total() }}</span> results
        </p>

        <ul class="flex items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="flex size-10 items-center justify-center rounded-lg text-slate-300" aria-disabled="true">
                        <span class="sr-only">Previous page</span><x-icon name="chevron-left" class="size-4" />
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="flex size-10 items-center justify-center rounded-lg text-muted hover:bg-surface">
                        <span class="sr-only">Previous page</span><x-icon name="chevron-left" class="size-4" />
                    </a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="flex size-10 items-center justify-center text-sm text-muted">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="flex size-10 items-center justify-center rounded-lg bg-brand-600 text-sm font-semibold text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="flex size-10 items-center justify-center rounded-lg text-sm font-medium text-ink-800 hover:bg-surface" aria-label="Go to page {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="flex size-10 items-center justify-center rounded-lg text-muted hover:bg-surface">
                        <span class="sr-only">Next page</span><x-icon name="chevron-right" class="size-4" />
                    </a>
                @else
                    <span class="flex size-10 items-center justify-center rounded-lg text-slate-300" aria-disabled="true">
                        <span class="sr-only">Next page</span><x-icon name="chevron-right" class="size-4" />
                    </span>
                @endif
            </li>
        </ul>
    </nav>
@endif
