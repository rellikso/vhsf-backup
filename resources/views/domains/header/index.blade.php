@php
    use App\Models\Categories;
    use App\Models\CategoryUser;
    use App\Models\Followers;
    use App\Models\Tags;
    use App\Models\TagUser;
    use App\Models\Videos;
    use App\Models\VideosFavorites;
    use App\Models\VideosLikes;
    use App\Models\User;
    use Illuminate\Support\Facades\Redis;
    use Illuminate\Support\Facades\Session;
    use TCG\Voyager\Models\Role;
    use App\Actions\Users\SetRoles;
    use App\Actions\Users\GetUserPreferences;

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

    $headerVideos = $headerVideoData = $headerPornstars = $headerPornstarsData = [];
    $orderBy = 'created_at';
    $url = parse_url(url()->current(), PHP_URL_PATH);
    $excludingURL = [];

    foreach ($excludedURLs as $excludedURL) {
        if ($url && preg_match('#' . $excludedURL . '#', $url))
            $excludingURL[] = 1;
    }

    if (empty($excludingURL)) {
        foreach (['newest', 'longest', 'random', 'popular', 'top-rated'] as $sortOrder)
            $url = $url ? str_replace($sortOrder, '<<<sortorder>>>', $url) : $url;

        if ($url && strpos($url, '<<<sortorder>>>') === false)
            $url = $url ? str_replace('/page', '/<<<sortorder>>>/page', $url) : $url;

        if ($url && strpos($url, '<<<sortorder>>>') === false)
            $url .= '/<<<sortorder>>>';
    } else {
        $url = '/<<<sortorder>>>';
    }

    SetRoles::SetRolesSessionRedis();

    $roles = Session::get('roles');

    if (!isset($preferences)) {
        $request = request();
        $preferences = GetUserPreferences::CategoriesTagsSetInRedis($user_id, $request);
    }

    if (!isset($videosMaxId)) {
        if ($videosMaxId = Redis::get('videosMaxId')) {
            Redis::expire('videosMaxId', setting('site.redis_cache_ttl'));
        } else {
            $videosMaxId = Videos::where('public', '=', 1)
                ->max('id');

            Redis::setex('videosMaxId', setting('site.redis_cache_ttl'), $videosMaxId);
        }
    }

    if ($videosMaxId > 6)
        $videosMaxId -= 6;

    if ($headerVideoIds = Redis::get('headerVideoIds')) {
        Redis::expire('headerVideoIds', setting('site.redis_cache_ttl'));
        $headerVideoIds = json_decode($headerVideoIds, true);
    } else {
        $headerVideosOffset = random_int(1, $videosMaxId);

        $headerVideos = Videos::where('hidden', '=', 0)
            ->where('approved', '=', 1);

        if (!request()->has('orderby')) {
            $headerVideos = $headerVideos
              ->where('videos.id', '>=', $headerVideosOffset);
        } else {
            $orderBy = request()->orderby;

            if ($orderBy == 'random') {
                $headerVideos = $headerVideos
                    ->inRandomOrder();
            } elseif ($orderBy == 'likes_percent') {
                $headerVideos = $headerVideos
                    ->orderBy($orderBy, 'DESC');
            } else {
                $headerVideos = $headerVideos
                    ->orderBy('videos.' . $orderBy, 'DESC');
            }
        }

        if (!empty ($preferences['categories'])) {
            $headerVideos = $headerVideos
                ->leftJoin('category_videos', 'category_videos.video_id', '=', 'videos.id')
                ->orderByRaw('FIELD(`category_id`, ' . implode(', ', $preferences['categories']) . ') DESC');
        }

        if (!empty ($preferences['tags'])) {
            $headerVideos = $headerVideos
                ->leftJoin('tag_videos', 'tag_videos.video_id', '=', 'videos.id')
                ->orderByRaw('FIELD(`tag_id`, ' . implode(', ', $preferences['tags']) . ') DESC');
        }

        if (!empty ($preferences['categories']) || !empty ($preferences['tags'])) {
            $headerVideos = $headerVideos
                ->distinct();
        }

        $headerVideos = $headerVideos
            ->limit(setting('site.videos_in_header'));

        $headerVideoIds = $headerVideos
            ->pluck('videos.id')
            ->toArray();

        Redis::setex('headerVideoIds', setting('site.redis_cache_ttl'), json_encode($headerVideoIds));
    }

    if ($headerVideoData = Redis::get('headerVideoData')) {
        Redis::expire('headerVideoData', setting('site.redis_cache_ttl'));
        $headerVideoData = json_decode($headerVideoData, true);
    } else {
        $headerVideoData = new Videos();

        if (!empty($headerVideoIds)) {
            $headerVideoData = $headerVideoData
                ->whereIn('videos.id', $headerVideoIds)
                ->orderByRaw('FIELD(`videos`.`id`, ' . implode(', ', $headerVideoIds) . ') ASC')
                ->get(['videos.id', 'title', 'slug', 'views', 'filter_duration', 'duration', 'playlist', 'preview', 'user_id', 'likes_percent'])
                ->toArray();
       } else {
            $headerVideoData = $headerVideoIds;
       }

        $headerTablesVideoIds = $headerTablesUserIds = $headerUserDataRelated = $headerLikesDataRelated = $headerLikesTwoDataRelated = $headerFavoritesDataRelated = $headerFavoritesTwoDataRelated = $headerFollowersDataRelated = $headerFollowersTwoDataRelated = [];

        foreach ($headerVideoData as $headerDatum) {
            $headerTablesVideoIds[] = $headerDatum['id'];

            if ($headerDatum['user_id'])
                $headerTablesUserIds[] = $headerDatum['user_id'];
        }

        $headerTablesVideoIds = array_unique($headerTablesVideoIds);
        $headerTablesUserIds = array_unique($headerTablesUserIds);

        $headerUserData = User::whereIn('users.id', $headerTablesUserIds)
            ->get(['users.id as user_id', 'role_id', 'users.name as user_name', 'slug as user_slug', DB::raw('0 as `creator`'), DB::raw('0 as `external_creator`')])
            ->toArray();

        foreach ($headerUserData as $headerUserDatum) {
            foreach ($roles as $name => $role_id) {
                if ($role_id === $headerUserDatum['role_id'])
                    $headerUserDatum[$name] = 1;
            }

            $key = $headerUserDatum['user_id'];
            unset($headerUserDatum['user_id'], $headerUserDatum['role_id']);
            $headerUserDataRelated[$key] = $headerUserDatum;
        }

        $headersLikesData = VideosLikes::whereIn('video_id', $headerTablesVideoIds)
            ->groupBy('video_id')
            ->get(['video_id', DB::raw('count(distinct `videos_likes`.`user_id`) as `likes`')])
            ->toArray();

        foreach ($headersLikesData as $headerLikesDatum) {
            $key = $headerLikesDatum['video_id'];
            unset($headerLikesDatum['video_id']);
            $headerLikesDataRelated[$key] = $headerLikesDatum;
        }

        if ($user_id) {
            $headersLikesTwoData = VideosLikes::whereIn('video_id', $headerTablesVideoIds)
                ->where('user_id', '=', (int)$user_id)
                ->groupBy('video_id')
                ->get(['video_id', DB::raw('count(distinct `video_id`) as `liked`')])
                ->toArray();
    
            foreach ($headersLikesTwoData as $headerLikesDatum) {
                $key = $headerLikesDatum['video_id'];
                unset($headerLikesDatum['video_id']);
                $headerLikesTwoDataRelated[$key] = $headerLikesDatum;
            }
        }

        $headersFavoritesData = VideosFavorites::whereIn('video_id', $headerTablesVideoIds)
            ->groupBy('video_id')
            ->get(['video_id', DB::raw('count(distinct `user_id`) as `favorites`')])
            ->toArray();

        foreach ($headersFavoritesData as $headerFavoritesDatum) {
            $key = $headerFavoritesDatum['video_id'];
            unset($headerFavoritesDatum['video_id']);
            $headerFavoritesDataRelated[$key] = $headerFavoritesDatum;
        }

        if ($user_id) {
            $headersFavoritesTwoData = VideosFavorites::whereIn('video_id', $headerTablesVideoIds)
                ->where('user_id', '=', (int)$user_id)
                ->groupBy('video_id')
                ->get(['video_id', DB::raw('count(distinct `video_id`) as `favorite`')])
                ->toArray();
    
            foreach ($headersFavoritesTwoData as $headerFavoritesDatum) {
                $key = $headerFavoritesDatum['video_id'];
                unset($headerFavoritesDatum['video_id']);
                $headerFavoritesTwoDataRelated[$key] = $headerFavoritesDatum;
            }
        }

        $headersFollowersData = Followers::whereIn('user_id', $headerTablesUserIds)
            ->groupBy('user_id')
            ->get(['user_id', DB::raw('count(distinct `follower_id`) as `followers`')])
            ->toArray();

        foreach ($headersFollowersData as $headerFollowersDatum) {
            $key = $headerFollowersDatum['user_id'];
            unset($headerFollowersDatum['user_id']);
            $headerFollowersDataRelated[$key] = $headerFollowersDatum;
        }

        if ($user_id) {
            $headersFollowersTwoData = Followers::whereIn('user_id', $headerTablesUserIds)
                ->where('follower_id', '=', (int)$user_id)
                ->groupBy('user_id')
                ->get(['user_id', DB::raw('count(distinct `follower_id`) as `following`')])
                ->toArray();
    
            foreach ($headersFollowersTwoData as $headerFollowersDatum) {
                $key = $headerFollowersDatum['user_id'];
                unset($headerFollowersDatum['user_id']);
                $headerFollowersTwoDataRelated[$key] = $headerFollowersDatum;
            }
        }

        foreach ($headerVideoData as $key => $value) {
            if (Storage::disk('public')->exists($headerVideoData[$key]['playlist']) && Storage::disk('public')->exists($headerVideoData[$key]['preview'])) {
                preg_match_all('/^\d.+\./imu', Storage::disk('public')->get($headerVideoData[$key]['playlist']), $mp4base, PREG_PATTERN_ORDER);
                $mp4base = $mp4base[0];
                $allMp4sExist = true;
                $headerVideosPath = pathinfo($headerVideoData[$key]['playlist'], PATHINFO_DIRNAME);

                foreach ($mp4base as $mp4) {
                    if (!Storage::disk('public')->exists($headerVideosPath . DIRECTORY_SEPARATOR . $mp4 . 'mp4')) {
                        $allMp4sExist = false;
                    }
                }

                if ($allMp4sExist === true) {
                    if (array_key_exists($headerVideoData[$key]['user_id'], $headerUserDataRelated)) {
                        $headerVideoData[$key] = array_merge($headerVideoData[$key], $headerUserDataRelated[$headerVideoData[$key]['user_id']]);
                    } else {
                        $headerVideoData[$key]['user_name'] = $headerVideoData[$key]['user_slug'] = null;
                        $headerVideoData[$key]['creator'] = $headerVideoData[$key]['external_creator'] = 0;
                    }

                    if (array_key_exists($headerVideoData[$key]['id'], $headerLikesDataRelated)) {
                        $headerVideoData[$key] = array_merge($headerVideoData[$key], $headerLikesDataRelated[$headerVideoData[$key]['id']]);
                    } else {
                        $headerVideoData[$key]['likes'] = $headerVideoData[$key]['likes_percent'] = 0;
                    }

                    if (array_key_exists($headerVideoData[$key]['id'], $headerLikesTwoDataRelated)) {
                        $headerVideoData[$key] = array_merge($headerVideoData[$key], $headerLikesTwoDataRelated[$headerVideoData[$key]['id']]);
                    } else {
                        $headerVideoData[$key]['liked'] = 0;
                    }

                    if (array_key_exists($headerVideoData[$key]['id'], $headerFavoritesDataRelated)) {
                        $headerVideoData[$key] = array_merge($headerVideoData[$key], $headerFavoritesDataRelated[$headerVideoData[$key]['id']]);
                    } else {
                        $headerVideoData[$key]['favorites'] = 0;
                    }

                    if (array_key_exists($headerVideoData[$key]['id'], $headerFavoritesTwoDataRelated)) {
                        $headerVideoData[$key] = array_merge($headerVideoData[$key], $headerFavoritesTwoDataRelated[$headerVideoData[$key]['id']]);
                    } else {
                        $headerVideoData[$key]['favorite'] = 0;
                    }

                    if (array_key_exists($headerVideoData[$key]['user_id'], $headerFollowersDataRelated)) {
                        $headerVideoData[$key] = array_merge($headerVideoData[$key], $headerFollowersDataRelated[$headerVideoData[$key]['user_id']]);
                    } else {
                        $headerVideoData[$key]['followers'] = 0;
                    }

                    if (array_key_exists($headerVideoData[$key]['user_id'], $headerFollowersTwoDataRelated)) {
                        $headerVideoData[$key] = array_merge($headerVideoData[$key], $headerFollowersTwoDataRelated[$headerVideoData[$key]['user_id']]);
                    } else {
                        $headerVideoData[$key]['following'] = 0;
                    }

                    preg_match_all('/(?<=x)\d+/siu', Storage::disk('public')->get($headerVideoData[$key]['playlist']), $mp4baseKeys, PREG_PATTERN_ORDER);
                    $mp4baseKeys = $mp4baseKeys[0];

                    foreach ($mp4baseKeys as $baseKey => $mp4baseKey) {
                        if ((int)$mp4baseKey <= 200)
                            unset($mp4baseKeys[$baseKey]);
                    }

                    foreach ($mp4baseKeys as $baseKey => $mp4baseKey) {
                        if (!array_key_exists($baseKey, $mp4base))
                            unset($mp4baseKeys[$baseKey]);
                    }

                    $minResolution = min($mp4baseKeys);
                    $resolutionKey = array_search($minResolution, $mp4baseKeys);

                    if (Storage::disk('public')->exists($headerVideosPath . DIRECTORY_SEPARATOR . 'live_preview.mp4') && (($headerVideoData[$key]['filter_duration'] == 1 && $headerVideoData[$key]['duration'] > '0:20') || $headerVideoData[$key]['filter_duration'] > 1)) {
                        $content = Storage::disk('public')->get($headerVideosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'm3u8');

                        preg_match_all('/(?<=#EXTINF:)\d+(\.\d+)?/i', $content, $times, PREG_PATTERN_ORDER);
                        $times = $times[0];

                        if (count($times) >= 11) {
                            $headerVideoData[$key]['live_preview'] = $headerVideosPath . DIRECTORY_SEPARATOR . 'live_preview.mp4';
                        } else {
                            $headerVideoData[$key]['live_preview'] = $headerVideosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                        }
                    } else {
                        $headerVideoData[$key]['live_preview'] = $headerVideosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                    }

                    $headerVideoData[$key]['thumbnails'] = [];

                    if (Storage::disk('public')->exists($headerVideosPath . DIRECTORY_SEPARATOR . 'thumbs')) {
                        $headerVideoData[$key]['thumbnails'] = Storage::disk('public')->files($headerVideosPath . DIRECTORY_SEPARATOR . 'thumbs');

                        if (!empty($headerVideoData[$key]['thumbnails'])) {
                            sort($headerVideoData[$key]['thumbnails'], SORT_NATURAL);
                            $headerVideoData[$key]['preview'] = $headerVideoData[$key]['thumbnails'][array_rand($headerVideoData[$key]['thumbnails'])];
                        }
                    }

                    $headerVideoData[$key]['likes'] = viewsFormat((int)$headerVideoData[$key]['likes']);
                    $headerVideoData[$key]['views'] = viewsFormat((int)$headerVideoData[$key]['views']);
                } else {
                    unset($headerVideoData[$key]);
                }
            } else {
                unset($headerVideoData[$key]);
            }
        }

        Redis::setex('headerVideoData', setting('site.redis_cache_ttl'), json_encode($headerVideoData));
    }

    if ($headerPornstarData = Redis::get('headerPornstarData')) {
        Redis::expire('headerPornstarData', setting('site.redis_cache_ttl'));
        $headerPornstarData = json_decode($headerPornstarData, true);
    } else {
        $pOrderBy = request()->has('porderby') ? request()->porderby : 'name';
        $pSortOrder = request()->has('psortorder') ? request()->psortorder : 'asc';

        $headerPornstars = User::whereIn('role_id', $roles)
            ->where('videos_number', '>', 0);

        if (!isset($maxVideos)) {
            $maxVideos = User::whereIn('role_id', $roles)
                ->max('users.views');
        }

        $maxThousands = floor($maxVideos / 1000);

        $headerPornstars = $headerPornstars
            ->groupBy('users.id')
            ->limit(setting('site.pornstars_in_header'))
            ->orderBy('users.' . $pOrderBy, $pSortOrder)
            ->get(['id', 'role_id', 'users.name', 'slug as user_slug', 'avatar', 'views', DB::raw('0 as `creator`'), DB::raw('0 as `external_creator`')]);

        $headerPornstarData = $headerPornstars
            ->toArray();

        foreach ($headerPornstarData as $key => $value) {
              foreach ($roles as $name => $role_id) {
                  if ($role_id === $value['role_id'])
                      $headerPornstarData[$key][$name] = 1;
              }

              unset($headerPornstarData[$key]['role_id']);

            $headerPornstarData[$key]['rank'] = $maxThousands - floor($headerPornstarData[$key]['views'] / 1000) + 1;
        }

        Redis::setex('headerPornstarData', setting('site.redis_cache_ttl'), json_encode($headerPornstarData));
    }
