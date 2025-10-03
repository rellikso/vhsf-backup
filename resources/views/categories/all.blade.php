@extends('layouts.base')

@section('content')
  <main class="all-categories">
    <div class="all-categories__container">
      <div class="all-categories__top">
        <h1 class="all-categories__title">
          All categories
          @if (!is_null($start)) starting with {{$start == '0' ? '#' : strtoupper($start)}}@endif
        </h1>
        {{--
        <div class="all-categories__search-tags">
          <input type="text" value="{{$filter}}" id="allCatTagsListFilter" placeholder="Search by all tags and categories" eid1="45">
        </div>
        --}}
      </div>

      <div class="all-categories__alphabet">
        <a class="interactive-link--regular" href="/categories/show" @if (is_null($start)) class="all-categories__alphabet-selected"@endif>All</a>
        @foreach($alphabet as $key => $letter)
          <a class="interactive-link--regular" href="/categories/show/{{$key}}"@if ($start == (string)$key) class="all-categories__alphabet-selected"@endif>{{$letter}}</a>
        @endforeach
      </div>

      <div class="all-categories__popular">
        <h2 class="all-categories__subtitle">Popular</h2>
        <div class="image-categories all-categories__categories">
          @if(!empty($popularCats))
            @foreach($popularCats as $key => $category)
              <a href="/categories/{{ $category['category_slug'] }}">
                <img src="{{ $category['preview'] ??  staticAsset('/images/horizontaldummy_255x145.jpg') }}" alt="{{ $category['category_name'] }}" loading="lazy">
                <span>{{ $category['category_name'] }}</span>
                <div class="regular-over-display regular-over-display--black"></div>
              </a>
            @endforeach
          @endif
        </div>
      </div>

      @if (!is_null($filter) && strlen($filter) > 2)
      <div class="all-categories__letter-blocks" style="display: none !important">
      @else
      <div class="all-categories__letter-blocks">
      @endif
        @foreach($allCategoriesData as $key => $letterData)
          <div class="all-categories__letter-block" id="{{$key == '0' ? '#' : $key}}">
            <div class="all-categories__letter">{{$key == '0' ? '#' : $key}}</div>
            <div class="all-categories__items">
              @if(count($letterData) > 0)
                @foreach($letterData as $letterItem)
                  <div class="all-categories__item">
                    <a class="interactive-link--regular" href="/{{$letterItem['type']}}/{{$letterItem['category_slug']}}">{!!str_replace('-', ' ', ucfirst($letterItem['category_name']))!!}</a>
                  </div>
                @endforeach
              @else
                <div class="all-categories__item">
                  <span>:(</span>
                </div>
              @endif
            </div>
          </div>
        @endforeach
      </div>

      {{--<div class="all-categories__letter-blocks all-categories__search">
        <div class="all-categories__letter-block" id="{{$key == '0' ? '#' : $key}}">
          <div class="all-categories__items" id="itemsContainer" data-role="search-results-container">
            @include('layouts.cattagsall')
          </div>
        </div>
      </div>--}}
    </div>
  </main>
@endsection
