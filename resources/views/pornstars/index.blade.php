@extends('layouts/base')

@section('content')
  <main class="pornstars">
    <section class="pornstars__top">
      <div class="pornstars__top-wrapper">
        <h1 class="pornstars__title">Pornstars</h1>
        <p class="pornstars__results">Showing {{ $pornstarsData['from'] }}-{{ $pornstarsData['to'] }} of {{ $pornstarsData['total'] }}</p>
      </div>
      <div class="pornstars__select">
        <div class="pornstars__select-wrapper">
          <select class="pornstars__select" name="orderby" id="pornstarsSortSelect">
            <option value="alphabetical">Alphabetical</option>
            <option value="popular" selected>Most popular</option>
            <option value="videos-number">No. of videos</option>
            <option value="top-trending">Top trending</option>
          </select>
        </div>
        <div class="pornstars__mobile-top">
          <div class="pornstars__mobile-options">
            <button class="pornstars__mobile-option" data-id="alphabetical">Alphabetical</button>
            <button class="pornstars__mobile-option" data-id="popular">Most popular</button>
            <button class="pornstars__mobile-option" data-id="videos-number">No. of videos</button>
            <button class="pornstars__mobile-option" data-id="top-trending">Top trending</button>
          </div>
        </div>
      </div>
    </section>
    <section class="pornstars__middle">
      @foreach($pornstarsData['data'] as $pornstar)
        <div class="pornstar-layout pornstar-layout--w-100">
          <a class="pornstar-layout__img pornstar-layout__img--page" href="/author/{{ $pornstar['slug'] }}">
            <img src="{{ Storage::disk('public')->url($pornstar['avatar']) ??  staticAsset('/images/horizontaldummy_255x145.jpg') }}" loading="lazy" alt="{{ $pornstar['name'] }}">
            <span class="pornstar-layout__rank">{{ $pornstar['rank'] }}</span>
          </a>
          <div class="pornstar-layout__description">
            <div class="pornstar-layout__title">
              <a class="interactive-link--regular pornstar-layout__name" href="/author/{{ $pornstar['slug'] }}">{{ $pornstar['name'] }}</a>
              @if($pornstar['external_creator'])
                <img src="{{ staticAsset('/images/unverified.svg') }}" alt="unverified">
              @elseif($pornstar['creator'])
                <img src="{{ staticAsset('/images/verified.svg') }}" alt="verified">
              @endif
            </div>
            <div class="pornstar-layout__info">
              <p class="pornstar-layout__views">
                <span>{{ $pornstar['views'] }}</span>
                views
              </p>
              <p class="pornstar-layout__videos">
                <span>{{ $pornstar['videos_number'] }}</span>
                videos
              </p>
            </div>
          </div>
        </div>
      @endforeach
      {{--
      <a class="pornstars__banner" href="#" style="background-image: url('{{ staticAsset('/images/ad-300x250.svg');"></a>
      --}}
    </section>
    <section class="pornstars__bottom">
      <div class="main-navigation-container">
          @php
          $patterns = '#\?page=#';

          $replacements = '/page/';
          $one = preg_replace($patterns, $replacements, $pornstarsLinks);

          $pattern2 = '#page/([1-9]+[0-9]*)/page/([1-9]+[0-9]*)#';
          $replacements2 = 'page/$2';
          $paginate_links = preg_replace($pattern2, $replacements2, $one);
          @endphp
          {!! $paginate_links !!}
      </div>
      {{--
      <div class="pornstars__bottom-banner">
        @include('bottom_banner/index')
      </div>
      --}}
    </section>
  </main>
@endsection