@if ($paginator->hasPages())
<nav class="pagination" role="navigation" aria-label="Pagination">
    @if ($paginator->onFirstPage())<span class="off">&laquo; Prev</span>@else<a href="{{ $paginator->previousPageUrl() }}">&laquo; Prev</a>@endif

    @if (method_exists($paginator, 'getUrlRange'))
        @php($start = max($paginator->currentPage() - 2, 1))
        @php($end = min($paginator->currentPage() + 2, $paginator->lastPage()))
        @if ($start > 1)<a href="{{ $paginator->url(1) }}">1</a>@if ($start > 2)<span class="off">…</span>@endif @endif
        @foreach ($paginator->getUrlRange($start, $end) as $page => $url)
            @if ($page == $paginator->currentPage())<span class="on">{{ $page }}</span>@else<a href="{{ $url }}">{{ $page }}</a>@endif
        @endforeach
        @if ($end < $paginator->lastPage())@if ($end < $paginator->lastPage() - 1)<span class="off">…</span>@endif<a href="{{ $paginator->url($paginator->lastPage()) }}">{{ $paginator->lastPage() }}</a>@endif
    @endif

    @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}">Next &raquo;</a>@else<span class="off">Next &raquo;</span>@endif

    @if (method_exists($paginator, 'total'))<span class="info">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}</span>@endif
</nav>
@endif
