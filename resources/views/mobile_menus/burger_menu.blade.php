@php
    $excludedURLs = [
        '^/2257$',
        '^/dmca$',
        '^/privacy-policy$',
        '^/terms-and-conditions$',
        '^/account(?!/videos$)',
        '/reel/',
        '/categories/show/[^/]+$',
        '^/content-removal',
        '^/discover',
        '^/information',
        '^/create-reel',
        '/video/',
    ];

    $url = parse_url(url()->current(), PHP_URL_PATH);
    $excludingURL = [];

    foreach ($excludedURLs as $excludedURL) {
        if ($url && preg_match('#' . $excludedURL . '#', $url))
            $excludingURL[] = 1;
    }

    if (empty($excludingURL)) {
        foreach (['newest', 'longest', 'random', 'popular', 'top-rated'] as $sortOrder)
            $url = $url ? str_replace($sortOrder, '<<<sortorder>>>', $url) : $url;

        if ($url && strpos($url, '<<<sortorder>>>') === FALSE)
            $url = $url ? str_replace('/page', '/<<<sortorder>>>/page', $url) : $url;

        if ($url && strpos($url, '<<<sortorder>>>') === FALSE)
            $url .= '/<<<sortorder>>>';
    } else {
        $url = '/<<<sortorder>>>';
    }
@endphp

