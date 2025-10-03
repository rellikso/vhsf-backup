@php
if (!isset($categoriesList)) {
      $categoriesListTop = categoriesList(request(), 0 , '', setting('site.top_menu_cats'), TRUE);
} else {
    if (!isset($categoriesListTop)) {
      $categoriesListList = $categoriesList;
      shuffle($categoriesListList);
      $categoriesListTop = array_slice($categoriesListList, 0, setting('site.top_menu_cats'));
    }
}
@endphp

<div class="burger-menu__sublist">
    <ul class="burger-menu__categories-list">
        @foreach ($categoriesListTop as $category)
            <li>
                <a class="burger-menu__subbutton" data-statistic-name="Channel {{$category['category_name']}}" href="/{{$category['type']}}/{{$category['category_slug']}}">
                    <div class="burger-menu__subbutton-img">
                        <img src="{{ staticAsset('/images/video-icon-white.svg') }}" alt="{!!str_replace('-', ' ', ucfirst($category['category_name']))!!}">
                    </div>
                    <span class="burger-menu__subbutton-name">{!!$category['category_name']!!}</span>
                </a>
            </li>
        @endforeach
    </ul>
    <a class="burger-menu__all-categories" href="/categories/show">View all categories</a>
</div>
