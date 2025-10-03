@foreach($comments['data'] as $comment)
  <li class="video-page__comment">
    @if($comment['avatar'])
      <div class="video-page__avatar video-page__avatar--comments">
        <img src="{{ $comment['avatar'] }}" loading="lazy" alt="{{ $comment['name'] }}">
      </div>
    @else
      <div class="video-page__avatar video-page__avatar--comments">
        <img src="{{ staticAsset('/images/anonymous.svg') }}" alt="anonymous">
      </div>
    @endif
    <div class="video-page__comment-content">
      <div class="video-page__comment-author">
        <a class="interactive-link--regular video-page__comment-name" href="/author/{{ $comment['slug'] }}">{{ $comment['name'] }}</a>
        <span class="video-page__comment-date">{{ $comment['created_ago'] }}</span>
      </div>
      <p class="video-page__comment-text">{{ $comment['comment'] }}</p>
    </div>
  </li>
@endforeach
