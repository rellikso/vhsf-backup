
<div class="header__results-wrapper">
  <h2 class="header__results-title">{{ $titles['searches'] }}</h2>
  <ul class="header__results-list">
    @if($categories)
      @foreach($categories as $category)
        <li>
          <a class="header__results-result" href="/categories/{{ $category['category_slug'] }}">
            <div class="header__results-left">{!! $category['category_name'] !!}</div>
            <p class="header__results-right">{{ $category['videos_number'] }}</p>
          </a>
        </li>
      @endforeach
    @elseif($searchQueries)
      @foreach($searchQueries as $searchQuery)
        <li>
          <a class="header__results-result" href="/search/{{ rawurlencode(rawurlencode($searchQuery['search_query'])) }}">
            <div class="header__results-left">{!! $searchQuery['search_query'] !!}</div>
            <p class="header__results-right">{{ $searchQuery['videos_number'] }}</p>
          </a>
        </li>
      @endforeach
    @else
      <li>Nothing found here...</li>
    @endif
  </ul>
</div>
<div class="header__results-wrapper">
  <h2 class="header__results-title">{{ $titles['pornstars'] }}</h2>
  <ul class="header__results-list">
    @if($pornStars)
      @foreach($pornStars as $star)
        <li>
          <a class="header__results-result" href="/author/{{ $star['slug'] }}">
            <div class="header__results-left">
              <div class="header__results-img">
                <img src="{{ $star['avatar'] }}" loading="lazy" alt="{!! $star['name'] !!}">
              </div>
              {!! $star['name'] !!}
            </div>
            <p class="header__results-right">{{ $star['videos_number'] }}</p>
          </a>
        </li>
      @endforeach
    @else
      <li>Nothing found here...</li>
    @endif
  </ul>
</div>
{{--
<div class="header__results-wrapper" id="searchChannels">
  <h2 class="header__results-title">Popular channels</h2>
  <ul class="header__results-list">
    <li>
      <a class="header__results-result" href="#">
        <div class="header__results-left">
          <div class="header__results-img">
            <img src="{{ staticAsset('/images/author.svg') }}" alt="img">
          </div>
          Naughty America
        </div>
        <p class="header__results-right">34</p>
      </a>
    </li>
  </ul>
</div>
--}}
