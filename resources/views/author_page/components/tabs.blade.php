@php
  $videosCount = (isset($videoData['total']) ? $videoData['total'] : 0);
  $reelsCount = (isset($reelData['total']) ? $reelData['total'] :0);

  $videosCount = viewsFormat((int)$videosCount);

  $reelsCount = viewsFormat((int)$reelsCount);

  $activeTab = [];

  $arRequestPath = explode("/", request()->path());
  $arTabs = ['all', 'reels', 'videos', 'following', 'favorites'];
  foreach ($arTabs as $tab) {
    if (preg_match('%\/' . $tab . '(/|$)%', DIRECTORY_SEPARATOR . request()->path())) {
        $activeTab[$tab] = ' author-page__tab--active';
    } else {
        $activeTab[$tab] = ' interactive-link--regular';
    }
  }

  if (!array_intersect($arRequestPath, $arTabs))
    $activeTab['all'] = ' author-page__tab--active';
@endphp

<div class="author-page__tabs">
  <a class="author-page__tab{{ $activeTab['all'] }}" href="/author/{{ $userData['slug'] }}">Home</a>
  <a class="author-page__tab{{ $activeTab['videos'] }}" href="/author/{{ $userData['slug'] }}/videos">Videos</a>
  <a class="author-page__tab{{ $activeTab['reels'] }}" href="/author/{{ $userData['slug'] }}/reels">Reels</a>
  <a class="author-page__tab{{ $activeTab['following'] }}" href="/author/{{ $userData['slug'] }}/following">Following</a>
  @if($userData['favorite'])
  <a class="author-page__tab{{ $activeTab['favorites'] }}" href="/author/{{ $userData['slug'] }}/favorites">Favorites</a>
  @endif
</div>