@endphp

<header class="header">
	<nav>
		<div class="header__container">
			<a class="header__logo" href="/">
				<img src="{{ staticAsset('/images/logo-main.svg') }}" alt="Midnight logo">
			</a>
			<ul class="header__sorts">
				<li>
					<p>
						<a class="interactive-link--regular" href="/videos">Videos</a>
						<img src="{{ staticAsset('/images/arrow-down-small.svg') }}" alt="Arrow icon">
					</p>
					<div class="header__sorts-container header__sorts-container--videos">
						<div class="header__sorts-wrapper">
							<div>
								<span class="header__sorts-separator"></span>
								<div class="header__sorts-dropdown">
									<div class="header__sorts-menu">
										<h2>Discover videos</h2>
										<ul>
											<li>
												<a class="interactive-link--regular header__sorts-item" href="/videos/popular">
													<div>
														<img src="{{ staticAsset('/images/eye-icon-white.svg') }}" alt="Eye icon" loading="lazy">
													</div>
													<span>Most viewed</span>
												</a>
											</li>
											<li>
												<a class="interactive-link--regular header__sorts-item" href="/videos/top-rated">
													<div>
														<img src="{{ staticAsset('/images/like-icon-white.svg') }}" alt="Like icon" loading="lazy">
													</div>
													<span>Top rated</span>
												</a>
											</li>
											<li>
												<a class="interactive-link--regular header__sorts-item" href="/videos/newest">
													<div>
														<img src="{{ staticAsset('/images/clock-icon-white.svg') }}" alt="Clock icon" loading="lazy">
													</div>
													<span>Most recent</span>
												</a>
											</li>
											<li>
												<a class="interactive-link--regular header__sorts-item" href="/videos/random">
													<div>
														<img src="{{ staticAsset('/images/random-icon-white.svg') }}" alt="Random icon" loading="lazy">
													</div>
													<span>Random</span>
												</a>
											</li>
										</ul>
									</div>
									<div class="header__sorts-content">
										<div class="video-list-template video-list-template--header">
											@foreach ($headerVideoData as $headerVideo)
												<div class="video-list-template__item">
													<a class="video-list-template__video-container" href="/video/{{$headerVideo['slug']}}">
														<div class="video-list-template__image-wrapper video-list-template__image-wrapper--header" data-video="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($headerVideo['live_preview']) }}">
															<img class="video-list-template__image" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($headerVideo['preview']) }}" alt="{!!$headerVideo['title']!!}" loading="lazy">
															<span class="video-list-template__duration">{{$headerVideo['duration']}}</span>
															<div class="regular-over-display video-list-template__display"></div>
														</div>
													</a>
													<div class="video-list-template__title-container">
														<a class="interactive-link--regular video-list-template__title video-list-template__title--header" href="/video/{{$headerVideo['id']}}/{{$headerVideo['slug']}}">
															{!!$headerVideo['title']!!}
														</a>
													</div>
													<div class="video-list-template__info">
														<div class="video-list-template__description">
															<img src="{{ staticAsset('/images/like-icon.svg') }}" alt="Like icon" loading="lazy">
															<span>
																{{ $headerVideo['likes_percent'] }}%
															</span>
														</div>
														<div class="video-list-template__description">
															<img src="{{ staticAsset('/images/eye.svg') }}" alt="Eye icon" loading="lazy">
															<span>
																{{$headerVideo['views']}}
															</span>
														</div>
													</div>
												</div>
											@endforeach
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</li>
				<li>
					<a class="interactive-link--regular" href="/reels">Reels</a>
				</li>
				<li>
					<p>
						<a class="interactive-link--regular" href="/categories/show">Categories</a>
						<img src="{{ staticAsset('/images/arrow-down-small.svg') }}" alt="Arrow icon">
					</p>
					@include('header/components/catlist_front')
				</li>
				<li>
					<p>
						<a class="interactive-link--regular" href="/pornstars">Pornstars</a>
						<img src="{{ staticAsset('/images/arrow-down-small.svg') }}" alt="Arrow icon">
					</p>
					<div class="header__sorts-container header__sorts-container--pornstars">
						<div class="header__sorts-wrapper">
							<div>
								<span class="header__sorts-separator"></span>
								<div class="header__sorts-dropdown">
									<div class="header__sorts-menu">
										<h2>Discover pornstars</h2>
										<ul>
											<li>
												<a class="interactive-link--regular header__sorts-item" href="/pornstars/popular">
													<div>
														<img src="{{ staticAsset('/images/eye-icon-white.svg') }}" alt="Eye icon" loading="lazy">
													</div>
													<span>Most viewed</span>
												</a>
											</li>
											<li>
												<a class="interactive-link--regular header__sorts-item" href="/pornstars/top-trending">
													<div>
														<img src="{{ staticAsset('/images/white-star.svg') }}" alt="Star icon" loading="lazy">
													</div>
													<span>Top trending</span>
												</a>
											</li>
											<li>
												<a class="interactive-link--regular header__sorts-item" href="/pornstars/videos-number">
													<div>
														<img src="{{ staticAsset('/images/camera-icon.svg') }}" alt="Camera icon" loading="lazy">
													</div>
													<span>No. of videos</span>
												</a>
											</li>
											<li>
												<a class="interactive-link--regular header__sorts-item" href="/pornstars/alphabetical">
													<div>
														<img src="{{ staticAsset('/images/rating.svg') }}" alt="Rating icon" loading="lazy">
													</div>
													<span>Alphabetical</span>
												</a>
											</li>
										</ul>
									</div>
									<div class="header__sorts-content header__sorts-content--pornstars">
										<div class="header__sorts-pornstars">
											@foreach($headerPornstarData as $pornstar)
												<div class="pornstar-layout pornstar-layout--page">
													<a class="pornstar-layout__img" href="/author/{{ $pornstar['user_slug'] }}">
														<img src="{{ Storage::disk('public')->url($pornstar['avatar']) ?? staticAsset('/images/horizontaldummy_255x145.jpg') }}" alt="{!! $pornstar['name'] !!}" loading="lazy">
														<span class="pornstar-layout__rank">{{ $pornstar['rank'] }}</span>
													</a>
													<div class="pornstar-layout__description">
														<div class="pornstar-layout__title">
															<a class="interactive-link--regular pornstar-layout__name" href="/author/{{ $pornstar['user_slug'] }}">{!! $pornstar['name'] !!}</a>
															@if($pornstar['external_creator'])
																<img src="{{ staticAsset('/images/unverified.svg') }}" alt="Unverified icon" loading="lazy">
															@elseif($pornstar['creator'])
																<img src="{{ staticAsset('/images/verified.svg') }}" alt="Verified icon" loading="lazy">
															@endif
														</div>
													</div>
												</div>
											@endforeach
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</li>
			</ul>
			<div class="header__search-container">
				<div class="header__search-wrapper">
					<input
						class="header__search-input"
						autocomplete="off"
						type="text"
						maxlength="120"
						placeholder="Search"
						name="q"
						value="{{$vsValue ?? ''}}"
					/>
					<button class="header__search-remove" type="button">
						<img src="{{ staticAsset('/images/cross-mini.svg') }}" alt="Cross button icon">
					</button>
					<button class="header__search-submit" type="button">
						<img src="{{ staticAsset('/images/loupe-small.svg') }}" alt="Loupe button icon">
					</button>
				</div>
				<div class="header__results">
					<span></span>
					<div class="header__results-container" id="searchResultSuggestions"></div>
				</div>
			</div>
			<div class="header__buttons">
				@if(!is_null($user_id))
					<div class="regular-button regular-button--dark header__button header__button--upload header__upload">
						<img src="{{ staticAsset('/images/plus.svg') }}" alt="Plus icon">
						Upload
						<div class="header__upload-dropdown header__dropdown">
							<div>
								<div>
									<span></span>
									<ul>
										{{--
										<li>
											<button class="header__upload-button">Upload and create reel</button>
										</li>
										--}}
										@if($user->hasRole(['creator', 'admin', 'superadmin']))
											<li>
												<button class="header__upload-button" id="selectionVideoButton">Create reel from video</button>
											</li>
											<li>
												<button class="header__upload-button" id="uploadButton">Upload new video</button>
											</li>
										@else
											<li>
												<button class="header__upload-button" id="headerSelectionBecomeCreator">Create reel from video</button>
											</li>
											<li>
												<button class="header__upload-button" id="headerUploadBecomeCreator">Upload new video</button>
											</li>
										@endif
									</ul>
								</div>
							</div>
						</div>
					</div>
				@else
					<button class="regular-button regular-button--dark header__button header__button--upload" id="uploadButtonWithoutLogin" type="button">
						<img src="{{ staticAsset('/images/plus.svg') }}" alt="Plus icon">
						Upload
					</button>
				@endif
				@if(!is_null($user_id))
					<div class="header__user">
						<div class="header__user-avatar">
							<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($user->avatar) }}" alt="User avatar">
						</div>
						<img class="header__user-arrow" src="{{ staticAsset('/images/arrow-down-small.svg') }}" alt="Arrow icon">
						<div class="header__user-dropdown header__dropdown">
							<div>
								<div>
									<span></span>
									<ul>
										<li>
											<a class="header__user-link" href="{{route("dashboard")}}">
												<div>
													<img src="{{ staticAsset('/images/user-icon-white.svg') }}" alt="Profile icon" loading="lazy">
												</div>
												Profile
											</a>
										</li>
										<li>
											<a class="header__user-link" href="{{route("subscriptions")}}">
												<div>
													<img src="{{ staticAsset('/images/subscriptions-icon.svg') }}" alt="Subscription icon" loading="lazy">
												</div>
												Subscriptions
											</a>
										</li>
										<li>
											<a class="header__user-link" href="{{route("get-verified")}}">
												<div>
													<img src="{{ staticAsset('/images/get-verified.svg') }}" alt="Unverified icon" loading="lazy">
												</div>
												Get Verified
											</a>
										</li>
										<li>
											<a class="header__user-link" href="{{route("videos")}}">
												<div>
													<img src="{{ staticAsset('/images/camera.svg') }}" alt="Camera icon" loading="lazy">
												</div>
												Videos
											</a>
										</li>
										<li>
											<a class="header__user-link" href="{{route("settings")}}">
												<div>
													<img src="{{ staticAsset('/images/settings.svg') }}" alt="Settings icon" loading="lazy">
												</div>
												Settings
											</a>
										</li>
										<li>
											<form method="post" action="{{route("logout")}}">
												{{ csrf_field() }}
												<button class="header__user-link" type="submit">
													<div>
														<img src="{{ staticAsset('/images/logout.svg') }}" alt="Logout icon" loading="lazy">
													</div>
													Logout
												</button>
											</form>
										</li>
									</ul>
								</div>
							</div>
						</div>
					</div>
				@else
					<button class="regular-button regular-button--light header__button" id="mainLoginButton">Log in</button>
				@endif
			</div>
		</div>
	</nav>
	<div class="top-mobile-menu">
		<button class="top-mobile-menu__burger">
			<img src="{{ staticAsset('/images/mobile-header-burger-icon.svg') }}" alt="Burger button icon">
		</button>
		<a class="top-mobile-menu__logo" href="/">
			<img src="{{ staticAsset('/images/logo-new.svg') }}" alt="Midnight logo">
		</a>
		<div class="top-mobile-menu__aside-buttons">
			<button class="top-mobile-menu__search">
				<img src="{{ staticAsset('/images/mobile-header-loupe-icon.svg') }}" alt="Loupe button icon">
			</button>
			@if(!is_null($user_id))
				<button class="top-mobile-menu__user top-mobile-menu__avatar" id="mobileAuthorized">
					<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($user->avatar) }}" alt="{{ $user->name }}">
			@else
				<button class="top-mobile-menu__user" id="mobileUnauthorized">
					<img src="{{ staticAsset('/images/mobile-header-user-icon.svg') }}" alt="User icon">
			@endif
			</button>
		</div>
	</div>
</header>
<script>
	location.pathname.split('/')[1] === ("reel") && (document.querySelector("header").style.display = "none");
	location.pathname.includes("reset-password") && (document.querySelector("header").style.display = "none");
</script>