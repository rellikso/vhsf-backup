<div class="header__sorts-container header__sorts-container--categories">
  <div class="header__sorts-wrapper">
    <div>
      <span class="header__sorts-separator"></span>
      <div class="header__sorts-dropdown">
        <div class="header__sorts-content header__sorts-content--categories">
          <div class="image-categories header__sorts-categories">
            @foreach ($categoriesListTop as $category)
              <a data-statistic-name="Channel {{$category['category_name']}}" href="/{{$category['type']}}/{{$category['category_slug']}}">
                <img src="{{ $category['preview'] ?? staticAsset('/images/horizontaldummy_255x145.jpg') }}" alt="{!!$category['category_name']!!}" loading="lazy">
                <span>{!!$category['category_name']!!}</span>
                <div class="regular-over-display regular-over-display--black"></div>
              </a>
            @endforeach
            <a href="/categories/show">
              <p>View all categories</p>
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>