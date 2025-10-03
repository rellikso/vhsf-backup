@php
  if (!isset($user))
      $user = request()->user();

  if (!isset($user_id))
      $user_id = $user ? $user->id : NULL;
@endphp

@extends('layouts.base')

@section('content')
  <main class="author-page">
    @include('author_page/components/top')
    <div class="author-page__bottom">
      <div
        class="
          author-page__main
          @if(!$userData['bio'])
            author-page__main--bio
          @endif
        "
      >
        @include('author_page/components/tabs')
        @if(empty($favoriteReelData['data']) & empty($favoriteVideoData['data']))
          <p class="author-page__videos-empty">This channel has no favorite content.</p>
        @endif
        <div class="author-page__content">
          @if(!empty($favoriteReelData['data']))
            <div class="author-page__reels">
              <div class="author-page__content-container">
                <div class="author-page__content-wrapper">
                  <h2 class="author-page__content-title">Reels</h2>
                  <p class="author-page__results">
                    <span>{{ $favoriteReelData['total'] }}</span>
                    posts
                  </p>
                </div>
                <div class="author-page__select-wrapper">
                  <select class="author-page__select author-page__select--reel" name="authorReelSort">
                    <option value="newest">Most recent</option>
                    <option value="top-rated">Top rated</option>
                    <option value="popular">Most viewed</option>
                  </select>
                </div>
                <div class="author-page__content-mobile">
                  <div class="author-page__mobile-options author-page__mobile-options--reel">
                    <button class="author-page__mobile-option" name="authorReelSort" data-id="newest">Most recent</button>
                    <button class="author-page__mobile-option" name="authorReelSort" data-id="top-rated">Top rated</button>
                    <button class="author-page__mobile-option" name="authorReelSort" data-id="popular">Most viewed</button>
                  </div>
                </div>
              </div>
              <div class="author-page__reels-wrapper">
                <div class="swiper-reels-template swiper-reels-template--big">
                  <div class="swiper-wrapper">
                    @foreach($favoriteReelData['data'] as $reel)
                      <div class="swiper-slide">
                        <div class="reel-template">
                          <a class="reel-template__top-container" href="/reel/{{$reel['slug']}}">
                            <div class="reel-template__preview" data-video="">
                              <img class="reel-template__preview-img" src="{{ $storageURLPath }}{{ $reel['preview'] }}" loading="lazy" alt="{!! $reel['title'] !!}">
                              <div class="regular-over-display"></div>
                            </div>
                          </a>
                          <div class="reel-template__middle-container">
                            <ul class="poster-menu poster-menu--reel">
                              <li>
                                <button class="
                                    poster-menu__button
                                    @if($reel['favorite'])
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
                                  <span>
                                    @if($reel['favorite'])
                                      Unfavorite reel
                                    @else
                                      Favorite reel
                                    @endif
                                  </span>
                                  <div class="poster-menu__button-display"></div>
                                </button>
                              </li>
                              <li>
                                <button class="
                                    poster-menu__button
                                    @if($reel['following'])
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
                                  data-author-id="{{ $reel['user_id'] }}"
                                >
                                  <div class="poster-menu__img">
                                    <svg width="20" height="20" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                      <path d="M2.562 10C1.93708 10.3461 1.41625 10.8533 1.05363 11.4688C0.691016 12.0843 0.499851 12.7856 0.5 13.5V15.5H15.5V13.5C15.5001 12.7856 15.309 12.0843 14.9464 11.4688C14.5838 10.8533 14.0629 10.3461 13.438 10" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                                      <path d="M11.5 4C11.5 2.067 9.933 0.5 8 0.5C6.067 0.5 4.5 2.067 4.5 4V6C4.5 7.933 6.067 9.5 8 9.5C9.933 9.5 11.5 7.933 11.5 6V4Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                  </div>
                                  <span>
                                    @if($reel['following'])
                                      Unsubscribe from user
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
                                    <img class="poster-menu__img-share" src="{{ staticAsset('/images/share-icon-white.svg') }}" alt="share">
                                    <img class="poster-menu__img-checkmark" src="{{ staticAsset('/images/checkmark-icon-green.svg') }}" alt="checkmark">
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
                                    <img src="{{ staticAsset('/images/reel-icon-white.svg') }}" alt="reel">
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
                            <a class="interactive-link--regular reel-template__title" href="/reel/{{$reel['slug']}}">{!! $reel['title'] !!}</a>
                            <button class="reel-template__show-menu show-poster-menu" type="button">
                              <img class="show-poster-menu-img" src="{{ staticAsset('/images/circles-icon.svg') }}" alt="three circles">
                            </button>
                          </div>
                          <div class="reel-template__bottom-container">
                            @if($reel['user_id'])
                              <div class="reel-template__description">
                                <a class="interactive-link--regular reel-template__author" href="/author/{{ $reel['user_id'] }}/{{ $reel['user_slug'] }}">{!! $reel['user_name'] !!}</a>
                                @if($reel['external_creator'])
                                  <img src="{{ staticAsset('/images/unverified.svg') }}" alt="unverified">
                                @elseif($reel['creator'])
                                  <img src="{{ staticAsset('/images/verified.svg') }}" alt="verified">
                                @endif
                              </div>
                            @endif
                            <div class="reel-template__description">
                              @if($reel['liked'])
                                <img src="{{ staticAsset('/images/liked-icon.svg') }}" alt="liked">
                              @else
                                <img src="{{ staticAsset('/images/like-icon.svg') }}" alt="like">
                              @endif
                              <span>
                                {{$reel['likes_percent']}}%
                              </span>
                            </div>
                            <div class="reel-template__description">
                              <img src="{{ staticAsset('/images/eye.svg') }}" alt="eye">
                              <span>
                                {{ $reel['views'] }}
                              </span>
                            </div>
                          </div>
                        </div>
                      </div>
                    @endforeach
                  </div>
                </div>
                <button class="reels-pagination-button reels-pagination-button--big-prev">
                  <img src="{{ staticAsset('/images/slide-arrow.svg') }}" alt="prev">
                </button>
                <button class="reels-pagination-button reels-pagination-button--big-next">
                  <img src="{{ staticAsset('/images/slide-arrow.svg') }}" alt="next">
                </button>
              </div>
            </div>
            <div class="author-page__line"></div>
          @endif
          @if(!empty($favoriteVideoData['data']))
            <div class="author-page__videos">
              <div class="author-page__content-container">
                <div class="author-page__content-wrapper">
                  <h2 class="author-page__content-title">Videos</h2>
                  <p class="author-page__results">
                    Showing
                    <span>{{ $favoriteVideoData['from'] }}-{{ $favoriteVideoData['to'] }}</span>
                    of
                    <span>{{ $favoriteVideoData['total'] }}</span>
                  </p>
                </div>
                <div class="author-page__select-wrapper">
                  <select class="author-page__select author-page__select--video" name="authorVideoSort">
                    <option value="newest">Most recent</option>
                    <option value="top-rated">Top rated</option>
                    <option value="popular">Most viewed</option>
                    <option value="longest">Longest</option>
                  </select>
                </div>
                <div class="author-page__content-mobile">
                  <div class="author-page__mobile-options author-page__mobile-options--video">
                    <button class="author-page__mobile-option" name="authorVideoSort" data-id="newest">Most recent</button>
                    <button class="author-page__mobile-option" name="authorVideoSort" data-id="top-rated">Top rated</button>
                    <button class="author-page__mobile-option" name="authorVideoSort" data-id="popular">Most viewed</button>
                    <button class="author-page__mobile-option" name="authorVideoSort" data-id="longest">Longest</button>
                  </div>
                </div>
              </div>
              <div class="author-page__videos-wrapper">
                <div class="video-list-template video-list-template--full">
                  @foreach ($favoriteVideoData['data'] as $video)
                    <div class="video-list-template__item">
                      <a class="video-list-template__video-container" href="/video/{{$video['slug']}}">
                        <div class="video-list-template__image-wrapper video-list-template__image-wrapper--centered" data-video="{{$storageURLPath}}{{$video['live_preview']}}">
                          <img class="video-list-template__image" src="{{$storageURLPath}}{{$video['preview']}}" loading="lazy" alt="{!!$video['title']!!}">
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
                                <img class="poster-menu__img-share" src="{{ staticAsset('/images/share-icon-white.svg') }}" alt="share">
                                <img class="poster-menu__img-checkmark" src="{{ staticAsset('/images/checkmark-icon-green.svg') }}" alt="checkmark">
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
                                <img src="{{ staticAsset('/images/reel-icon-white.svg') }}" alt="reel">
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
                          <img class="show-poster-menu-img" src="{{ staticAsset('/images/circles-icon.svg') }}" alt="three circles">
                        </button>
                      </div>
                      <div class="video-list-template__info">
                        <div class="video-list-template__description">
                          <a class="interactive-link--regular video-list-template__author" href="/author/{{ $video['user_slug'] }}">{!! $video['user_name'] !!}</a>
                          @if($video['external_creator'])
                            <img src="{{ staticAsset('/images/unverified.svg') }}" alt="unverified">
                          @elseif($video['creator'])
                            <img src="{{ staticAsset('/images/verified.svg') }}" alt="verified">
                          @endif
                        </div>
                        <div class="video-list-template__description">
                          @if($video['liked'])
                            <img src="{{ staticAsset('/images/liked-icon.svg') }}" alt="liked">
                          @else
                            <img src="{{ staticAsset('/images/like-icon.svg') }}" alt="like">
                          @endif
                          <span>
                            {{$video['likes_percent']}}%
                          </span>
                        </div>
                        <div class="video-list-template__description">
                          <img src="{{ staticAsset('/images/eye.svg') }}" alt="eye">
                          <span>
                            {{$video['views']}}
                          </span>
                        </div>
                      </div>
                    </div>
                  @endforeach
                </div>
              </div>
            </div>
          @endif
          @if(!empty($favoriteReelData['data']) || !empty($favoriteVideoData['data']))
            <div class="author-page__pagination">
              <div class="main-navigation-container">
                @php
                  $links = $favoriteVideos->onEachSide(2)->links('vendor.pagination.tailwind');
                  $patterns = '#\?page=#';

                  $replacements = '/page/';
                  $one = preg_replace($patterns, $replacements, $links);

                  $pattern2 = '#page/([1-9]+[0-9]*)/page/([1-9]+[0-9]*)#';
                  $replacements2 = 'page/$2';
                  $paginate_links = preg_replace($pattern2, $replacements2, $one);

                  if (request()->server('REMOTE_ADDR') === '94.124.162.25') {
                      var_dump($links);exit;
                  }
                @endphp
                {!! $paginate_links !!}
              </div>
            </div>
            {{--
            @include('bottom_banner/index')
            --}}
          @endif
        </div>
      </div>
    </div>
  </main>
@endsection
