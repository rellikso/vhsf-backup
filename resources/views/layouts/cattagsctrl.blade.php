@php
if (!isset($filter))
    $filter = '';

if (!isset($type))
    $type = '';

if (!isset($id))
    $id = 0;
@endphp
@foreach ($categoriesList as $category)
  <li class="videos-page__left-item">
    <a href="/{{$category['type']}}/{{$category['category_slug']}}" class="videos-page__left-input">
      <div class="videos-page__inputs-wrapper">
        <input class="videos-page__left-radio" type="radio" name="{{$category['type']}}" value="{{$category['id']}}"
               @if($type == $category['type'] && $id == $category['id'])
                 checked
          @endif
        >
        <div class="videos-page__radio-display"></div>
        <span class="videos-page__left-span videos-page__left-span--name">{!!str_replace('-', ' ', ucfirst($category['category_name']))!!}</span>
        <input class="videos-page__left-nodetype" type="hidden" name="nodetype" value="{{$category['type']}}">
        <input class="videos-page__left-slug" type="hidden" name="slug" value="{{$category['category_slug']}}">
      </div>
      <span class="videos-page__left-span">{{$category['videos_number']}}</span>
    </a>
  </li>
@endforeach

    <li class="videos-page__left-item">
  <a href="/categories/show" class="videos-page__left-input">
    <div class="videos-page__inputs-wrapper">
      <input class="videos-page__left-radio" type="radio" name="categories" value="0"
             @if($type == '' && $id == 0)
               checked
        @endif
      >
      <span class="videos-page__left-span">All categories</span>
      <input class="videos-page__left-nodetype" type="hidden" name="nodetype" value="all">
    </div>
    <span class="videos-page__left-span">{{ $videosCount }}</span>
  </a>
</li>
