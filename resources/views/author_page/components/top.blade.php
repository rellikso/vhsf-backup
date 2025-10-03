<div class="author-page__top">
  <div class="author-page__top-wrapper"
    style="background-image: url(
      @if($userData['banner'])
        {{ Storage::disk('public')->url($userData['banner']) }}
      @else
        {{ staticAsset('/images/horizontaldummy.jpg') }}
      @endif
    )"
  >
    <div class="author-page__avatar">
      <img src="{{ $storageURLPath }}{{ $userData['avatar'] }}" loading="lazy" alt="{{ $userData['name'] }} avatar">
    </div>
  </div>
</div>
<div class="author-page__bottom">
  <div class="author-page__info">
    @if(Auth::id())
      <button class="
          regular-button
          author-page__follow
          author-page__follow--authorized
          @if($followingAuthor)
            regular-button--dark
            author-page__follow--following
          @else
            regular-button--light
          @endif
        "
        data-author-id="{{ $userData['id'] }}"
      >
        @if($followingAuthor)
          Following
        @else
          Follow
        @endif
      </button>
    @else
      <button class="regular-button regular-button--light author-page__follow author-page__follow--unauthorized" type="button" data-author-id="{{ $userData['id'] }}">Follow</button>
    @endif
    <div class="author-page__author">
      <div class="author-page__author-name">
        <h2>{{ $userData['name'] }}</h2>
        @if(1)
          <img src="{{ staticAsset('/images/unverified-medium.svg') }}" alt="Unverified icon">
        @elseif($userData['creator'])
          <img src="{{ staticAsset('/images/verified-medium.svg') }}" alt="Verified icon">
        @endif
      </div>
      <ul class="author-page__author-indicators">
        <li>
          <span>0</span>
          Rank
        </li>
        <li>
          <span>{{ $userData['views'] }}</span>
          Views
        </li>
        <li>
          @if(empty($userData['followers']))
            <span class="author-page__author-followers">0</span>
            Followers
          @else
            <button id="authorPageFollowersButton">
              <span class="author-page__author-followers">{{ $userData['followers'] }}</span>
              Followers
            </button>
          @endif
        </li>
      </ul>
    </div>
    @if($userData['bio'])
      <p class="author-page__description">{!! $userData['bio'] !!}</p>
    @endif
    @if($userData['link'])
      <a class="author-page__link interactive-link--underlined" href="{{ $userData['link'] }}">{{ $userData['link'] }}</a>
    @endif
    @if($userData['bio'])
      <button class="author-page__showhide" id="authorPageShowHide" type="button">
        <div>
          <img src="{{ staticAsset('/images/arrow-down.svg') }}" alt="Arrow icon">
          <span>Show more</span>
        </d>
      </button>
    @endif
  </div>
</div>
