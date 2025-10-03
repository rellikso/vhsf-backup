@extends('layouts/base')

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
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Redis;
    use Illuminate\Support\Facades\Session;
    use Illuminate\Support\Facades\Storage;
    use TCG\Voyager\Models\Role;
    use App\Actions\Users\SetRoles;
    use App\Actions\Users\GetUserPreferences;

    $pageTitle = 'Page not found - ' . setting('site.title');
    $pageDescription = setting('site.description');
    $pageKeywords = setting('site.keywords');

    $user = request()->user();
    $user_id = $user ? $user->id : null;

    SetRoles::SetRolesSessionRedis();

    $roles = Session::get('roles');

    if (!isset($preferences)) {
        $request = request();
        $preferences = GetUserPreferences::CategoriesTagsSetInRedis($user_id, $request);
    }

    $cachedVarNameParts = 'videoData';

    $videos = Videos::where('hidden', '=', 0)
        ->where('approved', '=', 1);

    if (!empty ($preferences['categories'])) {
        $videos = $videos
            ->leftJoin('category_videos', 'category_videos.video_id', '=', 'videos.id')
            ->orderByRaw('FIELD(`category_id`, ' . implode(', ', $preferences['categories']) . ') DESC');

        $cachedVarNameParts .= '_' . implode('_', $preferences['categories']);
    }

    if (!empty ($preferences['tags'])) {
        $videos = $videos
            ->leftJoin('tag_videos', 'tag_videos.video_id', '=', 'videos.id')
            ->orderByRaw('FIELD(`tag_id`, ' . implode(', ', $preferences['tags']) . ') DESC');

        $cachedVarNameParts .= '_' . implode('_', $preferences['tags']);
    }

    if (!empty ($preferences['categories']) || !empty ($preferences['tags'])) {
        $videos = $videos
            ->distinct();

        $cachedVarNameParts .= '_distinct';
    }

    $videos = $videos
        ->orderBy('videos.created_at', 'DESC')
        ->inRandomOrder()
        ->limit(setting('site.videos_per_page'))
        ->get(['videos.id', 'title', 'slug', 'views', 'filter_duration', 'duration', 'playlist', 'preview', 'user_id', 'likes_percent']);

    if ($videoData = Redis::get($cachedVarNameParts)) {
        Redis::expire($cachedVarNameParts, setting('site.redis_cache_ttl'));
        $videoData = json_decode($videoData, TRUE);
    } else {
        $videoData = $videos
            ->toArray();

        foreach ($videoData as $key => $value) {
            if (Storage::disk('public')->exists($videoData[$key]['playlist']) && Storage::disk('public')->exists($videoData[$key]['preview'])) {
                preg_match_all('/^\d.+\./imu', Storage::disk('public')->get($videoData[$key]['playlist']), $mp4base, PREG_PATTERN_ORDER);
                $mp4base = $mp4base[0];
                $allMp4sExist = TRUE;
                $videosPath = pathinfo($videoData[$key]['playlist'], PATHINFO_DIRNAME);

                foreach ($mp4base as $mp4) {
                    if (!Storage::disk('public')->exists($videosPath . DIRECTORY_SEPARATOR . $mp4 . 'mp4')) {
                        $allMp4sExist = FALSE;
                    }
                }

                if ($allMp4sExist === TRUE) {
                    preg_match_all('/(?<=x)\d+/siu', Storage::disk('public')->get($videoData[$key]['playlist']), $mp4baseKeys, PREG_PATTERN_ORDER);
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

                    if (Storage::disk('public')->exists($videosPath . DIRECTORY_SEPARATOR . 'live_preview.mp4') && (($videoData[$key]['filter_duration'] == 1 && $videoData[$key]['duration'] > '0:20') || $videoData[$key]['filter_duration'] > 1)) {
                        $content = Storage::disk('public')->get($videosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'm3u8');

                        preg_match_all('/(?<=#EXTINF:)\d+(\.\d+)?/i', $content, $times, PREG_PATTERN_ORDER);
                        $times = $times[0];

                        if (count($times) >= 11) {
                            $videoData[$key]['live_preview'] = $videosPath . DIRECTORY_SEPARATOR . 'live_preview.mp4';
                        } else {
                            $videoData[$key]['live_preview'] = $videosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                        }
                    } else {
                        $videoData[$key]['live_preview'] = $videosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                    }

                    $videoData[$key]['thumbnails'] = [];

                    if (Storage::disk('public')->exists($videosPath . DIRECTORY_SEPARATOR . 'thumbs')) {
                        $videoData[$key]['thumbnails'] = Storage::disk('public')->files($videosPath . DIRECTORY_SEPARATOR . 'thumbs');

                        foreach ($videoData[$key]['thumbnails'] as $num => $thumbnail) {
                            if (preg_match('%/\d+_\d+x\d+\.%su', $thumbnail) && strpos($thumbnail, '440x246') === FALSE)
                                unset($videoData[$key]['thumbnails'][$num]);
                        }

                        $tempThumbnails = $videoData[$key]['thumbnails'];

                        foreach ($videoData[$key]['thumbnails'] as $num => $thumbnail) {
                            if (!preg_match('%/\d+_\d+x\d+\.%su', $thumbnail))
                                unset($videoData[$key]['thumbnails'][$num]);
                        }

                        if (empty($videoData[$key]['thumbnails']))
                            $videoData[$key]['thumbnails'] = $tempThumbnails;

                        unset($tempThumbnails);

                        if (!empty($videoData[$key]['thumbnails'])) {
                            sort($videoData[$key]['thumbnails'], SORT_NATURAL);
                            $videoData[$key]['preview'] = $videoData[$key]['thumbnails'][array_rand($videoData[$key]['thumbnails'])];
                        }
                    }
                } else {
                    unset($videoData[$key]);
                }
            } else {
                unset($videoData[$key]);
            }
        }

        Redis::setex($cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($videoData));
    }

    $extraTablesVideoIds = $extraTablesUserIds = $videoUserDataRelated = $videoLikesDataRelated = $videoLikesTwoDataRelated = $videoFavoritesDataRelated = $videoFavoritesTwoDataRelated = $videoFollowersDataRelated = $videoFollowersTwoDataRelated = [];

    foreach ($videoData as $videoDatum) {
        $extraTablesVideoIds[] = $videoDatum['id'];

        if ($videoDatum['user_id'])
            $extraTablesUserIds[] = $videoDatum['user_id'];
    }

    $extraTablesVideoIds = array_unique($extraTablesVideoIds);
    $extraTablesUserIds = array_unique($extraTablesUserIds);

    $videoUserData = User::whereIn('users.id', $extraTablesUserIds)
        ->get(['users.id as user_id', 'role_id', 'users.name as user_name', 'slug as user_slug', DB::raw('0 as `creator`'), DB::raw('0 as `external_creator`')])
        ->toArray();

    foreach ($videoUserData as $videoUserDatum) {
        foreach ($roles as $name => $role_id) {
            if ($role_id === $videoUserDatum['role_id'])
                $videoUserDatum[$name] = 1;
        }

        $key = $videoUserDatum['user_id'];
        unset($videoUserDatum['user_id'], $videoUserDatum['role_id']);
        $videoUserDataRelated[$key] = $videoUserDatum;
    }

    $videosLikesData = VideosLikes::whereIn('video_id', $extraTablesVideoIds)
        ->groupBy('video_id')
        ->get(['video_id', DB::raw('count(distinct `videos_likes`.`user_id`) as `likes`')])
        ->toArray();

    foreach ($videosLikesData as $videoLikesDatum) {
        $key = $videoLikesDatum['video_id'];
        unset($videoLikesDatum['video_id']);
        $videoLikesDataRelated[$key] = $videoLikesDatum;
    }

    $videosLikesTwoData = VideosLikes::whereIn('video_id', $extraTablesVideoIds)
        ->where('user_id', '=', (int)$user_id)
        ->groupBy('video_id')
        ->get(['video_id', DB::raw('count(distinct `video_id`) as `liked`')])
        ->toArray();

    foreach ($videosLikesTwoData as $videoLikesDatum) {
        $key = $videoLikesDatum['video_id'];
        unset($videoLikesDatum['video_id']);
        $videoLikesTwoDataRelated[$key] = $videoLikesDatum;
    }

    $videosFavoritesData = VideosFavorites::whereIn('video_id', $extraTablesVideoIds)
        ->groupBy('video_id')
        ->get(['video_id', DB::raw('count(distinct `user_id`) as `favorites`')])
        ->toArray();

    foreach ($videosFavoritesData as $videoFavoritesDatum) {
        $key = $videoFavoritesDatum['video_id'];
        unset($videoFavoritesDatum['video_id']);
        $videoFavoritesDataRelated[$key] = $videoFavoritesDatum;
    }

    $videosFavoritesTwoData = VideosFavorites::whereIn('video_id', $extraTablesVideoIds)
        ->where('user_id', '=', (int)$user_id)
        ->groupBy('video_id')
        ->get(['video_id', DB::raw('count(distinct `video_id`) as `favorite`')])
        ->toArray();

    foreach ($videosFavoritesTwoData as $videoFavoritesDatum) {
        $key = $videoFavoritesDatum['video_id'];
        unset($videoFavoritesDatum['video_id']);
        $videoFavoritesTwoDataRelated[$key] = $videoFavoritesDatum;
    }

    $videosFollowersData = Followers::whereIn('user_id', $extraTablesUserIds)
        ->groupBy('user_id')
        ->get(['user_id', DB::raw('count(distinct `follower_id`) as `followers`')])
        ->toArray();

    foreach ($videosFollowersData as $videoFollowersDatum) {
        $key = $videoFollowersDatum['user_id'];
        unset($videoFollowersDatum['user_id']);
        $videoFollowersDataRelated[$key] = $videoFollowersDatum;
    }

    $videosFollowersTwoData = Followers::whereIn('user_id', $extraTablesUserIds)
        ->where('follower_id', '=', (int)$user_id)
        ->groupBy('user_id')
        ->get(['user_id', DB::raw('count(distinct `follower_id`) as `following`')])
        ->toArray();

    foreach ($videosFollowersTwoData as $videoFollowersDatum) {
        $key = $videoFollowersDatum['user_id'];
        unset($videoFollowersDatum['user_id']);
        $videoFollowersTwoDataRelated[$key] = $videoFollowersDatum;
    }

    foreach ($videoData as $key => $value) {
        if (array_key_exists($videoData[$key]['user_id'], $videoUserDataRelated)) {
            $videoData[$key] = array_merge($videoData[$key], $videoUserDataRelated[$videoData[$key]['user_id']]);
        } else {
            $videoData[$key]['user_name'] = $videoData[$key]['user_slug'] = NULL;
            $videoData[$key]['creator'] = $videoData[$key]['external_creator'] = 0;
        }

        if (array_key_exists($videoData[$key]['id'], $videoLikesDataRelated)) {
            $videoData[$key] = array_merge($videoData[$key], $videoLikesDataRelated[$videoData[$key]['id']]);
        } else {
            $videoData[$key]['likes'] = 0;
        }

        if (array_key_exists($videoData[$key]['id'], $videoLikesTwoDataRelated)) {
            $videoData[$key] = array_merge($videoData[$key], $videoLikesTwoDataRelated[$videoData[$key]['id']]);
        } else {
            $videoData[$key]['liked'] = 0;
        }

        if (array_key_exists($videoData[$key]['id'], $videoFavoritesDataRelated)) {
            $videoData[$key] = array_merge($videoData[$key], $videoFavoritesDataRelated[$videoData[$key]['id']]);
        } else {
            $videoData[$key]['favorites'] = 0;
        }

        if (array_key_exists($videoData[$key]['id'], $videoFavoritesTwoDataRelated)) {
            $videoData[$key] = array_merge($videoData[$key], $videoFavoritesTwoDataRelated[$videoData[$key]['id']]);
        } else {
            $videoData[$key]['favorite'] = 0;
        }

        if (array_key_exists($videoData[$key]['user_id'], $videoFollowersDataRelated)) {
            $videoData[$key] = array_merge($videoData[$key], $videoFollowersDataRelated[$videoData[$key]['user_id']]);
        } else {
            $videoData[$key]['followers'] = 0;
        }

        if (array_key_exists($videoData[$key]['user_id'], $videoFollowersTwoDataRelated)) {
            $videoData[$key] = array_merge($videoData[$key], $videoFollowersTwoDataRelated[$videoData[$key]['user_id']]);
        } else {
            $videoData[$key]['following'] = 0;
        }

        $videoData[$key]['likes'] = viewsFormat((int)$videoData[$key]['likes']);
        $videoData[$key]['views'] = viewsFormat((int)$videoData[$key]['views']);
        $videoData[$key]['favorites'] = viewsFormat((int)$videoData[$key]['favorites']);
        $videoData[$key]['followers'] = viewsFormat((int)$videoData[$key]['followers']);
    }

    $storageURLPath = Storage::disk('public')->url('');
