@php
  $urlPath = preg_split('%/((popular)|(newest))%su', DIRECTORY_SEPARATOR. request()->path(), -1, PREG_SPLIT_NO_EMPTY);

  if (array_key_exists(0, $urlPath) && !empty($urlPath[0]))
    $urlPath[1] = '';
@endphp

@extends('layouts.base')

@section('content')
  <main class="reel-page">
    <div class="reel-page__container">
      <div class="reel-page-preloader">
        <div class='main-dots-animation main-dots-animation--big main-dots-animation--static'></div>
      </div>
      <div class="reel-page__left reel-page-hide">
        <div class="reel-page__background-image"></div>
        <div class="reel-page__left-overlay">
          <a class="regular-button regular-button--dark reel-page__left-back" href="/reels">
            <img src="{{ staticAsset('/images/cross-mini.svg') }}" alt="Cross button icon">
          </a>
          <div class="reel-page__slider">
            <div class="reel-page__swiper">
              <div class="swiper-wrapper"></div>
            </div>
            <div class="reel-page__swiper-buttons">
              <button class="regular-button regular-button--dark reel-page__swiper-button reel-page__swiper-button--prev">
                <img src="{{ staticAsset('/images/slide-arrow.svg') }}" alt="Previous reel button icon">
              </button>
              <button class="regular-button regular-button--dark reel-page__swiper-button reel-page__swiper-button--next">
                <img src="{{ staticAsset('/images/slide-arrow.svg') }}" alt="Next reel button icon">
              </button>
            </div>
          </div>
        </div>
      </div>
      <div class="reel-page__right reel-page-hide"></div>
    </div>
  </main>
@endsection
