@if($paginator->hasPages())
    <nav aria-label="Páginas del catálogo" class="ml-auto flex flex-wrap items-center gap-1">
        @if($paginator->previousPageUrl())
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="rounded-md border bg-white px-3 py-2 text-indigo-700">Anterior</a>
        @endif

        @foreach($elements as $element)
            @if(is_string($element))
                <span class="px-2 text-gray-500">{{ $element }}</span>
            @else
                @foreach($element as $page => $url)
                    @if($page === $paginator->currentPage())
                        <span aria-current="page" class="rounded-md bg-indigo-600 px-3 py-2 text-white">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" aria-label="Página {{ $page }}" class="rounded-md border bg-white px-3 py-2 text-indigo-700">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if($paginator->nextPageUrl())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="rounded-md border bg-white px-3 py-2 text-indigo-700">Siguiente</a>
        @endif
    </nav>
@endif
