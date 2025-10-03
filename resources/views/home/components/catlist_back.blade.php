<div class="swiper-categories">
    <div class="swiper-wrapper">
        @foreach ($categoriesList as $category)
            <div class="swiper-slide">
                <a class="home__top-categories-item" href="/{{$category['type']}}/{{$category['category_slug']}}">
                    <img src="{{ staticAsset('/images/category-icon.svg') }}" alt="category">
                    {!!$category['category_name']!!}
                </a>
            </div>
        @endforeach
    </div>
</div>