@endphp

@section('content')
    <main class="error404">
        <div class="error404__container">
            <div class="error404__top">
                <div class="error404-container">
                    <h2 class="error404-title">404</h2>
                    <div class="error404-subtitle">Page not found</div>
                    <div class="error404-info">Oops, the page you requested seems to be non-existent. If you are confident your request is 100% correct, please get in touch with us.</div>
                    <a class="regular-button regular-button--light error404-button-back" href="/">Return to Home Page</a>
                    <div class="error404-underline"></div>
                </div>
            </div>
            <h2 class="error404__videos-title">Recent Videos</h2>
            <div class="error404__videos">
                <div class="video-list-template video-list-template--full">
                    @foreach ($videoData as $video)
                        <div class="video-list-template__item">
                            <a class="video-list-template__video-container"  href="/video/{{$video['slug']}}">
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
                                    @if($video['creator'])
                                        <img src="{{ staticAsset('/images/unverified.svg') }}" alt="unverified">
                                    @elseif($video['external_creator'])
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
                                        {{$video['likes_percent']}}%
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
                        {{--
                        @if ($loop->iteration == 2 || $loop->iteration == 16)
                            <div class="video-list-template__item">
                                <a class="videos-page__banner-wrapper" href="#" target="_blank" style="background-image: url('{{ staticAsset('/images/ad-300x250.svg') }}')""></a>
                            </div>
                        @endif
                        --}}
                    @endforeach
                </div>
            </div>
            {{--
            @include('bottom_banner/index')
            --}}
        </div>
    </main>
@endsection