<div class="burger-menu mobile-menu">
  <div class="burger-menu__menu mobile-menu__menu">
    <div>
      <div class="burger-menu__top">
        <a class="burger-menu__logo" href="/">
          <img src="{{ staticAsset('/images/logo-new.svg') }}" alt="Midnight logo">
        </a>
        <button class="burger-menu__close mobile-menu__icon-button">
          <img src="{{ staticAsset('/images/cross-small.svg') }}" alt="Cross button icon">
        </button>
      </div>
      <ul class="burger-menu__list mobile-menu__list">
        <li>
          <div class="burger-menu__button">
            <a class="interactive-link--regular" href="/videos">
              <div>
                <img src="{{ staticAsset('/images/camera-icon.svg') }}" alt="Star icon">
              </div>
              <span>Videos</span>
            </a>
            <button class="burger-menu__button-arrow" type="button">
              <img class="burger-menu__arrow" src="{{ staticAsset('/images/arrow-down.svg') }}" alt="Arrow button icon">
            </button>
          </div>
          <ul class="burger-menu__sublist">
            <li>
              <a class="burger-menu__subbutton" href="{{ ($url ? str_replace('<<<sortorder>>>', 'popular', $url) : '/videos/popular') }}">
                <div class="burger-menu__subbutton-img">
                  <img src="{{ staticAsset('/images/eye-icon-white.svg') }}" alt="Eye icon">
                </div>
                <span class="burger-menu__subbutton-name">Most viewed</span>
              </a>
            </li>
            <li>
              <a class="burger-menu__subbutton" href="{{ ($url ? str_replace('<<<sortorder>>>', 'top-rated', $url) : '/videos/top-rated') }}">
                <div class="burger-menu__subbutton-img">
                  <img src="{{ staticAsset('/images/like-icon-white.svg') }}" alt="Like icon">
                </div>
                <span class="burger-menu__subbutton-name">Top rated</span>
              </a>
            </li>
            <li>
              <a class="burger-menu__subbutton" href="{{ ($url ? str_replace('<<<sortorder>>>', 'newest', $url) : '/videos/newest') }}">
                <div class="burger-menu__subbutton-img">
                  <img src="{{ staticAsset('/images/clock-icon-white.svg') }}" alt="Clock icon">
                </div>
                <span class="burger-menu__subbutton-name">Most recent</span>
              </a>
            </li>
            <li>
              <a class="burger-menu__subbutton" href="{{ ($url ? str_replace('<<<sortorder>>>', 'random', $url) : '/videos/random') }}">
                <div class="burger-menu__subbutton-img">
                  <img src="{{ staticAsset('/images/random-icon-white.svg') }}" alt="Random icon">
                </div>
                <span class="burger-menu__subbutton-name">Random</span>
              </a>
            </li>
          </ul>
        </li>
        <li>
          <div class="burger-menu__button">
            <a class="interactive-link--regular" href="/reels">
              <div>
                <img src="{{ staticAsset('/images/reel.svg') }}" alt="Reel icon">
              </div>
              <span>Reels</span>
            </a>
          </div>
        </li>
        <li>
          <div class="burger-menu__button">
            <a class="interactive-link--regular" href="/categories/show">
              <div>
                <img src="{{ staticAsset('/images/categories-icon.svg') }}" alt="Star icon">
              </div>
              <span>Categories</span>
            </a>
            <button class="burger-menu__button-arrow" type="button">
              <img class="burger-menu__arrow" src="{{ staticAsset('/images/arrow-down.svg') }}" alt="Arrow button icon">
            </button>
          </div>
          @include('mobile_menus/components/catlist_front')
        </li>
        <li>
          <div class="burger-menu__button">
            <a class="interactive-link--regular" href="/pornstars">
              <div>
                <img src="{{ staticAsset('/images/white-star.svg') }}" alt="Star icon">
              </div>
              <span>Pornstars</span>
            </a>
            <button class="burger-menu__button-arrow" type="button">
              <img class="burger-menu__arrow" src="{{ staticAsset('/images/arrow-down.svg') }}" alt="Arrow button icon">
            </button>
          </div>
          <ul class="burger-menu__sublist">
            <li>
              <a class="burger-menu__subbutton" href="/pornstars/popular">
                <div class="burger-menu__subbutton-img">
                  <img src="{{ staticAsset('/images/eye-icon-white.svg') }}" alt="Eye icon">
                </div>
                <span class="burger-menu__subbutton-name">Most viewed</span>
              </a>
            </li>
            <li>
              <a class="burger-menu__subbutton" href="/pornstars/top-trending">
                <div class="burger-menu__subbutton-img">
                  <img src="{{ staticAsset('/images/white-star.svg') }}" alt="Star icon">
                </div>
                <span class="burger-menu__subbutton-name">Top trending</span>
              </a>
            </li>
            <li>
              <a class="burger-menu__subbutton" href="/pornstars/videos-number">
                <div class="burger-menu__subbutton-img">
                  <img src="{{ staticAsset('/images/camera-icon.svg') }}" alt="Camera icon">
                </div>
                <span class="burger-menu__subbutton-name">No. of videos</span>
              </a>
            </li>
            <li>
              <a class="burger-menu__subbutton" href="/pornstars/alphabetical">
                <div class="burger-menu__subbutton-img">
                  <img src="{{ staticAsset('/images/rating.svg') }}" alt="Rating icon">
                </div>
                <span class="burger-menu__subbutton-name">Alphabetical</span>
              </a>
            </li>
          </ul>
        </li>
        <li>
          <div class="burger-menu__button">
            <a class="interactive-link--regular" href="/tags/show">
              <div>
                <img src="{{ staticAsset('/images/tags.svg') }}" alt="Tags icon">
              </div>
              <span>Tags</span>
            </a>
          </div>
        </li>
      </ul>
    </div>
    <div class="burger-menu__footer">
      <div class="burger-menu__lang-wrapper">
        <div class="lang">
          <div class="lang-current">
            <i class="xh-flag gb"></i>
            <span id="currentLang">English</span>
          </div>
          <img src="{{ staticAsset('/images/arrow-down.svg') }}" alt="Arrow down icon">
        </div>
      </div>
      <div class="burger-menu__info">
        <a class="interactive-link--regular burger-menu__info-link" href="/content-removal">Content removal</a>
        <a class="interactive-link--regular burger-menu__info-link" href="/contact">Contact</a>
        <a class="interactive-link--regular burger-menu__info-link" href="/dmca">DMCA</a>
        <a class="interactive-link--regular burger-menu__info-link" href="/terms-and-conditions">Terms & Conditions</a>
        <a class="interactive-link--regular burger-menu__info-link" href="/privacy-policy">Privacy Policy</a>
        <a class="interactive-link--regular burger-menu__info-link" href="/2257">2257</a>
      </div>
      <div class="burger-menu__media">
        <a class="burger-menu__media-link" href="#">
          <img src="{{ staticAsset('/images/reddit-grey.svg') }}" alt="Reddit icon">
        </a>
        <a class="burger-menu__media-link" href="#">
          <img src="{{ staticAsset('/images/x_twitter-grey.svg') }}" alt="X/twitter icon">
        </a>
        <a class="burger-menu__media-link" href="#">
          <img src="{{ staticAsset('/images/instagram-grey.svg') }}" alt="Instagram icon">
        </a>
      </div>
      <div class="burger-menu__footer-bottom">
        <div class="burger-menu__footer-left">&#169 <a href="/">Midnight.com</a>, {{ date('Y') }}</div>
        <div class="burger-menu__footer-right">
          <img src="{{ staticAsset('/images/rta-small.svg') }}" alt="Rta icon">
        </div>
      </div>
    </div>
  </div>
</div>
