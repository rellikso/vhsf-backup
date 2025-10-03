@if(is_null($nodeType))
@extends('layouts.base')

@section('content')
  @endif
    <main class="home">
			<div class="home__container">
				<div class="home__top-categories">
					<button class="home__top-categories-button home__top-categories-button--prev">
						<img src="{{ staticAsset('/images/slide-arrow.svg') }}" alt="prev">
					</button>
					@include('home/components/catlist_front')
					<button class="home__top-categories-button home__top-categories-button--next">
						<img src="{{ staticAsset('/images/slide-arrow.svg') }}" alt="next">
					</button>
				</div>

				@if($showBlocks)
				<div class="home__content">
					<div class="home__content-heading">
						<h2 class="home__content-heading-title">Popular videos</h2>
						<a class="regular-button regular-button--dark home__content-heading-all" href="/videos/popular">View more</a>
					</div>
					<div class="home__videos">
						<div class="video-list-template video-list-template--full">
							@foreach ($popularData as $popular)
								<div class="video-list-template__item">
									<a class="video-list-template__video-container" href="/video/{{$popular['slug']}}">
										<div class="video-list-template__image-wrapper" data-video="{{$storageURLPath}}{{$popular['live_preview']}}">
											<img class="video-list-template__image" src="{{$storageURLPath}}{{$popular['preview']}}" loading="lazy" alt="{!!$popular['title']!!}">
											<span class="video-list-template__duration">{{$popular['duration']}}</span>
											<div class="regular-over-display video-list-template__display"></div>
										</div>
									</a>
									<div class="video-list-template__title-container">
										<ul class="poster-menu">
											<li>
												<button class="
														poster-menu__button
														@if($popular['favorite'])
															poster-menu__button--favorite
														@endif
														@if(!is_null($user_id))
															poster-menu__button--authorized
														@else
															poster-menu__button--unauthorized
														@endif
													"
													type="button"
													data-name="bookmark"
													data-video-id="{{ $popular['id'] }}"
													data-user-id="{{ $user_id ?? 0 }}"
												>
													<div class="poster-menu__img">
														<svg width="16" height="20" viewBox="0 0 12 16" fill="none" xmlns="http://www.w3.org/2000/svg">
															<path d="M0.5 15.5L6 11.5L11.5 15.5V2C11.5 1.172 10.828 0.5 10 0.5H2C1.172 0.5 0.5 1.172 0.5 2V15.5Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
															<path d="M6 4.5V8.5" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
															<path d="M4 6.5H8" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
														</svg>
													</div>
													<span>
														@if($popular['favorite'])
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
														@if($popular['following'])
															poster-menu__button--follow
														@endif
														@if(!is_null($user_id))
															poster-menu__button--authorized
														@else
															poster-menu__button--unauthorized
														@endif
													"
													type="button"
													data-name="follow"
													data-author-id="{{ $popular['user_id'] }}"
												>
													<div class="poster-menu__img">
														<svg width="20" height="20" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
															<path d="M2.562 10C1.93708 10.3461 1.41625 10.8533 1.05363 11.4688C0.691016 12.0843 0.499851 12.7856 0.5 13.5V15.5H15.5V13.5C15.5001 12.7856 15.309 12.0843 14.9464 11.4688C14.5838 10.8533 14.0629 10.3461 13.438 10" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
															<path d="M11.5 4C11.5 2.067 9.933 0.5 8 0.5C6.067 0.5 4.5 2.067 4.5 4V6C4.5 7.933 6.067 9.5 8 9.5C9.933 9.5 11.5 7.933 11.5 6V4Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
														</svg>
													</div>
													<span>
														@if($popular['following'])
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
														<img class="poster-menu__img-share" src="{{ staticAsset('/images/share-icon-white.svg') }}" alt="share">
														<img class="poster-menu__img-checkmark" src="{{ staticAsset('/images/checkmark-icon-green.svg') }}" alt="checkmark">
													</div>
													Share
													<div class="poster-menu__button-display"></div>
												</button>
											</li>
											<li>
												@if(!is_null($user_id))
													<a class="poster-menu__button" href="/create-reel/video/{{$popular['slug']}}">
												@else
													<button class="poster-menu__button poster-menu__button--unauthorized" type="button">
												@endif
													<div class="poster-menu__img">
														<img src="{{ staticAsset('/images/reel-icon-white.svg') }}" alt="reel">
													</div>
													Create reel
												@if(!is_null($user_id))
														<div class="poster-menu__button-display poster-menu__button-create"></div>
													</a>
												@else
														<div class="poster-menu__button-display"></div>
													</button>
												@endif
											</li>
										</ul>
										<a class="interactive-link--regular video-list-template__title" href="/video/{{$popular['slug']}}">{!!$popular['title']!!}</a>
										<button class="video-list-template__show-menu show-poster-menu" type="button">
											<img class="show-poster-menu-img" src="{{ staticAsset('/images/circles-icon.svg') }}" alt="three circles">
										</button>
									</div>
									<div class="video-list-template__info">
										<div class="video-list-template__description">
											<a class="interactive-link--regular video-list-template__author" href="/author/{{ $popular['user_slug'] }}">{{ $popular['user_name'] }}</a>
											@if($popular['external_creator'])
												<img src="{{ staticAsset('/images/unverified.svg') }}" alt="unverified">
											@elseif($popular['creator'])
												<img src="{{ staticAsset('/images/verified.svg') }}" alt="verified">
											@endif
										</div>
										<div class="video-list-template__description">
											@if($popular['liked'])
												<img src="{{ staticAsset('/images/liked-icon.svg') }}" alt="liked">
											@else
												<img src="{{ staticAsset('/images/like-icon.svg') }}" alt="like">
											@endif
											<span>
												{{ $popular['likes_percent'] }}%
											</span>
										</div>
										<div class="video-list-template__description">
											<img src="{{ staticAsset('/images/eye.svg') }}" alt="eye">
											<span>
												{{$popular['views']}}
											</span>
										</div>
									</div>
								</div>
								<x-video-object
										title="{!! $popular['title'] !!}"
										url="/video/{{ $popular['slug'] }}"
										{{--description="{{  }}"--}}
										thumbnailUrl="{{ $storageURLPath }}{{ $popular['preview'] }}"
										duration="{{ $popular['duration'] }}"
										{{--uploadDate="{{  }}" --}}
										contentUrl="{{ $popular['playlist'] }}"
										watchAction="{{ $popular['view_accurately'] }}"
										likeAction="{{ $popular['likes_accurately'] }}"
										authorName="{{ $popular['user_name'] }}"
										authorUrl="/author/{{ $popular['user_slug'] }}"
								/>
							@endforeach
						</div>
					</div>
				</div>
				<div class="home__line"></div>
				
				@if(!empty($reelData['data']))
				<div class="home__content">
					<div class="home__content-heading">
						<h2 class="home__content-heading-title">Popular reels</h2>
						<a class="regular-button regular-button--dark home__content-heading-all home__content-heading-all--reels" href="/reels/popular">View more</a>
					</div>
					<div class="home__videos">
						<div class="reel-container-template">
							<div class="swiper-reels-template swiper-reels-template--big">
								<div class="swiper-wrapper">
									@foreach($reelData['data'] as $reel)
									<div class="swiper-slide">
										<div class="reel-template">
											<a class="reel-template__top-container" href="/reel/{{$reel['slug']}}">
												<div class="reel-template__preview" data-video="{{$storageURLPath}}{{ $reel['reel_path'] }}">
													<img class="reel-template__preview-img" src="{{$storageURLPath}}{{ $reel['preview'] }}" loading="lazy" alt="{{ $reel['title'] }}">
													<div class="regular-over-display"></div>
												</div>
											</a>
											<div class="reel-template__middle-container">
												<ul class="poster-menu poster-menu--reel">
													<li>
														<button class="
																poster-menu__button
																@if($reel['favorite'])
																	poster-menu__button--favorite
																@endif
																@if(!is_null($user_id))
																	poster-menu__button--authorized
																@else
																	poster-menu__button--unauthorized
																@endif
															"
															type="button"
															data-name="bookmark"
															data-video-id="{{ $reel['id'] }}"
															data-user-id="{{ $user_id ?? 0 }}"
														>
															<div class="poster-menu__img">
																<svg width="16" height="20" viewBox="0 0 12 16" fill="none" xmlns="http://www.w3.org/2000/svg">
																	<path d="M0.5 15.5L6 11.5L11.5 15.5V2C11.5 1.172 10.828 0.5 10 0.5H2C1.172 0.5 0.5 1.172 0.5 2V15.5Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
																	<path d="M6 4.5V8.5" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
																	<path d="M4 6.5H8" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
																</svg>
															</div>
															<span>
																@if($reel['favorite'])
																	Unfavorite reel
																@else
																	Favorite reel
																@endif
															</span>
															<div class="poster-menu__button-display poster-menu__button-display--reel"></div>
														</button>
													</li>
													@if($reel['user_id'])
														<li>
															<button class="
																	poster-menu__button
																	@if($reel['following'])
																		poster-menu__button--follow
																	@endif
																	@if(!is_null($user_id))
																		poster-menu__button--authorized
																	@else
																		poster-menu__button--unauthorized
																	@endif
																"
																type="button"
																data-name="follow"
																data-author-id="{{ $reel['user_id'] }}"
															>
																<div class="poster-menu__img">
																	<svg width="20" height="20" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
																		<path d="M2.562 10C1.93708 10.3461 1.41625 10.8533 1.05363 11.4688C0.691016 12.0843 0.499851 12.7856 0.5 13.5V15.5H15.5V13.5C15.5001 12.7856 15.309 12.0843 14.9464 11.4688C14.5838 10.8533 14.0629 10.3461 13.438 10" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
																		<path d="M11.5 4C11.5 2.067 9.933 0.5 8 0.5C6.067 0.5 4.5 2.067 4.5 4V6C4.5 7.933 6.067 9.5 8 9.5C9.933 9.5 11.5 7.933 11.5 6V4Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
																	</svg>
																</div>
																<span>
																	@if($reel['following'])
																		Unsubscribe to user
																	@else
																		Subscribe to user
																	@endif
																</span>
																<div class="poster-menu__button-display"></div>
															</button>
														</li>
													@endif
													<li>
														<button class="poster-menu__button poster-menu__button--authorized" type="button" data-name="share">
															<div class="poster-menu__img">
																<img class="poster-menu__img-share" src="{{ staticAsset('/images/share-icon-white.svg') }}" alt="share">
																<img class="poster-menu__img-checkmark" src="{{ staticAsset('/images/checkmark-icon-green.svg') }}" alt="checkmark">
															</div>
															Share
															<div class="poster-menu__button-display"></div>
														</button>
													</li>
													<li>
														@if(!is_null($user_id))
															<a class="poster-menu__button" href="/create-reel/reel/{{$reel['slug']}}">
														@else
															<button class="poster-menu__button poster-menu__button--unauthorized" type="button">
														@endif
															<div class="poster-menu__img">
																<img src="{{ staticAsset('/images/reel-icon-white.svg') }}" alt="reel">
															</div>
															Create reel
														@if(!is_null($user_id))
																<div class="poster-menu__button-display poster-menu__button-create"></div>
															</a>
														@else
																<div class="poster-menu__button-display"></div>
															</button>
														@endif
													</li>
												</ul>
												<a class="interactive-link--regular reel-template__title" href="/reel/{{$reel['slug']}}">{{ $reel['title'] }}</a>
												<button class="reel-template__show-menu show-poster-menu" type="button">
													<img class="show-poster-menu-img" src="{{ staticAsset('/images/circles-icon.svg') }}" alt="three circles">
												</button>
											</div>
											<div class="reel-template__bottom-container">
												@if($reel['user_id'])
													<div class="reel-template__description">
														<a class="interactive-link--regular reel-template__author" href="/author/{{ $reel['user_slug'] }}">{{ $reel['user_name'] }}</a>
														@if($reel['external_creator'])
															<img src="{{ staticAsset('/images/unverified.svg') }}" alt="unverified">
														@elseif($reel['creator'])
															<img src="{{ staticAsset('/images/verified.svg') }}" alt="verified">
														@endif
													</div>
												@endif
												<div class="reel-template__description">
													@if($reel['liked'])
														<img src="{{ staticAsset('/images/liked-icon.svg') }}" alt="liked">
													@else
														<img src="{{ staticAsset('/images/like-icon.svg') }}" alt="like">
													@endif
													<span>
														{{ $reel['likes_percent'] }}%
													</span>
												</div>
												<div class="reel-template__description reel-template__description--views">
													<img src="{{ staticAsset('/images/eye.svg') }}" alt="eye">
													<span>
														{{ $reel['views'] }}
													</span>
												</div>
											</div>
										</div>
									</div>
									<x-video-object
										title="{{ $reel['title'] }}"
										url="/video/{{ $reel['slug'] }}"
										{{--description="{{  }}"--}}
										thumbnailUrl="{{ $storageURLPath }}{{ $reel['preview'] }}"
										{{--duration="{{ $reel['duration'] }}"--}}
										{{--uploadDate="{{  }}" --}}
										contentUrl="{{ $storageURLPath }}{{ $reel['reel_path'] }}"
										watchAction="{{ $reel['views_accurately'] }}"
										likeAction="{{ $reel['likes_accurately'] }}"
										authorName="{{ $reel['user_name'] }}"
										authorUrl="/author/{{ $reel['user_slug'] }}"
									/>
									@endforeach
								</div>
							</div>
							<button class="reels-pagination-button reels-pagination-button--big-prev">
								<img src="{{ staticAsset('/images/slide-arrow.svg') }}" alt="prev">
							</button>
							<button class="reels-pagination-button reels-pagination-button--big-next">
								<img src="{{ staticAsset('/images/slide-arrow.svg') }}" alt="next">
							</button>
						</div>
					</div>
				</div>

				<div class="home__line"></div>
				@endif

				<div class="home__content">
					<div class="home__content-heading">
						<h2 class="home__content-heading-title">Being watched now</h2>
					</div>
					<div class="home__videos">
						<div class="video-list-template video-list-template--full">
							@foreach ($watchedData as $watched)
								<div class="video-list-template__item">
									<a class="video-list-template__video-container" href="/video/{{$watched['slug']}}">
										<div class="video-list-template__image-wrapper" data-video="{{$storageURLPath}}{{$watched['live_preview']}}">
											<img class="video-list-template__image" src="{{$storageURLPath}}{{$watched['preview']}}" loading="lazy" alt="{!!$watched['title']!!}">
											<span class="video-list-template__duration">{{$watched['duration']}}</span>
											<div class="regular-over-display video-list-template__display"></div>
										</div>
									</a>
									<div class="video-list-template__title-container">
										<ul class="poster-menu">
											<li>
												<button class="
														poster-menu__button
														@if($watched['favorite'])
															poster-menu__button--favorite
														@endif
														@if(!is_null($user_id))
															poster-menu__button--authorized
														@else
															poster-menu__button--unauthorized
														@endif
													"
													type="button"
													data-name="bookmark"
													data-video-id="{{ $watched['id'] }}"
													data-user-id="{{ $user_id ?? 0 }}"
												>
													<div class="poster-menu__img">
														<svg width="16" height="20" viewBox="0 0 12 16" fill="none" xmlns="http://www.w3.org/2000/svg">
															<path d="M0.5 15.5L6 11.5L11.5 15.5V2C11.5 1.172 10.828 0.5 10 0.5H2C1.172 0.5 0.5 1.172 0.5 2V15.5Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
															<path d="M6 4.5V8.5" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
															<path d="M4 6.5H8" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
														</svg>
													</div>
													<span>
														@if($watched['favorite'])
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
														@if($watched['following'])
															poster-menu__button--follow
														@endif
														@if(!is_null($user_id))
															poster-menu__button--authorized
														@else
															poster-menu__button--unauthorized
														@endif
													"
													type="button"
													data-name="follow"
													data-author-id="{{ $watched['user_id'] }}"
												>
													<div class="poster-menu__img">
														<svg width="20" height="20" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
															<path d="M2.562 10C1.93708 10.3461 1.41625 10.8533 1.05363 11.4688C0.691016 12.0843 0.499851 12.7856 0.5 13.5V15.5H15.5V13.5C15.5001 12.7856 15.309 12.0843 14.9464 11.4688C14.5838 10.8533 14.0629 10.3461 13.438 10" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
															<path d="M11.5 4C11.5 2.067 9.933 0.5 8 0.5C6.067 0.5 4.5 2.067 4.5 4V6C4.5 7.933 6.067 9.5 8 9.5C9.933 9.5 11.5 7.933 11.5 6V4Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
														</svg>
													</div>
													<span>
														@if($watched['following'])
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
														<img class="poster-menu__img-share" src="{{ staticAsset('/images/share-icon-white.svg') }}" alt="share">
														<img class="poster-menu__img-checkmark" src="{{ staticAsset('/images/checkmark-icon-green.svg') }}" alt="checkmark">
													</div>
													Share
													<div class="poster-menu__button-display"></div>
												</button>
											</li>
											<li>
												@if(!is_null($user_id))
													<a class="poster-menu__button" href="/create-reel/video/{{$watched['slug']}}">
												@else
													<button class="poster-menu__button poster-menu__button--unauthorized" type="button">
												@endif
													<div class="poster-menu__img">
														<img src="{{ staticAsset('/images/reel-icon-white.svg') }}" alt="reel">
													</div>
													Create reel
												@if(!is_null($user_id))
														<div class="poster-menu__button-display poster-menu__button-create"></div>
													</a>
												@else
														<div class="poster-menu__button-display"></div>
													</button>
												@endif
											</li>
										</ul>
										<a class="interactive-link--regular video-list-template__title" href="/video/{{$watched['slug']}}">{!!$watched['title']!!}</a>
										<button class="video-list-template__show-menu show-poster-menu" type="button">
											<img class="show-poster-menu-img" src="{{ staticAsset('/images/circles-icon.svg') }}" alt="three circles">
										</button>
									</div>
									<div class="video-list-template__info">
										<div class="video-list-template__description">
											<a class="interactive-link--regular video-list-template__author" href="/author/{{ $watched['user_slug'] }}">{{ $watched['user_name'] }}</a>
											@if($watched['external_creator'])
												<img src="{{ staticAsset('/images/unverified.svg') }}" alt="unverified">
											@elseif($watched['creator'])
												<img src="{{ staticAsset('/images/verified.svg') }}" alt="verified">
											@endif
										</div>
										<div class="video-list-template__description">
											@if($watched['liked'])
												<img src="{{ staticAsset('/images/liked-icon.svg') }}" alt="liked">
											@else
												<img src="{{ staticAsset('/images/like-icon.svg') }}" alt="like">
											@endif
											<span>
												{{ $watched['likes_percent'] }}%
											</span>
										</div>
										<div class="video-list-template__description">
											<img src="{{ staticAsset('/images/eye.svg') }}" alt="eye">
											<span>
												{{$watched['views']}}
											</span>
										</div>
									</div>
								</div>
								<x-video-object
									title="{{ $watched['title'] }}"
									url="/video/{{ $watched['slug'] }}"
									{{--description="{{  }}"--}}
									thumbnailUrl="{{ $storageURLPath }}{{ $watched['preview'] }}"
									duration="{{ $watched['duration'] }}"
									{{--uploadDate="{{  }}" --}}
									contentUrl="{{ $storageURLPath }}{{ $watched['playlist'] }}"
									watchAction="{{ $watched['views_accurately'] }}"
									likeAction="{{ $watched['likes_accurately'] }}"
									authorName="{{ $watched['user_name'] }}"
									authorUrl="/author/{{ $watched['user_slug'] }}"
								/>
							@endforeach
						</div>
						{{--
						<div class="home__video-banner">
							<div class="swiper">
								<div class="swiper-wrapper">
									<div class="swiper-slide">
										<a class="home__banner-wrapper" href="#" target="_blank">
											<img class="home__banner" src="{{ staticAsset('/images/ad-300x250.svg') }}" alt="Banner">
										</a>
									</div>
									<div class="swiper-slide">
										<a class="home__banner-wrapper" href="#" target="_blank">
											<img class="home__banner" src="{{ staticAsset('/images/ad-300x250.svg') }}" alt="Banner">
										</a>
									</div>
									<div class="swiper-slide">
										<a class="home__banner-wrapper" href="#" target="_blank">
											<img class="home__banner" src="{{ staticAsset('/images/ad-300x250.svg') }}" alt="Banner">
										</a>
									</div>
								</div>
							</div>
						</div>
						--}}
						<div class="home__line"></div>
						<div class="home__content-heading">
							<h2 class="home__content-heading-title">Popular categories</h2>
							<a class="regular-button regular-button--dark home__content-heading-all" href="/categories/show">View more</a>
						</div>
						@include('home/components/popular_categories_front')
					</div>
				</div>
				@endif
				<div class="home__line"></div>
				<div class="home__content home__content--last">
					<div class="home__content-heading">
						<h2 class="home__content-heading-title">Recent videos</h2>
					</div>
					<div class="home__videos">
						<div class="video-list-template video-list-template--full">
							@foreach ($videoData['data'] as $video)
								<div class="video-list-template__item">
									<a class="video-list-template__video-container" href="/video/{{$video['slug']}}">
										<div class="video-list-template__image-wrapper" data-video="{{$storageURLPath}}{{$video['live_preview']}}">
											<img class="video-list-template__image" src="{{$storageURLPath}}{{$video['preview']}}" loading="lazy" alt="{!!$video['title']!!}">
											<span class="video-list-template__duration">{{$video['duration']}}</span>
											<div class="regular-over-display video-list-template__display"></div>
										</div>
									</a>
									<div class="video-list-template__title-container">
										<ul class="poster-menu">
											<li>
												<button class="
														poster-menu__button
														@if($video['favorite'])
															poster-menu__button--favorite
														@endif
														@if(!is_null($user_id))
															poster-menu__button--authorized
														@else
															poster-menu__button--unauthorized
														@endif
													"
													type="button"
													data-name="bookmark"
													data-video-id="{{ $video['id'] }}"
													data-user-id="{{ $user_id ?? 0 }}"
												>
													<div class="poster-menu__img">
														<svg width="16" height="20" viewBox="0 0 12 16" fill="none" xmlns="http://www.w3.org/2000/svg">
															<path d="M0.5 15.5L6 11.5L11.5 15.5V2C11.5 1.172 10.828 0.5 10 0.5H2C1.172 0.5 0.5 1.172 0.5 2V15.5Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
															<path d="M6 4.5V8.5" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
															<path d="M4 6.5H8" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
														</svg>
													</div>
													<span>
														@if($video['favorite'])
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
														@if($video['following'])
															poster-menu__button--follow
														@endif
														@if(!is_null($user_id))
															poster-menu__button--authorized
														@else
															poster-menu__button--unauthorized
														@endif
													"
													type="button"
													data-name="follow"
													data-author-id="{{ $video['user_id'] }}"
												>
													<div class="poster-menu__img">
														<svg width="20" height="20" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
															<path d="M2.562 10C1.93708 10.3461 1.41625 10.8533 1.05363 11.4688C0.691016 12.0843 0.499851 12.7856 0.5 13.5V15.5H15.5V13.5C15.5001 12.7856 15.309 12.0843 14.9464 11.4688C14.5838 10.8533 14.0629 10.3461 13.438 10" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
															<path d="M11.5 4C11.5 2.067 9.933 0.5 8 0.5C6.067 0.5 4.5 2.067 4.5 4V6C4.5 7.933 6.067 9.5 8 9.5C9.933 9.5 11.5 7.933 11.5 6V4Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
														</svg>
													</div>
													<span>
														@if($video['following'])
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
														<img class="poster-menu__img-share" src="{{ staticAsset('/images/share-icon-white.svg') }}" alt="share">
														<img class="poster-menu__img-checkmark" src="{{ staticAsset('/images/checkmark-icon-green.svg') }}" alt="checkmark">
													</div>
													Share
													<div class="poster-menu__button-display"></div>
												</button>
											</li>
											<li>
												@if(!is_null($user_id))
													<a class="poster-menu__button" href="/create-reel/video/{{$video['slug']}}">
												@else
													<button class="poster-menu__button poster-menu__button--unauthorized" type="button">
												@endif
													<div class="poster-menu__img">
														<img src="{{ staticAsset('/images/reel-icon-white.svg') }}" alt="reel">
													</div>
													Create reel
												@if(!is_null($user_id))
														<div class="poster-menu__button-display poster-menu__button-create"></div>
													</a>
												@else
														<div class="poster-menu__button-display"></div>
													</button>
												@endif
											</li>
										</ul>
										<a class="interactive-link--regular video-list-template__title" href="/video/{{$video['slug']}}">{!!$video['title']!!}</a>
										<button class="video-list-template__show-menu show-poster-menu" type="button">
											<img class="show-poster-menu-img" src="{{ staticAsset('/images/circles-icon.svg') }}" alt="three circles">
										</button>
									</div>
									<div class="video-list-template__info">
										<div class="video-list-template__description">
											<a class="interactive-link--regular video-list-template__author" href="/author/{{ $video['user_slug'] }}">{{ $video['user_name'] }}</a>
											@if($video['external_creator'])
												<img src="{{ staticAsset('/images/unverified.svg') }}" alt="unverified">
											@elseif($video['creator'])
												<img src="{{ staticAsset('/images/verified.svg') }}" alt="verified">
											@endif
										</div>
										<div class="video-list-template__description">
											@if($video['liked'])
												<img src="{{ staticAsset('/images/liked-icon.svg') }}" alt="liked">
											@else
												<img src="{{ staticAsset('/images/like-icon.svg') }}" alt="like">
											@endif
											<span>
												{{ $video['likes_percent'] }}%
											</span>
										</div>
										<div class="video-list-template__description">
											<img src="{{ staticAsset('/images/eye.svg') }}" alt="eye">
											<span>
												{{$video['views']}}
											</span>
										</div>
									</div>
								</div>
								<x-video-object
										title="{{ $video['title'] }}"
										url="/video/{{ $video['slug'] }}"
										{{--description="{{  }}"--}}
										thumbnailUrl="{{ $storageURLPath }}{{ $video['preview'] }}"
										duration="{{ $video['duration'] }}"
										{{--uploadDate="{{  }}" --}}
										contentUrl="{{ $storageURLPath }}{{ $video['playlist'] }}"
										watchAction="{{ $video['views_accurately'] }}"
										likeAction="{{ $video['likes_accurately'] }}"
										authorName="{{ $video['user_name'] }}"
										authorUrl="/author/{{ $video['user_slug'] }}"
								/>
							@endforeach
						</div>
					</div>
				</div>
				<div class="home__navigation">
					<div class="main-navigation-container">
						@php
						$links = $videos->onEachSide(2)->links('vendor.pagination.tailwind');
						$patterns = '#\?page=#';

						$replacements = '/page/';
						$one = preg_replace($patterns, $replacements, $links);

						$pattern2 = '#page/([1-9]+[0-9]*)/page/([1-9]+[0-9]*)#';
						$replacements2 = 'page/$2';
						$paginate_links = preg_replace($pattern2, $replacements2, $one);
						@endphp
						{!! $paginate_links !!}
					</div>
				</div>
				{{--
				@include('bottom_banner/index')
				--}}
    	</div>
		</main>
  @if(is_null($nodeType))
@endsection

@section('viewsScripts')
  <script type="text/javascript">
    let withInputs = 0;
    let nodeId = {{ $id }};
    let nodeType = '{{ (string)$nodeType }}';
  </script>
@endsection
@endif
