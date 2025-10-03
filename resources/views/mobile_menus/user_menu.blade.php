<div class="mobile-user-menu mobile-menu">
  <div class="mobile-user-menu__menu mobile-menu__menu">
    <div class="mobile-user-menu__top">
      <button class="mobile-user-menu__close mobile-menu__icon-button">
        <img src="{{ staticAsset('/images/cross-small.svg') }}" alt="Cross button icon">
      </button>
    </div>
    <div>
      <div class="mobile-user-menu__user">
        <div class="mobile-user-menu__user-avatar">
          <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($user->avatar) }}" alt="{{ $user->name }} avatar">
        </div>
        <div class="mobile-user-menu__user-info">
          <h2 class="mobile-user-menu__user-name">{{$user->name}}</h2>
          @if($user->hasRole(['creator', 'admin', 'superadmin']))
            <img src="{{ staticAsset('/images/verified-medium.svg') }}" alt="Verified icon">
          @else
            <img src="{{ staticAsset('/images/unverified-medium.svg') }}" alt="Unverified icon">
          @endif
        </div>
        <a class="interactive-link--regular mobile-user-menu__user-link" href="{{route("dashboard")}}">View profile</a>
      </div>
      <ul class="mobile-user-menu__list mobile-menu__list">
        <li>
          <a class="mobile-user-menu__button" href="{{route("subscriptions")}}">
            <img src="{{ staticAsset('/images/subscriptions-icon.svg') }}" alt="Subscription icon">
            <span class="mobile-user-menu__button-name">Subscriptions</span>
          </a>
        </li>
        <li>
          <a class="mobile-user-menu__button" href="{{route("get-verified")}}">
            <img src="{{ staticAsset('/images/get-verified.svg') }}" alt="Not verified icon">
            <span class="mobile-user-menu__button-name">Get Verified</span>
          </a>
        </li>
        <li>
          <a class="mobile-user-menu__button" href="{{route("videos")}}">
            <img src="{{ staticAsset('/images/camera.svg') }}" alt="Camera icon">
            <span class="mobile-user-menu__button-name">Videos</span>
          </a>
        </li>
        <li>
          <a class="mobile-user-menu__button" href="{{route("settings")}}">
            <img src="{{ staticAsset('/images/settings.svg') }}" alt="Settings icon">
            <span class="mobile-user-menu__button-name">Settings</span>
          </a>
        </li>
        <li>
          <form method="post" action="{{route("logout")}}">
            {{ csrf_field() }}
            <button class="mobile-user-menu__button" type="submit">
              <img src="{{ staticAsset('/images/logout.svg') }}" alt="Logout icon">
              <span class="mobile-user-menu__button-name">Logout</span>
            </button>
          </form>
        </li>
      </ul>
    </div>
    <div class="mobile-user-menu__upload">
      <div class="mobile-user-menu__upload-wrapper">
        <div class="mobile-user-menu__upload-list">
          <div>
            <ul>
              {{--
              <li>
                <button>Upload and create reel</button>
              </li>
              --}}
              <li>
                <button class="regular-button regular-button--dark" id="mobileUserMenuSelectionVideo">Create reel from video</button>
              </li>
              <li>
                <button class="regular-button regular-button--dark" id="mobileUserMenuUploadVideo">Upload new video</button>
              </li>
            </ul>
          </div>
        </div>
      </div>
      <button class="regular-button regular-button--dark mobile-user-menu__upload-trigger" type="button">
        <img src="{{ staticAsset('/images/plus.svg') }}" alt="Plus icon">
        Upload
      </button>
    </div>
  </div>
</div>