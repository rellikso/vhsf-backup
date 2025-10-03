@extends('layouts/base')

@section('open_graph')
	<meta property="og:type" content="video.movie" />
	<meta property="og:image" content="{{ $videoData['poster'] }}" />
@endsection

@section('schema_markup_json_video')
	@php
	$thumbnailUrl = '/storage/' . str_replace($storageURLPath, '', $videoData['poster']);
	@endphp
	<x-video-object
		title="{{ $videoData['title'] }}"
		url="/video/{{ $videoData['slug'] }}"
		description="{{ $videoData['description'] }}"
		thumbnailUrl="{{ $thumbnailUrl }}"
		duration="{{ $videoData['duration'] }}"
		uploadDate="{{ $videoData['created_at'] }}"
		contentUrl="{{ $storageURLPath }}{{ $videoData['playlist'] }}"
		watchAction="{{ $videoData['views_accurately'] }}"
		likeAction="{{ $videoData['likes_accurately'] }}"
		bookmarkAction="{{ $videoData['favorites_accurately'] }}"
		authorName="{{ $videoData['user_name'] }}"
		authorUrl="/author/{{ $videoData['user_slug'] }}"
		authorLogo="{{ $videoData['avatar'] }}"
	/>
@endsection

@section('content')
	<main class="video-page">
		<section class="video-page__left-side">
			<div class="video-page__player-wrapper">
				<video
					id="player"
					class="video-js video-page__player"
					controls
					playsinline
					autoplay
					muted
					preload="auto"
					poster="{{ $videoData['poster'] }}"
					data-setup='{}'
				>
					@if(array_key_exists('mp4s', $videoData))
						@foreach($videoData['mp4s'] as $key => $mp4)
							<source src="{{$storageURLPath}}{{$mp4}}" type="{{ $videoData['sourcetype'] }}" label="{{$key}}P"></source>
						@endforeach
					@else
						<source src="{{$storageURLPath}}{{$videoData['playlist']}}" type="{{ $videoData['sourcetype'] }}"></source>
					@endif
					<track name="thumbnails" kind="metadata" src="{{$videoData['metadata']}}"></track>
					@if($videoData['captions'])
					<track name="captions" kind="metadata" src="{{$videoData['captions']}}"></track>
					@endif
					<p class="vjs-no-js">
						To view this video please enable JavaScript, and consider upgrading to a
						web browser that
						<a href="https://videojs.com/html5-video-support/" target="_blank">
						supports HTML5 video
						</a>
					</p>
				</video>
			</div>
			<div class="video-page__main video-page__main--first">
				<div class="video-page__title-container">
					<h1>{!! $videoData['title'] !!}</h1>
					<ul class="video-page__indicators">
						<li>
							<img src="{{ staticAsset('/images/like-icon.svg') }}" alt="Like icon" loading="lazy">
							<span class="video-page__indicators--like">{{ $videoData['likes_percent'] }}%</span>
						</li>
						<li>
							<img src="{{ staticAsset('/images/eye.svg') }}" alt="Eye icon" loading="lazy">
							<span>{{ $videoData['views'] }}</span>
						</li>
						<li>
							<img src="{{ staticAsset('/images/calendar-icon.svg') }}" alt="Calendar icon" loading="lazy">
							<span>{{$videoData['created_ago']}}</span>
						</li>
					</ul>
					<ul class="video-page__buttons video-page__buttons--title">
						<li>
							@if($user)
								<button
									class="
										regular-button
										video-page__button-like
										video-page__button-like--authorized
										@if($videoData['liked'])
											regular-button--light
											video-page__button-like--selected
										@else
											regular-button--dark
										@endif
									"
									type="button"
									data-video-id="{{ $videoData['id'] }}"
									data-user-id="{{ $user->id ?? 0 }}"
								>
									<div class="video-page__button-tip">
										<div>
											<p>
												<strong>Like</strong>
											</p>
										</div>
									</div>
									<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
										<path d="M3.5 7.5H0.5V15.5H3.5V7.5Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
										<path d="M5.5 15.5H12.4C12.855 15.4999 13.2963 15.3447 13.6512 15.06C14.0061 14.7753 14.2533 14.3781 14.352 13.934L15.463 8.934C15.5281 8.64133 15.5265 8.33778 15.4584 8.04579C15.3903 7.75381 15.2574 7.48088 15.0696 7.24717C14.8818 7.01347 14.6439 6.82498 14.3734 6.69565C14.1029 6.56632 13.8068 6.49945 13.507 6.5H9.5V2.5C9.5 1.96957 9.28929 1.46086 8.91421 1.08579C8.53914 0.710714 8.03043 0.5 7.5 0.5L5.5 6.5" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
									</svg>
									<span>{{ $videoData['likes'] }}</span>
								</button>
							@else
								<button class="regular-button regular-button--dark video-page__button-like video-page__button--unauthorized" type="button">
									<div class="video-page__button-tip">
										<div>
											<p>
												<strong>Like</strong>
											</p>
										</div>
									</div>
									<img src="{{ staticAsset('/images/like-icon-white.svg') }}" alt="Like icon" loading="lazy">
									<span>{{ $videoData['likes'] }}</span>
								</button>
							@endif
						</li>
						<li>
							@if($user)
								<button
									class="
										regular-button
										video-page__button-bookmark
										video-page__button-bookmark--authorized
										@if($videoData['favorite'])
											regular-button--light
											video-page__button-like--selected
										@else
											regular-button--dark
										@endif	
									"
									type="button"
									data-video-id="{{ $videoData['id'] }}"
									data-user-id="{{ $user->id ?? 0 }}">
									<div class="video-page__button-tip">
										<div>
											<p>
												<strong>Save</strong>
											</p>
										</div>
									</div>
									<svg width="12" height="16" viewBox="0 0 12 16" fill="none" xmlns="http://www.w3.org/2000/svg">
										<path d="M6 4.5V8.5" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
										<path d="M4 6.5H8" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
										<path d="M0.5 15.5L6 11.5L11.5 15.5V2C11.5 1.172 10.828 0.5 10 0.5H2C1.172 0.5 0.5 1.172 0.5 2V15.5Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
									</svg>
									<span>{{$videoData['favorites'] ?? 0 }}</span>
								</button>
							@else
								<button class="regular-button regular-button--dark video-page__button-bookmark video-page__button--unauthorized" type="button">
									<div class="video-page__button-tip">
										<div>
											<p>
												<strong>Save</strong>
											</p>
										</div>
									</div>
									<img src="{{ staticAsset('/images/bookmark-icon-white.svg') }}" alt="Bookmark icon" loading="lazy">
									<span>{{$videoData['favorites'] ?? 0 }}</span>
								</button>
							@endif
						</li>
						<li>
							<div class="regular-button regular-button--dark video-page__button-menu">
								<div class="video-page__button-tip">
									<div>
										<p>
											<strong>Share</strong>
										</p>
									</div>
								</div>
								<img src="{{ staticAsset('/images/share-icon-white.svg') }}" alt="Share icon" loading="lazy">
								<div class="video-page__button-wrapper">
									<div class="video-page__button-submenu">
										<div>
											<span></span>
											<ul>
												<li>
													<button class="video-page__button-share" type="button">
														<img class="video-page__button-img--share" src="{{ staticAsset('/images/share-icon-color.svg') }}" alt="Share icon" loading="lazy">
														<img class="video-page__button-img--check" src="{{ staticAsset('/images/checkmark-green-big.svg') }}" alt="Checkmark icon" loading="lazy">
														Copy link
													</button>
												</li>
												<li>
													<a href="//twitter.com/share?text={!! $videoData['title'] !!}&url={{ env('APP_URL') }}/video/{{ $videoData['slug'] }}" target="_blank" rel="noopener noreferrer nofollow">
														<img src="{{ staticAsset('/images/x_twitter-icon-color.svg') }}" alt="X/twitter logo icon" loading="lazy">
														Twitter
													</a>
												</li>
												<li>
													<a href="//www.reddit.com/submit?url={{ env('APP_URL') }}/video/{{ $videoData['slug'] }}&title={!! $videoData['title'] !!}" target="_blank" rel="noopener noreferrer nofollow">
														<img src="{{ staticAsset('/images/reddit-icon-color.svg') }}" alt="Reddit logo icon" loading="lazy">
														Reddit
													</a>
												</li>
											</ul>
										</div>
									</div>
								</div>
							</div>
						</li>
						<li>
							@if($user)
								<a class="regular-button regular-button--dark video-page__button-create video-page__button-create--authorized" href="/create-reel/video/{{ $videoData['slug'] }}">
									<img src="{{ staticAsset('/images/reel-icon-white.svg') }}" alt="Reel icon" loading="lazy">
									<span>Create</span>
								</a>
							@else
								<button class="regular-button regular-button--dark video-page__button--unauthorized" type="button">
									<img src="{{ staticAsset('/images/reel-icon-white.svg') }}" alt="Reel icon" loading="lazy">
									<span>Create</span>
								</button>
							@endif
						</li>
						<li>
							<div class="regular-button regular-button--dark video-page__button-menu">
								<img src="{{ staticAsset('/images/horizontal-dots-white.svg') }}" alt="Three dots icon" loading="lazy">
								<div class="video-page__button-wrapper">
									<div class="video-page__button-submenu">
										<div>
											<span></span>
											<ul>
												<li>
													@if($user)
														<a href="{!! $videoData['download_src'] !!}" download="{{ $videoData['title'] }}">
															<img src="{{ staticAsset('/images/download-icon-white.svg') }}" alt="Download icon" loading="lazy">
															Download
														</a>
													@else
														<button class="video-page__button--unauthorized" type="button">
															<img src="{{ staticAsset('/images/download-icon-white.svg') }}" alt="Download icon" loading="lazy">
															Download
														</button>
													@endif
												</li>
												<li>
													<a href="/content-removal/video/{{ $videoData['slug'] }}">
														<img src="{{ staticAsset('/images/flag-icon-white.svg') }}" alt="Flag icon" loading="lazy">
														Report
													</a>
												</li>
											</ul>
										</div>
									</div>
								</div>
							</div>
						</li>
					</ul>
				</div>
				<ul class="video-page__indicators video-page__indicators--desktop">
					<li>
						<img src="{{ staticAsset('/images/like-icon.svg') }}" alt="Like icon" loading="lazy">
						<span class="video-page__indicators-like">{{ $videoData['likes_percent'] }}%</span>
					</li>
					<li>
						<img src="{{ staticAsset('/images/eye.svg') }}" alt="Eye icon" loading="lazy">
						<span>{{ $videoData['views'] }}</span>
					</li>
					<li>
						<img src="{{ staticAsset('/images/calendar-icon.svg') }}" alt="Calendar icon" loading="lazy">
						<span>{{$videoData['created_ago']}}</span>
					</li>
				</ul>
				<ul class="video-page__buttons video-page__buttons--main video-page__buttons--mt-24">
					<li>
						@if($user)
							<button
								class="
									regular-button
									video-page__button-like
									video-page__button-like--authorized
									@if($videoData['liked'])
										regular-button--light
										video-page__button-like--selected
									@else
										regular-button--dark
									@endif
								"
								type="button"
								data-video-id="{{ $videoData['id'] }}"
								data-user-id="{{ $user->id ?? 0 }}"
							>
							<div class="video-page__button-tip">
									<div>
										<p>
											<strong>Like</strong>
										</p>
									</div>
								</div>
								<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M3.5 7.5H0.5V15.5H3.5V7.5Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
									<path d="M5.5 15.5H12.4C12.855 15.4999 13.2963 15.3447 13.6512 15.06C14.0061 14.7753 14.2533 14.3781 14.352 13.934L15.463 8.934C15.5281 8.64133 15.5265 8.33778 15.4584 8.04579C15.3903 7.75381 15.2574 7.48088 15.0696 7.24717C14.8818 7.01347 14.6439 6.82498 14.3734 6.69565C14.1029 6.56632 13.8068 6.49945 13.507 6.5H9.5V2.5C9.5 1.96957 9.28929 1.46086 8.91421 1.08579C8.53914 0.710714 8.03043 0.5 7.5 0.5L5.5 6.5" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
								</svg>
								<span>{{ $videoData['likes'] }}</span>
							</button>
						@else
							<button class="regular-button regular-button--dark video-page__button-like video-page__button--unauthorized" type="button">
								<div class="video-page__button-tip">
									<div>
										<p>
											<strong>Like</strong>
										</p>
									</div>
								</div>
								<img src="{{ staticAsset('/images/like-icon-white.svg') }}" alt="Like icon" loading="lazy">
								<span>{{ $videoData['likes'] }}</span>
							</button>
						@endif
					</li>
					<li>
						@if($user)
							<button
								class="
									regular-button
									video-page__button-bookmark
									video-page__button-bookmark--authorized
									@if($videoData['favorite'])
										regular-button--light
										video-page__button-like--selected
									@else
										regular-button--dark
									@endif	
								"
								type="button"
								data-video-id="{{ $videoData['id'] }}"
								data-user-id="{{ $user->id ?? 0 }}">
								<div class="video-page__button-tip">
									<div>
										<p>
											<strong>Save</strong>
										</p>
									</div>
								</div>
								<svg width="12" height="16" viewBox="0 0 12 16" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M6 4.5V8.5" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
									<path d="M4 6.5H8" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
									<path d="M0.5 15.5L6 11.5L11.5 15.5V2C11.5 1.172 10.828 0.5 10 0.5H2C1.172 0.5 0.5 1.172 0.5 2V15.5Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
								</svg>
								<span>{{$videoData['favorites'] ?? 0 }}</span>
							</button>
						@else
							<button class="regular-button regular-button--dark video-page__button-bookmark video-page__button--unauthorized" type="button">
								<div class="video-page__button-tip">
									<div>
										<p>
											<strong>Save</strong>
										</p>
									</div>
								</div>
								<img src="{{ staticAsset('/images/bookmark-icon-white.svg') }}" alt="Bookmark icon" loading="lazy">
								<span>{{$videoData['favorites'] ?? 0 }}</span>
							</button>
						@endif
					</li>
					<li>
						<div class="regular-button regular-button--dark video-page__button-menu video-page__button-menu-mobile mobile-share">
							<img src="{{ staticAsset('/images/share-icon-white.svg') }}" alt="Share icon" loading="lazy">
						</div>
					</li>
					<li>
						@if($user)
							<a class="regular-button regular-button--dark video-page__button-create video-page__button-create--authorized" href="/create-reel/video/{{ $videoData['slug'] }}">
								<img src="{{ staticAsset('/images/reel-icon-white.svg') }}" alt="Reel icon" loading="lazy">
								<span>Create</span>
							</a>
						@else
							<button class="regular-button regular-button--dark video-page__button--unauthorized" type="button">
								<img src="{{ staticAsset('/images/reel-icon-white.svg') }}" alt="Reel icon" loading="lazy">
								<span>Create</span>
							</button>
						@endif
					</li>
					<li>
						@if($user)
							<a class="regular-button regular-button--dark" href="{!! $videoData['download_src'] !!}" download="{{ $videoData['title'] }}">
								<img src="{{ staticAsset('/images/download-icon-white.svg') }}" alt="Download icon" loading="lazy">
							</a>
						@else
							<button class="regular-button regular-button--dark video-page__button--unauthorized" type="button">
								<img src="{{ staticAsset('/images/download-icon-white.svg') }}" alt="Download icon" loading="lazy">
							</button>
						@endif
					</li>
					<li>
						<a class="regular-button regular-button--dark" href="/content-removal">
							<img src="{{ staticAsset('/images/flag-icon-white.svg') }}" alt="Flag icon" loading="lazy">
						</a>
					</li>
				</ul>
				<div class="video-page__submenu-outside mobile-share">
					<div class="video-page__button-submenu">
						<div>
							<span></span>
							<ul>
								<li>
									<button class="video-page__button-share" type="button">
										<img class="video-page__button-img--share" src="{{ staticAsset('/images/share-icon-color.svg') }}" alt="Share icon" loading="lazy">
										<img class="video-page__button-img--check" src="{{ staticAsset('/images/checkmark-green-big.svg') }}" alt="Checkmark icon" loading="lazy">
										Copy link
									</button>
								</li>
								<li>
									<a href="//twitter.com/share?text={!! $videoData['title'] !!}&url={{ env('APP_URL').$storageURLPath }}video/{{ $videoData['slug'] }}" target="_blank" rel="noopener noreferrer nofollow">
										<img src="{{ staticAsset('/images/x_twitter-icon-color.svg') }}" alt="X/twitter logo icon" loading="lazy">
										Twitter
									</a>
								</li>
								<li>
									<a href="//www.reddit.com/submit?url={{ env('APP_URL').$storageURLPath }}video/{{ $videoData['slug'] }}&title={!! $videoData['title'] !!}" target="_blank" rel="noopener noreferrer nofollow">
										<img src="{{ staticAsset('/images/reddit-icon-color.svg') }}" alt="Reddit logo icon" loading="lazy">
										Reddit
									</a>
								</li>
							</ul>
						</div>
					</div>
				</div>
				<div class="video-page__author">
					<div class="video-page__author-container">
						<div class="video-page__avatar video-page__avatar--big video-page__avatar--mr-0">
							<img src="{{ $videoData['avatar'] }}" loading="lazy" alt="{!! $videoData['user_name'] !!} avatar" loading="lazy">
						</div>
						<div class="video-page__author-wrapper">
							<div class="video-page__author-title">
								@if($videoData['external_creator'])
									<img src="{{ staticAsset('/images/unverified.svg') }}" alt="Unverified icon" loading="lazy">
								@elseif($videoData['creator'])
									<img src="{{ staticAsset('/images/verified.svg') }}" alt="Verified icon" loading="lazy">
								@endif
								<a class="interactive-link--regular video-page__author-name" href="/author/{{ $videoData['user_slug'] }}">{!! $videoData['user_name'] !!}</a>
							</div>
							<div class="video-page__author-info">
								<span>{{ $videoData['videos'] ?? 0 }}</span>
								videos
								•
								<span class="video-page__author-followers">{{ $videoData['followers'] ?? 0 }}</span>
								followers
							</div>
						</div>
					</div>
					@if($user)
						@if($user['id'] != $videoData['user_id'])
							<button
								class="
									regular-button
									video-page__author-follow
									video-page__author-follow--authorized
									@if($videoData['following'])
										regular-button--dark
										video-page__author-follow--following
									@else
										regular-button--light
									@endif
								"
								data-author-id="{{ $videoData['user_id'] }}">
								@if($videoData['following'])
									Following
								@else
									Follow
								@endif
							</button>
						@endif
					@else
						<button class="regular-button regular-button--light video-page__author-follow video-page__button--unauthorized">
							Follow
						</button>
					@endif
				</div>
				@if($videoData['pornstars'])
					<div class="video-page__list">
						<h2 class="video-page__list-title">Pornstars</h2>
						<ul class="video-page__list-wrapper">
							@foreach($videoData['pornstars'] as $pornstar)
								<li class="video-page__list-pornstars">
									<div class="video-page__avatar video-page__avatar--mr-0">
										<img src="{{ $pornstar['avatar'] }}" loading="lazy" alt="{{ $pornstar['name'] }} avatar" loading="lazy">
									</div>
									<a class="interactive-link--regular" href="/author/{{ $pornstar['slug'] }}">{!! $pornstar['name'] !!}</a>
								</li>
							@endforeach
						</ul>
					</div>
				@endif
				@if(!empty($videoData['categories']))
					<div class="video-page__list">
						<h2 class="video-page__list-title">Categories</h2>
						<ul class="video-page__list-wrapper video-page__list-wrapper--gap-8">
							@foreach ($videoData['categories'] as $category)
								<li class="video-page__list-cattags">
									<a href="/categories/{{$category['category_slug']}}" rel="category">
										{!! $category['category_name'] !!}
									</a>
								</li>
							@endforeach
						</ul>
					</div>
				@endif
				@if($videoData['description'])
				<div class="video-page__description">
					<h2 class="video-page__list-title">Description</h2>
					<p>{{ $videoData['description'] }}</p>
				</div>
				@endif
				@if($videoData['sections'])
				<div class="video-page__list">
					<h2 class="video-page__list-title">Sections</h2>
					<ul class="video-page__list-wrapper">
						@foreach($videoData['sections'] as $time => $data)
						<li class="video-page__list-sections">
							<button class="video-page__list-section" type="button" data-point="{{ strtotime('1970-01-01 ' . $time . 'GMT') }}">
								<div>
									<img src="{{ $data['src'] }}" alt="{{ $data['caption'] }}" loading="lazy">
								</div>
								<div>
									<b class="video-page__point-time">{{ $data['caption'] }}</b>
									<p>{{ $time }}</p>
								</div>
							</button>
						</li>
						@endforeach
					</ul>
				</div>
				@endif
				@if(!empty($videoData['tags']))
					<div class="video-page__list">
						<h2 class="video-page__list-title">Tags</h2>
						<ul class="video-page__list-wrapper video-page__list-wrapper--gap-8">
							@foreach ($videoData['tags'] as $tag)
								<li class="video-page__list-cattags">
									<a href="/tags/{{$tag['slug']}}" rel="tag">
										{!! str_replace('-', ' ', ucfirst($tag['tag'])) !!}
									</a>
								</li>
							@endforeach
						</ul>
					</div>
				@endif
				@if ($reelsFromVideo)
				<div class="video-page__hidden-container video-page__hidden-container--visible">
					<div>
						<h2 class="video-page__hidden-title">Reels made from this video</h2>
						<div class="video-page__hidden-reels">
							<div class="swiper-reels-template swiper-reels-template--small">
								<div class="swiper-wrapper">
									@foreach($reelsFromVideo as $reel)
									<div class="swiper-slide">
										<a class="video-page__hidden-reel" href="/reel/{{$reel['slug']}}">
											<div class="video-page__hidden-preview" data-video="{{$storageURLPath}}{{ $reel['reel_path'] }}">
												<img class="video-page__hidden-preview--img" src="{{ $storageURLPath }}{!! $reel['preview'] !!}" alt="{!! $reel['title'] !!}" loading="lazy">
												<div class="video-page__hidden-display"></div>
											</div>
										</a>
									</div>
									@endforeach
								</div>
							</div>
							<button class="reels-pagination-button reels-pagination-button--small-prev">
								<img src="{{ staticAsset('/images/slide-arrow.svg') }}" alt="Previous arrow icon" loading="lazy">
							</button>
							<button class="reels-pagination-button reels-pagination-button--small-next">
								<img src="{{ staticAsset('/images/slide-arrow.svg') }}" alt="Next arrow icon" loading="lazy">
							</button>
						</div>
					</div>
				</div>
				<div class="video-page__showhide">
					<div class="video-page__showhide-line"></div>
					<button class="video-page__showhide-button" id="videoPageShowHide" type="button">
						<img src="{{ staticAsset('/images/arrow-up.svg') }}" alt="Arrow icon" loading="lazy">
						<span>Show less</span>
					</button>
					<div class="video-page__showhide-line"></div>
				</div>
				@endif
				<div class="video-page__comments">
					<span class="video-page__comments-counter">
						<span class="video-page__comments-number">{{ $videoData['comments'] }}</span>
						comments
					</span>
					<div class="video-page__comments-writing">
						@if($user)
							<div class="video-page__avatar video-page__avatar--mr-0 video-page__avatar--mt-4">
								<img src="{{ Storage::disk('public')->url($user->avatar) }}" alt="{{ $user->name }} avatar" loading="lazy">
							</div>
						@else
							<div class="video-page__avatar video-page__avatar--mr-0 video-page__avatar--mt-4">
								<img src="{{ staticAsset('/images/anonymous.svg') }}" alt="Anonymous avatar" loading="lazy">
							</div>
						@endif
						<div class="video-page__comments-write">
							<textarea class="video-page__comments-input" placeholder="Tell us what you think..." id="videoPageInput"></textarea>
							@if($user)
								<div class="video-page__comments-pseudoinput">
									<button class="regular-button regular-button--light video-page__comments-send video-page__comments-send--authorized">
										<img src="{{ staticAsset('/images/send.svg') }}" alt="Paper plane icon" loading="lazy">
									</button>
								</div>
							@else
								<div class="video-page__comments-pseudoinput">
									<button class="regular-button regular-button--light video-page__comments-send video-page__button--unauthorized">
										<img src="{{ staticAsset('/images/send.svg') }}" alt="Paper plane icon" loading="lazy">
									</button>
								</div>
							@endif
						</div>
					</div>
					<ul class="video-page__comments-list">
						{!! $commentsHTML !!}
					</ul>
					@if($comments['last_page'] > 1)
						<button class="interactive-link--regular video-page__comments-more">
							<span></span>
							Load more
							<span></span>
						</button>
					@endif
				</div>
				{{--
				<div class="video-page__mobile-banner">
					<a href="#" target="_blank">
						<div class="video-page__banner" style="background-image: url('{{ staticAsset('/images/ad-300x250.svg') }}')""></div>
					</a>
				</div>
				--}}
			</div>
			<div class="video-page__separator"></div>
			<div class="video-page__main video-page__main--last">
				<h2 class="video-page__videos-title">Related videos</h2>
				<div class="video-list-template video-page__videos-wrapper">
					@php
						$mobileRelatedCounter = 0;
					@endphp
					@foreach($relatedVideos as $relatedVideo)
						@if($mobileRelatedCounter <= 3)
							<div class="video-list-template__item">
								<a class="video-list-template__video-container" href="/video/{{$relatedVideo['slug']}}">
									<div class="video-list-template__image-wrapper" data-video="{{$storageURLPath}}{{$relatedVideo['live_preview']}}">
										<img class="video-list-template__image" src="{{$storageURLPath}}{{$relatedVideo['preview']}}" alt="{!!$relatedVideo['title']!!}" loading="lazy">
										<div class="video-list-template__duration">
											<span>{{$relatedVideo['duration']}}</span>
										</div>
										<div class="regular-over-display video-list-template__display"></div>
									</div>
								</a>
								<div class="video-list-template__title-container">
									<ul class="poster-menu">
										<li>
											<button class="
													poster-menu__button
													@if($relatedVideo['favorite'])
														poster-menu__button--favorite
													@endif
													@if(!is_null($user))
														poster-menu__button--authorized
													@else
														poster-menu__button--unauthorized
													@endif
												"
												type="button"
												data-name="bookmark"
												data-video-id="{{ $relatedVideo['id'] }}"
												data-user-id="{{ $user->id ?? 0 }}"
											>
												<div class="poster-menu__img">
													<svg width="16" height="20" viewBox="0 0 12 16" fill="none" xmlns="http://www.w3.org/2000/svg">
														<path d="M0.5 15.5L6 11.5L11.5 15.5V2C11.5 1.172 10.828 0.5 10 0.5H2C1.172 0.5 0.5 1.172 0.5 2V15.5Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
														<path d="M6 4.5V8.5" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
														<path d="M4 6.5H8" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
													</svg>
												</div>
												<span>
													@if($relatedVideo['favorite'])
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
													@if($relatedVideo['following'])
														poster-menu__button--follow
													@endif
													@if(!is_null($user))
														poster-menu__button--authorized
													@else
														poster-menu__button--unauthorized
													@endif
												"
												type="button"
												data-name="follow"
												data-author-id="{{ $relatedVideo['user_id'] }}"
											>
												<div class="poster-menu__img">
													<svg width="20" height="20" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
														<path d="M2.562 10C1.93708 10.3461 1.41625 10.8533 1.05363 11.4688C0.691016 12.0843 0.499851 12.7856 0.5 13.5V15.5H15.5V13.5C15.5001 12.7856 15.309 12.0843 14.9464 11.4688C14.5838 10.8533 14.0629 10.3461 13.438 10" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
														<path d="M11.5 4C11.5 2.067 9.933 0.5 8 0.5C6.067 0.5 4.5 2.067 4.5 4V6C4.5 7.933 6.067 9.5 8 9.5C9.933 9.5 11.5 7.933 11.5 6V4Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
													</svg>
												</div>
												<span>
													@if($relatedVideo['following'])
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
													<img class="poster-menu__img-share" src="{{ staticAsset('/images/share-icon-white.svg') }}" alt="Share icon" loading="lazy">
													<img class="poster-menu__img-checkmark" src="{{ staticAsset('/images/checkmark-icon-green.svg') }}" alt="Checkmark icon" loading="lazy">
												</div>
												Share
												<div class="poster-menu__button-display"></div>
											</button>
										</li>
										<li>
											@if($user)
												<a class="poster-menu__button" href="/create-reel/video/{{$relatedVideo['slug']}}">
											@else
												<button class="poster-menu__button poster-menu__button--unauthorized" type="button">
											@endif
												<div class="poster-menu__img">
													<img src="{{ staticAsset('/images/reel-icon-white.svg') }}" alt="Reel icon" loading="lazy">
												</div>
												Create reel
											@if($user)
													<div class="poster-menu__button-display poster-menu__button-create"></div>
												</a>
											@else
													<div class="poster-menu__button-display"></div>
												</button>
											@endif
										</li>
									</ul>
									<a class="interactive-link--regular video-list-template__title" href="/video/{{$relatedVideo['slug']}}">{!!$relatedVideo['title']!!}</a>
									<button class="video-list-template__show-menu show-poster-menu" type="button">
										<img class="show-poster-menu-img" src="{{ staticAsset('/images/circles-icon.svg') }}" alt="Three circles icon" loading="lazy">
									</button>
								</div>
								<div class="video-list-template__info">
									<div class="video-list-template__description">
										<a class="interactive-link--regular video-list-template__author" href="/author/{{ $relatedVideo['user_slug'] }}">{!! $relatedVideo['user_name'] !!}</a>
										@if($relatedVideo['external_creator'])
											<img src="{{ staticAsset('/images/unverified.svg') }}" alt="Unverified icon" loading="lazy">
										@elseif($relatedVideo['creator'])
											<img src="{{ staticAsset('/images/verified.svg') }}" alt="Verified icon" loading="lazy">
										@endif
									</div>
									<div class="video-list-template__description">
										@if($relatedVideo['liked'])
											<img src="{{ staticAsset('/images/liked-icon.svg') }}" alt="Liked icon" loading="lazy">
										@else
											<img src="{{ staticAsset('/images/like-icon.svg') }}" alt="Like icon" loading="lazy">
										@endif
										<span>
											{{ $relatedVideo['likes_percent'] }}%
										</span>
									</div>
									<div class="video-list-template__description">
										<img src="{{ staticAsset('/images/eye.svg') }}" alt="Eye icon" loading="lazy">
										<span>
											{{$relatedVideo['views']}}
										</span>
									</div>
								</div>
							</div>
							@php
								$mobileRelatedCounter++;
							@endphp
						@endif
					@endforeach
				</div>
				{{--
				<div class="video-page__mobile-banner video-page__mobile-banner--bottom">
					<a href="#" target="_blank">
						<div class="video-page__banner" style="background-image: url('{{ staticAsset('/images/ad-300x250.svg') }}')""></div>
					</a>
				</div>
				--}}
				{{--
				<div class="video-page__main-banner">
					@include('bottom_banner/index')
				</div>
				--}}
			</div>
		</section>
		<aside class="video-page__right-side">
			@foreach($relatedVideos as $relatedVideo)
				<div class="video-list-template__item">
					<a class="video-list-template__video-container" href="/video/{{$relatedVideo['slug']}}">
						<div class="video-list-template__image-wrapper video-list-template__image-wrapper--side" data-video="{{$storageURLPath}}{{$relatedVideo['live_preview']}}">
							<img class="video-list-template__image" src="{{$storageURLPath}}{{$relatedVideo['preview']}}" alt="{!!$relatedVideo['title']!!}" loading="lazy">
							<div class="video-list-template__duration">
								<span>{{$relatedVideo['duration']}}</span>
							</div>
							<div class="regular-over-display video-list-template__display"></div>
						</div>
					</a>
					<div class="video-list-template__title-container">
						<ul class="poster-menu">
							<li>
								<button class="
										poster-menu__button
										@if($relatedVideo['favorite'])
											poster-menu__button--favorite
										@endif
										@if(!is_null($user))
											poster-menu__button--authorized
										@else
											poster-menu__button--unauthorized
										@endif
									"
									type="button"
									data-name="bookmark"
									data-video-id="{{ $relatedVideo['id'] }}"
									data-user-id="{{ $user->id ?? 0 }}"
								>
									<div class="poster-menu__img">
										<svg width="16" height="20" viewBox="0 0 12 16" fill="none" xmlns="http://www.w3.org/2000/svg">
											<path d="M0.5 15.5L6 11.5L11.5 15.5V2C11.5 1.172 10.828 0.5 10 0.5H2C1.172 0.5 0.5 1.172 0.5 2V15.5Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
											<path d="M6 4.5V8.5" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
											<path d="M4 6.5H8" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
										</svg>
									</div>
									<span>
										@if($relatedVideo['favorite'])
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
										@if($relatedVideo['following'])
											poster-menu__button--follow
										@endif
										@if(!is_null($user))
											poster-menu__button--authorized
										@else
											poster-menu__button--unauthorized
										@endif
									"
									type="button"
									data-name="follow"
									data-author-id="{{ $relatedVideo['user_id'] }}"
								>
									<div class="poster-menu__img">
										<svg width="20" height="20" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
											<path d="M2.562 10C1.93708 10.3461 1.41625 10.8533 1.05363 11.4688C0.691016 12.0843 0.499851 12.7856 0.5 13.5V15.5H15.5V13.5C15.5001 12.7856 15.309 12.0843 14.9464 11.4688C14.5838 10.8533 14.0629 10.3461 13.438 10" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
											<path d="M11.5 4C11.5 2.067 9.933 0.5 8 0.5C6.067 0.5 4.5 2.067 4.5 4V6C4.5 7.933 6.067 9.5 8 9.5C9.933 9.5 11.5 7.933 11.5 6V4Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
										</svg>
									</div>
									<span>
										@if($relatedVideo['following'])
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
										<img class="poster-menu__img-share" src="{{ staticAsset('/images/share-icon-white.svg') }}" alt="Share icon" loading="lazy">
										<img class="poster-menu__img-checkmark" src="{{ staticAsset('/images/checkmark-icon-green.svg') }}" alt="Checkmark icon" loading="lazy">
									</div>
									Share
									<div class="poster-menu__button-display"></div>
								</button>
							</li>
							<li>
								@if($user)
									<a class="poster-menu__button" href="/create-reel/video/{{$relatedVideo['slug']}}">
								@else
									<button class="poster-menu__button poster-menu__button--unauthorized" type="button">
								@endif
									<div class="poster-menu__img">
										<img src="{{ staticAsset('/images/reel-icon-white.svg') }}" alt="Reel icon" loading="lazy">
									</div>
									Create reel
								@if($user)
										<div class="poster-menu__button-display poster-menu__button-create"></div>
									</a>
								@else
										<div class="poster-menu__button-display"></div>
									</button>
								@endif
							</li>
						</ul>
						<a class="interactive-link--regular video-list-template__title" href="/video/{{$relatedVideo['slug']}}">{!!$relatedVideo['title']!!}</a>
						<button class="video-list-template__show-menu show-poster-menu" type="button">
							<img class="show-poster-menu-img" src="{{ staticAsset('/images/circles-icon.svg') }}" alt="Three circles icon" loading="lazy">
						</button>
					</div>
					<div class="video-list-template__info">
						<div class="video-list-template__description">
							<a class="interactive-link--regular video-list-template__author" href="/author/{{ $relatedVideo['user_slug'] }}">{!! $relatedVideo['user_name'] !!}</a>
							@if($relatedVideo['external_creator'])
								<img src="{{ staticAsset('/images/unverified.svg') }}" alt="Unverified icon" loading="lazy">
							@elseif($relatedVideo['creator'])
								<img src="{{ staticAsset('/images/verified.svg') }}" alt="Verified icon" loading="lazy">
							@endif
						</div>
						<div class="video-list-template__description">
							@if($relatedVideo['liked'])
								<img src="{{ staticAsset('/images/liked-icon.svg') }}" alt="Liked icon" loading="lazy">
							@else
								<img src="{{ staticAsset('/images/like-icon.svg') }}" alt="Like icon" loading="lazy">
							@endif
							<span>
								{{ $relatedVideo['likes_percent'] }}%
							</span>
						</div>
						<div class="video-list-template__description">
							<img src="{{ staticAsset('/images/eye.svg') }}" alt="Eye icon" loading="lazy">
							<span>
								{{$relatedVideo['views']}}
							</span>
						</div>
					</div>
				</div>
			@endforeach
		</aside>
	</main>
@endsection

@section('viewsScripts')
	<script type="text/javascript">
		let lastCommentsPage = {{$comments['last_page']}};
		let videoId = {{$videoData['id']}};
	</script>
@endsection
