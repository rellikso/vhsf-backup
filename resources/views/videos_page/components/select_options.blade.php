@php
$rightSideRequest = request()->toArray();

if (isset($videoData, $reelData) && $videoData && $reelData) {
    $videosCount = isset($videoData['total']) ? $videoData['total'] : 0;
    $reelsCount = isset($reelData['total']) ? $reelData['total'] : 0;
    $elemsFrom = isset($videoData['from']) ? $videoData['from'] : 0;
    $elemsTo = isset($videoData['to']) ? $videoData['to'] : 0;
} elseif (isset($videoData) && $videoData) {
    $videosCount = isset($videoData['total']) ? $videoData['total'] : 0;
    $elemsFrom = isset($videoData['from']) ? $videoData['from'] : 0;
    $elemsTo = isset($videoData['to']) ? $videoData['to'] : 0;
} elseif (isset($reelData) && $reelData) {
    $reelsCount = isset($reelData['total']) ? $reelData['total'] : 0;
    $elemsFrom = isset($reelData['from']) ? $reelData['from'] : 0;
    $elemsTo = isset($reelData['to']) ? $reelData['to'] : 0;
}
@endphp

    <p class="videos-page__results">
      Showing
      <span>{{ $elemsFrom }}-{{ $elemsTo }}</span>
      of
      @if(isset($videoData) && $videoData)
      <span>{{ $videosCount }}</span> videos
      @endif
      @if(isset($videoData, $reelData) && $videoData && $reelData)
      •
      @endif
      @if(isset($reelData) && $reelData && isset($reelsCount))
      <span>{{ $reelsCount }}</span> reels
      @endif
    </p>
  </div>
  <div class="videos-page__select-container">
    <div class="videos-page__select-wrapper">
      <select class="videos-page__select" name="created_at" id="videosPagePeriodSelect">
        <option value="all_time"
        @if((array_key_exists('created_at', $rightSideRequest) && $rightSideRequest['created_at'] === 'all_time') || (!array_key_exists('created_at', $rightSideRequest)))
          selected
        @endif
        >All time</option>
        <option value="today"
        @if(array_key_exists('created_at', $rightSideRequest) && $rightSideRequest['created_at'] === 'today')
          selected
        @endif
        >Daily</option>
        <option value="week"
        @if(array_key_exists('created_at', $rightSideRequest) && $rightSideRequest['created_at'] === 'week')
          selected
        @endif
        >Weekly</option>
        <option value="month"
        @if(array_key_exists('created_at', $rightSideRequest) && $rightSideRequest['created_at'] === 'month')
          selected
        @endif
        >Monthly</option>
        <option value="year"
        @if(array_key_exists('created_at', $rightSideRequest) && $rightSideRequest['created_at'] === 'year')
          selected
        @endif
        >Yearly</option>
      </select>
    </div>
    <div class="videos-page__select-wrapper">
      <select class="videos-page__select" name="orderby" id="videosPageSortSelect">
        <option value="created_at"
        @if(array_key_exists('orderby', $rightSideRequest) && $rightSideRequest['orderby'] === 'created_at')
            selected
        @endif
        >Most recent</option>
        <option value="likes_percent"
        @if(array_key_exists('orderby', $rightSideRequest) && $rightSideRequest['orderby'] === 'likes_percent')
          selected
        @endif
        >Top rated</option>
        <option value="views"
        @if(array_key_exists('orderby', $rightSideRequest) && $rightSideRequest['orderby'] === 'views')
            selected
        @endif
        >Most viewed</option>
        @if(isset($videoData))
        <option value="duration"
        @if(array_key_exists('orderby', $rightSideRequest) && $rightSideRequest['orderby'] === 'duration')
            selected
        @endif
        >Longest</option>
        @endif
      </select>
    </div>
  </div>
</div>
<div class="videos-page__mobile-top">
  <div class="videos-page__mobile-options">
    <button class="videos-page__mobile-filter">
      <img class="videos-page__mobile-filter-img" src="{{ staticAsset('/images/filter-icon.svg') }}" alt="Filter icon">
    </button>
    <button class="videos-page__mobile-option" data-id="created_at">Most recent</button>
    <button class="videos-page__mobile-option" data-id="likes_percent">Top rated</button>
    <button class="videos-page__mobile-option" data-id="views">Most viewed</button>
    @if(isset($videoData))
    <button class="videos-page__mobile-option" data-id="duration">Longest</button>
    @endif
  </div>
</div>
