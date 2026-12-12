@if ($paginator->hasPages())
    <nav aria-label="Phân trang">
        @if ($paginator->onFirstPage())
            <span>&laquo; Trước</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">&laquo; Trước</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span>{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="active" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">Sau &raquo;</a>
        @else
            <span>Sau &raquo;</span>
        @endif
    </nav>
@endif
