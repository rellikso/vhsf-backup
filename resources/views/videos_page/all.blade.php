@php
if (!isset($user))
    $user = request()->user();

if (!isset($user_id))
    $user_id = $user ? $user->id : NULL;

if (!isset($tag)) {
    $tag['tag'] = NULL;
  } else {
    $tag['tag'] = str_replace('-', ' ', ucfirst($tag['tag']));
  }

  $titlePart = '';

  if ((isset($vsValue) && $vsValue) || (isset($categoryData['meta_title']) && $categoryData['meta_title']) || (isset($tag['tag']) && $tag['tag']) || (isset($isPopular) && $isPopular)) {
    $titlePart = ' results for "' . ((isset($vsValue) && $vsValue) ? $vsValue : ((isset($categoryData['meta_title']) && $categoryData['meta_title']) ? $categoryData['meta_title'] : ((isset($tag['tag']) && $tag['tag']) ? $tag['tag'] : ((isset($isPopular) && $isPopular) ? $isPopular : '')))) . '"';
  } else {
    $titlePart = ' results';
  }


  if (isset($videoData, $reelData)) {
    $nodeCount = (isset($videoData['total']) ? $videoData['total'] : 0) + (isset($reelData['total']) ? $reelData['total'] : 0);
  } elseif (isset($videoData)) {
    $nodeCount = isset($videoData['total']) ? $videoData['total'] : 0;
  } elseif (isset($reelData)) {
    $nodeCount = isset($reelData['total']) ? $reelData['total'] : 0;
  }
@endphp

@if(is_null($nodeType))
@extends('layouts.base')

