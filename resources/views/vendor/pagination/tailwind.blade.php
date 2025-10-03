@if ($paginator->hasPages())
    @if ($paginator->onFirstPage())
        <span aria-disabled="true" aria-label="{{ __('pagination.previous') }}">
            <span  class="navigation__button navigation__button--pagination navigation__button--disable">
                <svg width="8" height="14" viewBox="0 0 8 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <g transform="matrix(-1 0 0 -1 8 14)">
                        <path d="M1 13L7 7L1 1" stroke="#080a1c" stroke-linecap="round" stroke-linejoin="round"/>
                    </g>
                </svg>
            </span>
        </span>
    @else
        <a href="{{ $paginator->previousPageUrl() }}" rel="prev"  class="navigation__button navigation__button--pagination" aria-label="{{ __('pagination.previous') }}">
            <svg width="8" height="14" viewBox="0 0 8 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                <g transform="matrix(-1 0 0 -1 8 14)">
                    <path d="M1 13L7 7L1 1" stroke="#080a1c" stroke-linecap="round" stroke-linejoin="round"/>
                </g>
            </svg>
        </a>
    @endif
    <div role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="navigation">
        <div class="navigation__buttons-wrapper">
            @foreach ($elements as $element)
                {{-- "Three Dots" Separator --}}
                @if (is_string($element))
                    <span aria-disabled="true">
                        <span class="navigation__dots">{{ $element }}</span>
                    </span>
                @endif

                {{-- Array Of Links --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" style="display: inline-block; width: auto">
                                <span class="navigation__button navigation__button--active">{{ $page }}</span>
                            </span>
                        @else
                            <a href="{{ $url }}" class="navigation__button" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach
        </div>
    </div>
    {{-- Next Page Link --}}
    @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="navigation__button navigation__button--pagination" aria-label="{{ __('pagination.next') }}">
            <svg width="8" height="14" viewBox="0 0 8 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M1 13L7 7L1 1" stroke="#080a1c" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </a>
    @else
        <span aria-disabled="true" aria-label="{{ __('pagination.next') }}">
            <span class="navigation__button navigation__button--pagination navigation__button--disable" aria-hidden="true">
                <svg width="8" height="14" viewBox="0 0 8 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M1 13L7 7L1 1" stroke="#080a1c" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
        </span>
    @endif
@endif
