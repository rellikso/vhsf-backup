@extends('layouts.base')

@section('content')
  <main class="create-reels">
    <div class="create-reels__container">
      <div class="create-reels__top">
        <h1 class="create-reels__title">Create reel</h1>
      </div>
      <div class="create-reels__middle">
        <div class="create-reels__player">
          <div class="create-reels__video-container">
            <div class="create-reels__video-wrapper">
              <img class="create-reels__image" src="" loading="lazy" alt="image">
              <video class="create-reels__video" data-src="{{ $videoData['src'] }}" type="video/mp4" preload="auto" playsinline muted></video>
              <div class="create-reels__cut-window"></div>
            </div>
          </div>
          <div class="create-reels__controls">
            <button class="regular-button regular-button--dark create-reels__controls-button create-reels__controls-button--play">
              <img src="{{ staticAsset('/images/player/mini-play.svg') }}" alt="play">
            </button>
            <div class="create-reels__controls-line">
              <input class="create-reels__controls-timeline" type="range" min="0" max="1" step="1" value="0">
              <div class="create-reels__fakeline">
                <div class="create-reels__fakeline-segment"></div>
              </div>
            </div>
            <button class="regular-button regular-button--dark create-reels__controls-button create-reels__controls-button--volume">
              <img src="{{ staticAsset('/images/player/volume-mute.svg') }}" alt="volume">
            </button>
          </div>
        </div>
        <div class="create-reels__info">
          <div class="create-reels__info-top">
            <form class="create-reels__form" id="createReelsForm" method="POST" action="{{ route('make_reel', ['id' => $videoData['id']]) }}">
              {{ csrf_field() }}
              <input type="hidden" name="video_id" id="videoId" value="{{ $videoData['id'] }}">
              <input type="hidden" name="height" id="reelHeight" value="0">
              <input type="hidden" name="width" id="reelWidth" value="0">
              <input type="hidden" name="position" id="reelPosition" value="0">
              <input type="hidden" name="start" id="reelStart" value="0">
              <input type="hidden" name="duration" id="reelDuration" value="60">
              <textarea class="create-reels__video-title" name="title" id="reelTitle" rows="1" contenteditable value="Test" placeholder="Reel name*" required></textarea>
            </form>
          </div>
          <div class="create-reels__info-bottom">
            <div class="create-reels__time-wrapper">
              <div class="create-reels__horizontal-container">
                <h2 class="create-reels__time-title">Video pos / duration</h2>
                <div class="create-reels__info-horizontal">
                  <div class="create-reels__time-display">
                    <span class="create-reels__time-current">00:00:00</span>
                    <span style="color: #ffffff;">/</span>
                    <span class="create-reels__time-all">00:00:00</span>
                  </div>
                  <button class="regular-button regular-button--dark create-reels__button create-reels__button--start-time" type="button">Go to start</button>
                </div>
              </div>
              <div class="create-reels__horizontal-container">
                <h2 class="create-reels__time-title">Reel start time</h2>
                <div class="create-reels__info-horizontal create-reels__info-horizontal--start">
                  <div class="create-reels__start-wrapper">
                    <input class="create-reels__reel-start create-reels__reel-start--hours" type="number" value="00" data-time="0">
                    :
                    <input class="create-reels__reel-start create-reels__reel-start--minutes" type="number" value="00" data-time="0">
                    :
                    <input class="create-reels__reel-start create-reels__reel-start--seconds" type="number" value="00" data-time="0">
                  </div>
                  <button class="regular-button regular-button--dark create-reels__button create-reels__button--new-time" type="button">Time from video</button>
                </div>
              </div>
            </div>
            <div class="create-reels__info-wrapper">
              <div class="create-reels__position-wrapper">
                <h2 class="create-reels__position-title">Crop position</h2>
                <span class="create-reels__position-display">50%</span>
                <button class="regular-button regular-button--dark create-reels__button create-reels__button--centering" type="button">Center</button>
              </div>
              <div class="create-reels__duration-wrapper">
                <h2 class="create-reels__position-title">Reel duration</h2>
                <div class="create-reels__duration-buttons">
                  <button class="regular-button regular-button--dark create-reels__button create-reels__button--duration create-reels__button--less" type="button"></button>
                  <input class="create-reels__duration-display" type="number" value="0">
                  <button class="regular-button regular-button--dark create-reels__button create-reels__button--duration create-reels__button--more" type="button"></button>
                </div>
              </div>
            </div>
            <button class="regular-button regular-button--light create-reels__button create-reels__button--creating" type="submit" form="createReelsForm" disabled>Create reel</button>
          </div>
        </div>
      </div>
      <div class="create-reels__bottom">
        <div class="create-reels__frames-line">
          <div class="create-reels__line-wrapper"></div>
        </div>
      </div>
    </div>
    <div class="create-reels__modal
      @if(session()->has('success') && $reel)
        create-reels__modal--open
      @endif
      ">
      <div class="create-reels__modal-block">
        <div class="create-reels__modal-top">
          <h2 class="modal-component__main-title">Viewing the created reel</h2>
          <button class="modal-component__close create-reels__close create-reels__modal-cross">
            <img src="{{ staticAsset('/images/cross-small.svg') }}" alt="cross">
          </button>
        </div>
        <div class="create-reels__modal-middle" oncontextmenu="return false;">
          <div class="create-reels__modal-wrapper">
            <button class="create-reels__modal-play" type="button">
              <img src="{{ staticAsset('/images/player/play.svg') }}" alt="pause">
            </button>
            <video class="create-reels__modal-video" data-src="{!! $reelData['reel_path'] ?? '' !!}" type="video/mp4" preload="auto" playsinline loop muted></video>
            <div class="create-reels__modal-control">
              <button class="create-reels__modal-volume">
                <img src="{{ staticAsset('/images/player/volume-mute.svg') }}" alt="volume">
              </button>
              <input class="create-reels__modal-timeline" type="range" min="0" max="1" step="1" value="0">
              <p class="create-reels__modal-time">0:00</p>
            </div>
          </div>
        </div>
        <div class="create-reels__modal-bottom">
          <input id="createReelId" type="hidden" name="reel_id" value="{{ $reelData['id'] ?? '' }}">
          <div class="create-reels__modal-buttons">
            <button class="regular-button regular-button--dark create-reels__button create-reels__close create-reels__button--db-100">Delete reel & Continue</button>
            <button class="regular-button regular-button--dark create-reels__button create-reels__close-exit create-reels__button--db-100">Delete reel & Exit</button>
          </div>
          <div class="create-reels__modal-buttons">
            <button class="regular-button regular-button--light create-reels__button create-reels__button--submit create-reels__button--modal-close create-reels__button--db-100">Save reel & Continue create</button>
            <a class="regular-button regular-button--light create-reels__button create-reels__button--submit create-reels__button--db-100" href="/">Save reel & Exit</a>
          </div>
        </div>
        <div class="create-reels__modal-error">
          <div>
            <span>Something went wrong...</span>
          </div>
        </div>
      </div>
    </div>
    <div class="create-reels__modal-confirm">
      <div>
        <span>Confirm deleting the created video and return to the previous screen.</span>
        <div>
          <button class="create-reels__button create-reels__cancel">Cancel</button>
          <form method="post" action="/deletevideo">
            {{ csrf_field() }}
            <input type="hidden" name="video_type" value="reel">
            <input type="hidden" name="video_id" value="{{ $reelData['id'] ?? '' }}">
            <input id="createReelsBackUrl" type="hidden" name="back_url" value="/create-reel/{{ $preParam }}/{{ $videoData['slug'] }}">
            <button class="create-reels__button create-reels__button--submit create-reels__post">Confirm</button>
          </form>
        </div>
      </div>
    </div>
  </main>
@endsection

@section('viewsScripts')
  <script type="text/javascript">
    let incomingFrames = '{!! json_encode($videoData['frames']) !!}';
    let incomingFramesNum = {{ count($videoData['frames']) }};
    let incomingFramesPath = '{{ $path }}';
  </script>
@endsection