@section('content')
  <main class="videos-page">
    <div class="videos-page__container">
      @include('videos_page/components/left_side'){{--The execution of this component takes approximately 0.5–0.6 seconds--}}
      <div class="videos-page__center"></div>
      <div class="videos-page__right">
        @endif
        <div class="videos-page__right-top">
          <div class="videos-page__top-wrapper">
            <h1 class="videos-page__title">{{ $nodeCount }}{!! $titlePart !!}</h1>
        @include('videos_page/components/select_options')
        @include('videos_page/components/tabs')
        <div class="videos-page__content">
          @if(!empty($videoData['data']))
            <div class="videos-page__videos-container">
              <div class="videos-page__videos-wrapper">
                <div class="video-list-template">
                  @foreach ($videoData['data'] as $video)
                    <div class="video-list-template__item">
                      <a class="video-list-template__video-container" href="/video/{{$video['slug']}}">
                        <div class="video-list-template__image-wrapper" data-video="{{$storageURLPath}}{{$video['live_preview']}}">
                          <img class="video-list-template__image" src="{{$storageURLPath}}{{$video['preview']}}" alt="{!!$video['title']!!}" loading="lazy">
                          <span class="video-list-template__duration">{{$video['duration']}}</span>
                          <div class="regular-over-display video-list-template__display"></div>
                        </div>
                      </a>
                      <div class="video-list-template__title-container">
                        <ul class="poster-menu">
                          <li>
                            <button class="
                                poster-menu__button
                                @if($video['favorite'])
                                  poster-menu__button--favorite
                                @endif
                                @if(!is_null($user_id))
                                  poster-menu__button--authorized
                                @else
                                  poster-menu__button--unauthorized
                                @endif
                              "
                              type="button"
                              data-name="bookmark"
                              data-video-id="{{ $video['id'] }}"
                              data-user-id="{{ $user_id ?? 0 }}"
                            >
                              <div class="poster-menu__img">
                                <svg width="16" height="20" viewBox="0 0 12 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                  <path d="M0.5 15.5L6 11.5L11.5 15.5V2C11.5 1.172 10.828 0.5 10 0.5H2C1.172 0.5 0.5 1.172 0.5 2V15.5Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                                  <path d="M6 4.5V8.5" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                                  <path d="M4 6.5H8" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                              </div>
                              <span>
                                @if($video['favorite'])
                                  Unfavorite video
                                @else
                                  Favorite video
                                @endif
                              </span>
                              <div class="poster-menu__button-display"></div>
                            </button>
                          </li>
                          <li>
                            <button class="
                                poster-menu__button
                                @if($video['following'])
                                  poster-menu__button--follow
                                @endif
                                @if(!is_null($user_id))
                                  poster-menu__button--authorized
                                @else
                                  poster-menu__button--unauthorized
                                @endif
                              "
                              type="button"
                              data-name="follow"
                              data-author-id="{{ $video['user_id'] }}"
                            >
                              <div class="poster-menu__img">
                                <svg width="20" height="20" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                  <path d="M2.562 10C1.93708 10.3461 1.41625 10.8533 1.05363 11.4688C0.691016 12.0843 0.499851 12.7856 0.5 13.5V15.5H15.5V13.5C15.5001 12.7856 15.309 12.0843 14.9464 11.4688C14.5838 10.8533 14.0629 10.3461 13.438 10" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                                  <path d="M11.5 4C11.5 2.067 9.933 0.5 8 0.5C6.067 0.5 4.5 2.067 4.5 4V6C4.5 7.933 6.067 9.5 8 9.5C9.933 9.5 11.5 7.933 11.5 6V4Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                              </div>
                              <span>
                                @if($video['following'])
                                  Unsubscribe to user
                                @else
                                  Subscribe to user
                                @endif
                              </span>
                              <div class="poster-menu__button-display"></div>
                            </button>
                          </li>
                          <li>
                            <button class="poster-menu__button poster-menu__button--authorized" type="button" data-name="share">
                              <div class="poster-menu__img">
                                <img class="poster-menu__img-share" src="{{ staticAsset('/images/share-icon-white.svg') }}" alt="Share icon" loading="lazy">
                                <img class="poster-menu__img-checkmark" src="{{ staticAsset('/images/checkmark-icon-green.svg') }}" alt="Checkmark icon" loading="lazy">
                              </div>
                              Share
                              <div class="poster-menu__button-display"></div>
                            </button>
                          </li>
                          <li>
                            @if(!is_null($user_id))
                              <a class="poster-menu__button" href="/create-reel/video/{{$video['slug']}}">
                            @else
                              <button class="poster-menu__button poster-menu__button--unauthorized" type="button">
                            @endif
                              <div class="poster-menu__img">
                                <img src="{{ staticAsset('/images/reel-icon-white.svg') }}" alt="Reel icon" loading="lazy">
                              </div>
                              Create reel
                            @if(!is_null($user_id))
                                <div class="poster-menu__button-display poster-menu__button-create"></div>
                              </a>
                            @else
                                <div class="poster-menu__button-display"></div>
                              </button>
                            @endif
                          </li>
                        </ul>
                        <a class="interactive-link--regular video-list-template__title" href="/video/{{$video['slug']}}">{!!$video['title']!!}</a>
                        <button class="video-list-template__show-menu show-poster-menu" type="button">
                          <img class="show-poster-menu-img" src="{{ staticAsset('/images/circles-icon.svg') }}" alt="Three circles icon">
                        </button>
                      </div>
                      <div class="video-list-template__info">
                        <div class="video-list-template__description">
                          <a class="interactive-link--regular video-list-template__author" href="/author/{{ $video['user_slug'] }}">{!! $video['user_name'] !!}</a>
                          @if($video['external_creator'])
                            <img src="{{ staticAsset('/images/unverified.svg') }}" alt="Unverified icon">
                          @elseif($video['creator'])
                            <img src="{{ staticAsset('/images/verified.svg') }}" alt="Verified icon">
                          @endif
                        </div>
                        <div class="video-list-template__description">
                          @if($video['liked'])
                            <img src="{{ staticAsset('/images/liked-icon.svg') }}" alt="Liked icon">
                          @else
                            <img src="{{ staticAsset('/images/like-icon.svg') }}" alt="Like icon">
                          @endif
                          <span>
                            {{$video['likes_percent']}}%
                          </span>
                        </div>
                        <div class="video-list-template__description">
                          <img src="{{ staticAsset('/images/eye.svg') }}" alt="Eye icon">
                          <span>
                            {{$video['views']}}
                          </span>
                        </div>
                      </div>
                    </div>
                    {{--
                    @if ($loop->iteration == 2 || $loop->iteration == 16)
                      <div class="video-list-template__item">
                        <a class="videos-page__banner-wrapper" href="#" target="_blank" style="background-image: url('{{ staticAsset('/images/ad-300x250.svg') }}')""></a>
                      </div>
                    @endif
                    --}}
                    @if ($loop->iteration == 6)
                      @if(!empty($reelData['data']))
                        <div class="videos-page__reels videos-page__reels--with-videos">
                          <h2 class="videos-page__content-title">Reels</h2>
                          <div class="videos-page__reels-wrapper">
                            <div class="swiper-reels-template swiper-reels-template--big">
                              <div class="swiper-wrapper">
                                @foreach($reelData['data'] as $reel)
                                  <div class="swiper-slide">
                                    <div class="reel-template">
                                      <a class="reel-template__top-container" href="/reel/{{$reel['slug']}}">
                                        <div class="reel-template__preview" data-video="{{$storageURLPath}}{{ $reel['reel_path'] }}">
                                          <img class="reel-template__preview-img" src="{{$storageURLPath}}{{ $reel['preview'] }}" alt="{!! $reel['title'] !!}" loading="lazy">
                                          <div class="regular-over-display"></div>
                                        </div>
                                      </a>
                                      <div class="reel-template__middle-container">
                                        <ul class="poster-menu poster-menu--reel">
                                          <li>
                                            <button class="
                                                poster-menu__button
                                                @if(!is_null($user_id))
                                                  poster-menu__button--authorized
                                                @else
                                                  poster-menu__button--unauthorized
                                                @endif
                                              "
                                              type="button"
                                              data-name="bookmark"
                                              data-video-id="{{ $reel['id'] }}"
                                              data-user-id="{{ $user_id ?? 0 }}"
                                            >
                                              <div class="poster-menu__img">
                                                <svg width="16" height="20" viewBox="0 0 12 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                  <path d="M0.5 15.5L6 11.5L11.5 15.5V2C11.5 1.172 10.828 0.5 10 0.5H2C1.172 0.5 0.5 1.172 0.5 2V15.5Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                                                  <path d="M6 4.5V8.5" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                                                  <path d="M4 6.5H8" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                                                </svg>
                                              </div>
                                              <span>Favorite reel</span>
                                              <div class="poster-menu__button-display poster-menu__button-display--reel"></div>
                                            </button>
                                          </li>
                                          @if($reel['user_id'])
                                            <li>
                                              <button class="
                                                  poster-menu__button
                                                  @if(!is_null($user_id))
                                                    poster-menu__button--authorized
                                                  @else
                                                    poster-menu__button--unauthorized
                                                  @endif
                                                "
                                                type="button"
                                                data-name="follow"
                                                data-author-id="{{ $reel['user_id'] }}"
                                              >
                                                <div class="poster-menu__img">
                                                  <svg width="20" height="20" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                    <path d="M2.562 10C1.93708 10.3461 1.41625 10.8533 1.05363 11.4688C0.691016 12.0843 0.499851 12.7856 0.5 13.5V15.5H15.5V13.5C15.5001 12.7856 15.309 12.0843 14.9464 11.4688C14.5838 10.8533 14.0629 10.3461 13.438 10" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                                                    <path d="M11.5 4C11.5 2.067 9.933 0.5 8 0.5C6.067 0.5 4.5 2.067 4.5 4V6C4.5 7.933 6.067 9.5 8 9.5C9.933 9.5 11.5 7.933 11.5 6V4Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                                                  </svg>
                                                </div>
                                                <span>Subscribe to user</span>
                                                <div class="poster-menu__button-display"></div>
                                              </button>
                                            </li>
                                          @endif
                                          <li>
                                            <button class="poster-menu__button poster-menu__button--authorized" type="button" data-name="share">
                                              <div class="poster-menu__img">
                                                <img class="poster-menu__img-share" src="{{ staticAsset('/images/share-icon-white.svg') }}" alt="Share icon" loading="lazy">
                                                <img class="poster-menu__img-checkmark" src="{{ staticAsset('/images/checkmark-icon-green.svg') }}" alt="Checkmark icon" loading="lazy">
                                              </div>
                                              Share
                                              <div class="poster-menu__button-display"></div>
                                            </button>
                                          </li>
                                          <li>
                                            @if(!is_null($user_id))
                                              <a class="poster-menu__button" href="/create-reel/reel/{{$reel['slug']}}">
                                            @else
                                              <button class="poster-menu__button poster-menu__button--unauthorized" type="button">
                                            @endif
                                              <div class="poster-menu__img">
                                                <img src="{{ staticAsset('/images/reel-icon-white.svg') }}" alt="Reel icon" loading="lazy">
                                              </div>
                                              Create reel
                                            @if(!is_null($user_id))
                                                <div class="poster-menu__button-display poster-menu__button-create"></div>
                                              </a>
                                            @else
                                                <div class="poster-menu__button-display"></div>
                                              </button>
                                            @endif
                                          </li>
                                        </ul>
                                        <a class="interactive-link--regular reel-template__title" href="/reel/{{$reel['slug']}}">{!! $reel['title'] !!} </a>
                                        <button class="reel-template__show-menu show-poster-menu" type="button">
                                          <img class="show-poster-menu-img" src="{{ staticAsset('/images/circles-icon.svg') }}" alt="Three circles icon">
                                        </button>
                                      </div>
                                      <div class="reel-template__bottom-container">
                                        @if($reel['user_id'])
                                          <div class="reel-template__description">
                                            <a class="interactive-link--regular reel-template__author" href="/author/{{ $reel['user_slug'] }}">{!! $reel['user_name'] !!}</a>
                                            @if($reel['external_creator'])
                                              <img src="{{ staticAsset('/images/unverified.svg') }}" alt="Unverified icon">
                                            @elseif($reel['creator'])
                                              <img src="{{ staticAsset('/images/verified.svg') }}" alt="Verified icon">
                                            @endif
                                          </div>
                                        @endif
                                        <div class="reel-template__description">
                                          @if($reel['liked'])
                                            <img src="{{ staticAsset('/images/liked-icon.svg') }}" alt="Liked icon">
                                          @else
                                            <img src="{{ staticAsset('/images/like-icon.svg') }}" alt="Like icon">
                                          @endif
                                          <span>
                                            {{$reel['likes_percent']}}%
                                          </span>
                                        </div>
                                        <div class="reel-template__description">
                                          <img src="{{ staticAsset('/images/eye.svg') }}" alt="Eye icon">
                                          <span>
                                            {{ $reel['views'] }}
                                          </span>
                                        </div>
                                      </div>
                                    </div>
                                  </div>
                                @endforeach
                              </div>
                              <button class="reels-pagination-button reels-pagination-button--big-prev">
                                <img src="{{ staticAsset('/images/slide-arrow.svg') }}" alt="Previous icon button">
                              </button>
                              <button class="reels-pagination-button reels-pagination-button--big-next">
                                <img src="{{ staticAsset('/images/slide-arrow.svg') }}" alt="Next icon button">
                              </button>
                            </div>
                          </div>
                        </div>
                      @endif
                    @endif
                  @endforeach
                </div>
              </div>
            </div>
          @endif
          @if(count($videoData['data']) < 6 & !empty($reelData['data']))
            @if(empty($videoData['data']))
              <div class="videos-page__reels videos-page__reels--without-videos">
            @else
              <div class="videos-page__reels videos-page__reels--outside">
              <h2 class="videos-page__content-title">Reels</h2>
            @endif
              <div class="videos-page__reels-wrapper">
                <div class="swiper-reels-template swiper-reels-template--big">
                  <div class="swiper-wrapper">
                    @foreach($reelData['data'] as $reel)
                      <div class="swiper-slide">
                        <div class="reel-template">
                          <a class="reel-template__top-container" href="/reel/{{$reel['slug']}}">
                            <div class="reel-template__preview" data-video="{{$storageURLPath}}{{ $reel['reel_path'] }}">
                              <img class="reel-template__preview-img" src="{{$storageURLPath}}{{ $reel['preview'] }}" alt="{!! $reel['title'] !!}" loading="lazy">
                              <div class="regular-over-display"></div>
                            </div>
                          </a>
                          <div class="reel-template__middle-container">
                            <ul class="poster-menu poster-menu--reel">
                              <li>
                                <button class="
                                    poster-menu__button
                                    @if(!is_null($user_id))
                                      poster-menu__button--authorized
                                    @else
                                      poster-menu__button--unauthorized
                                    @endif
                                  "
                                  type="button"
                                  data-name="bookmark"
                                  data-video-id="{{ $reel['id'] }}"
                                  data-user-id="{{ $user_id ?? 0 }}"
                                >
                                  <div class="poster-menu__img">
                                    <svg width="16" height="20" viewBox="0 0 12 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                      <path d="M0.5 15.5L6 11.5L11.5 15.5V2C11.5 1.172 10.828 0.5 10 0.5H2C1.172 0.5 0.5 1.172 0.5 2V15.5Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                                      <path d="M6 4.5V8.5" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                                      <path d="M4 6.5H8" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                  </div>
                                  <span>Favorite reel</span>
                                  <div class="poster-menu__button-display poster-menu__button-display--reel"></div>
                                </button>
                              </li>
                              @if($reel['user_id'])
                                <li>
                                  <button class="
                                      poster-menu__button
                                      @if(!is_null($user_id))
                                        poster-menu__button--authorized
                                      @else
                                        poster-menu__button--unauthorized
                                      @endif
                                    "
                                    type="button"
                                    data-name="follow"
                                    data-author-id="{{ $reel['user_id'] }}"
                                  >
                                    <div class="poster-menu__img">
                                      <svg width="20" height="20" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M2.562 10C1.93708 10.3461 1.41625 10.8533 1.05363 11.4688C0.691016 12.0843 0.499851 12.7856 0.5 13.5V15.5H15.5V13.5C15.5001 12.7856 15.309 12.0843 14.9464 11.4688C14.5838 10.8533 14.0629 10.3461 13.438 10" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                                        <path d="M11.5 4C11.5 2.067 9.933 0.5 8 0.5C6.067 0.5 4.5 2.067 4.5 4V6C4.5 7.933 6.067 9.5 8 9.5C9.933 9.5 11.5 7.933 11.5 6V4Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                                      </svg>
                                    </div>
                                    <span>Subscribe to user</span>
                                    <div class="poster-menu__button-display"></div>
                                  </button>
                                </li>
                              @endif
                              <li>
                                <button class="poster-menu__button poster-menu__button--authorized" type="button" data-name="share">
                                  <div class="poster-menu__img">
                                    <img class="poster-menu__img-share" src="{{ staticAsset('/images/share-icon-white.svg') }}" alt="Share icon" loading="lazy">
                                    <img class="poster-menu__img-checkmark" src="{{ staticAsset('/images/checkmark-icon-green.svg') }}" alt="Checkmark icon" loading="lazy">
                                  </div>
                                  Share
                                  <div class="poster-menu__button-display"></div>
                                </button>
                              </li>
                              <li>
                                @if(!is_null($user_id))
                                  <a class="poster-menu__button" href="/create-reel/reel/{{$reel['slug']}}">
                                @else
                                  <button class="poster-menu__button poster-menu__button--unauthorized" type="button">
                                @endif
                                  <div class="poster-menu__img">
                                    <img src="{{ staticAsset('/images/reel-icon-white.svg') }}" alt="Reel icon" loading="lazy">
                                  </div>
                                  Create reel
                                @if(!is_null($user_id))
                                    <div class="poster-menu__button-display poster-menu__button-create"></div>
                                  </a>
                                @else
                                    <div class="poster-menu__button-display"></div>
                                  </button>
                                @endif
                              </li>
                            </ul>
                            <a class="interactive-link--regular reel-template__title" href="/reel/{{$reel['slug']}}">{!! $reel['title'] !!} </a>
                            <button class="reel-template__show-menu show-poster-menu" type="button">
                              <img class="show-poster-menu-img" src="{{ staticAsset('/images/circles-icon.svg') }}" alt="Three circles icon">
                            </button>
                          </div>
                          <div class="reel-template__bottom-container">
                            @if($reel['user_id'])
                              <div class="reel-template__description">
                                <a class="interactive-link--regular reel-template__author" href="/author/{{ $reel['user_slug'] }}">{!! $reel['user_name'] !!}</a>
                                @if($reel['external_creator'])
                                  <img src="{{ staticAsset('/images/unverified.svg') }}" alt="Unverified icon">
                                @elseif($reel['creator'])
                                  <img src="{{ staticAsset('/images/verified.svg') }}" alt="Verified icon">
                                @endif
                              </div>
                            @endif
                            <div class="reel-template__description">
                              @if($reel['liked'])
                                <img src="{{ staticAsset('/images/liked-icon.svg') }}" alt="Liked icon">
                              @else
                                <img src="{{ staticAsset('/images/like-icon.svg') }}" alt="Like icon">
                              @endif
                              <span>
                                {{$reel['likes_percent']}}%
                              </span>
                            </div>
                            <div class="reel-template__description">
                              <img src="{{ staticAsset('/images/eye.svg') }}" alt="Eye icon">
                              <span>
                                {{ $reel['views'] }}
                              </span>
                            </div>
                          </div>
                        </div>
                      </div>
                    @endforeach
                  </div>
                  <button class="reels-pagination-button reels-pagination-button--big-prev">
                    <img src="{{ staticAsset('/images/slide-arrow.svg') }}" alt="Previous icon button">
                  </button>
                  <button class="reels-pagination-button reels-pagination-button--big-next">
                    <img src="{{ staticAsset('/images/slide-arrow.svg') }}" alt="Next icon button">
                  </button>
                </div>
              </div>
            </div>
          @endif
        </div>
        <div class="videos-page__pagination">
          <div class="main-navigation-container">
            @php
              $links = $videos->onEachSide(2)->links('vendor.pagination.tailwind');
              $patterns = '#\?page=#';

              $replacements = '/page/';
              $one = preg_replace($patterns, $replacements, $links);

              $pattern2 = '#page/([1-9]+[0-9]*)/page/([1-9]+[0-9]*)#';
              $replacements2 = 'page/$2';
              $paginate_links = preg_replace($pattern2, $replacements2, $one);
            @endphp
            {!! $paginate_links !!}
          </div>
        </div>
          @isset($categoryData)
              @if(array_key_exists('headers', $categoryData))
                  <div id="headers">
                      @foreach($categoryData['headers'] as $header)
                          <h{{ $header['level'] }}>{{ $header['header'] }}</h{{ $header['level'] }}>
                          @if($header['seo_text'])
                              {!! $header['seo_text'] !!}
                          @endif
                      @endforeach
                  </div>
              @endif
          @endisset
        {{--
          @include('bottom_banner/index')
        --}}
        @if(is_null($nodeType))
      </div>
    </div>
  </main>
@endsection

@section('viewsScripts')
  <script type="text/javascript">
    let withInputs = 1;
    let nodeId = {{ $id }};
    let nodeType = '{{ (string)$nodeType }}';
  </script>
@endsection
@endif
