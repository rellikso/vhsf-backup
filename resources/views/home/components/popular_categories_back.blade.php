<div class="image-categories home__popular-categories">
  @foreach($popularCats as $popularCat)
    <a href="/categories/{{$popularCat['category_slug']}}">
      <img src="{{ $popularCat['preview'] ??  staticAsset('/images/horizontaldummy_255x145.jpg') }}" loading="lazy" alt="{!!$popularCat['category_name']!!} category">
      <span>{!!$popularCat['category_name']!!}</span>
      <div class="regular-over-display regular-over-display--black"></div>
    </a>
  @endforeach
</div>
