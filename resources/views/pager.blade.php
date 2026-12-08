@if ($paginator->total())
    <div class="pager"><span>{{ $paginator->firstItem() }} to {{ $paginator->lastItem() }} of {{ $paginator->total() }}</span>
        @if (! $paginator->onFirstPage())<a class="button" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>@endif
        @if ($paginator->hasMorePages())<a class="button" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>@endif
    </div>
@endif
