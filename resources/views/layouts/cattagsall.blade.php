@php
    if (!isset($categoriesList)) {
          $categoriesList = categoriesList(request());
    }
@endphp

    @foreach ($categoriesList as $category)
        <div class="all-categories__item">
            <a href="/{{$category['type']}}/{{$category['category_slug']}}">{!!str_replace('-', ' ', ucfirst($category['category_name']))!!}</a>
        </div>
    @endforeach
