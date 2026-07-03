@if($paginator->hasPages())
<nav class="flex justify-center" role="navigation">
    {{-- Prevoius link --}}
    @if($paginator->onFirstPage())
        <span class="px-3 py-2 bg-gray-200 text-gray-500 rounded-l-lg cursor-not-allowed">
            Previous
        </span>
    @else
        <a href="{{ $paginator->previousPageUrl() }}" class="px-3 py-2 bg-blue-500 text-white rounded-l-lg hover:bg-blue-600 transition duration-300">
            Previous
        </a>
    @endif

    {{-- Pagination elements --}}
    @foreach($elements as $element)
        @if(is_string($element))
            <span class="px-3 py-2 bg-gray-200 text-gray-500 cursor-not-allowed">
                {{ $element }}
            </span>
        @endif

        @if(is_array($element))
            @foreach($element as $page => $url)
                @if($page == $paginator->currentPage())
                    <span class="px-3 py-2 bg-blue-500 text-white ">
                        {{ $page }}
                    </span>
                @else
                    <a href="{{ $url }}" class="px-3  py-2 bg-gray-200 text-gray-700  hover:bg-gray-300 transition duration-300">
                        {{ $page }}
                    </a>
                @endif
            @endforeach
        @endif
    @endforeach

    {{-- Next link --}}
    @if($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" class="px-3 py-2 bg-blue-500 text-white rounded-r-lg hover:bg-blue-600 transition duration-300">
            Next
        </a>
    @else
        <span class="px-3 py-2 bg-gray-200 text-gray-500 rounded-r-lg cursor-not-allowed">
            Next
        </span>
    @endif
</nav>

@else

@endif