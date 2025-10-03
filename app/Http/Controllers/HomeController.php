<?php

namespace App\Http\Controllers;

use App\Actions\Sql\PrepareSql;
use App\Models\Categories;
use App\Models\CategoryUser;
use App\Models\CategoryVideo;
use App\Models\Durations;
use App\Models\Followers;
use App\Models\Reels;
use App\Models\ReelsFavorites;
use App\Models\ReelsLikes;
use App\Models\Tags;
use App\Models\TagUser;
use App\Models\User;
use App\Models\VideosFavorites;
use App\Models\VideosLikes;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use App\Models\Videos;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use TCG\Voyager\Models\Role;
use App\Actions\Users\SetRoles;
use App\Actions\Users\GetUserPreferences;

class HomeController extends Controller
{
    public function index(Request $request) {
        // If url, for example, https://midnight.com/year/longest/popular?name=ggg, $route = ['slugData' => 'year/longest/popular']:
        // If url, for example, https://midnight.com, $route = []:
        $route = Route::current()->parametersWithoutNulls();

        $orderBy = 'created_at';

        SetRoles::SetRolesSessionRedis();

        $roles = Session::get('roles');

        $user = $request->user();
        $user_id = $user ? $user->id : NULL;

        $preferences = GetUserPreferences::CategoriesTagsSetInRedis($user_id, $request);

        $videoData = $populars = $popularCats = $watcheds = $popularData = $watchedData = $reels = $reelData = [];

        if ($videosMaxId = Redis::get('videosMaxId')) {
            Redis::expire('videosMaxId', setting('site.redis_cache_ttl'));
        } else {
            $videosMaxId = Videos::where('public', '=', 1)
                ->max('id');

            Redis::setex('videosMaxId', setting('site.redis_cache_ttl'), $videosMaxId);
        }

        if ($videosMaxId > 6)
            $videosMaxId -= 6;

        if ($request->has('orderby')) {
            $orderBy = $request->orderby;
        }

        $pageTitle = setting('site.title');
        $pageDescription = setting('site.description');
        $pageKeywords = setting('site.keywords');
        $pageCanonical = '';

        if (strpos(URL::current(), 'videos') !== FALSE) {
            $videoData['per_page'] = setting('site.videos_per_videos_page');
        } else {
            $videoData['per_page'] = setting('site.videos_per_page');
        }

        $videoData['current_page'] = 1;
        $cachedVarNameParts = 'homepage';
        if (strpos(URL::current(), 'videos') === FALSE) {
            $cachedVarNameParts .= '_videos';
        } else {
            $cachedVarNameParts .= '_all';
        }

        if ($request->has('page'))
            $videoData['current_page'] = $request->page;

        $cachedVarNameParts .= '_' . $orderBy . '_' . $videoData['current_page'];
        $videoData['path'] = URL::current();

        $videos = Videos::where('videos.public', '=', 1);

        if ($request->has('created_at') && $request->created_at != 'all_time') {
            $createdAt = $request->created_at;
            $cachedVarNameParts .= '_' . $createdAt;

            $videos = PrepareSql::VidiosCreatedAtDateTime($createdAt, $videos);
        }

        if ($request->has('resolution')) {
            $resolution = $request->resolution;
            $cachedVarNameParts .= '_' . $resolution;

            $videos = $videos
                ->where('resolution', '=', $resolution);
        }

        if ($request->has('duration')) {
            $durations = Durations::wherein('id', $request->duration)
                ->pluck('id')
                ->toArray();

            $cachedVarNameParts .= '_' . implode('_', $durations);

            $videos = $videos->whereIn('filter_duration', $durations);
        }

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

        if($videoData['total'] = Redis::get('videoDataTotal' . $cachedVarNameParts)) {
            Redis::expire('videoDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
        } else {
            $videoData['total'] = $videos
                ->count('videos.id');

            Redis::setex('videoDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'), $videoData['total']);
        }

        if ($videoIds = Redis::get('videoIds' . $cachedVarNameParts)) {
            Redis::expire('videoIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
            $videoIds = json_decode($videoIds, TRUE);
        } else {
            if ($orderBy == 'random') {
                $videos = $videos
                    ->inRandomOrder();
            } elseif ($orderBy == 'duration') {
                $videos = $videos
                    ->orderByRaw("time_to_sec(IF ((duration  REGEXP '[0-9]:[0-9]+:[0-9]+'), duration, CONCAT('0:0',duration))) DESC");
            } elseif ($orderBy == 'likes_percent') {
                $videos = $videos
                    ->orderBy($orderBy, 'DESC');
            } else {
                $videos = $videos
                    ->orderBy('videos.' . $orderBy, 'DESC');
            }

            $videos = $videos
                ->offset(($videoData['current_page'] - 1) * $videoData['per_page'])
                ->limit($videoData['per_page']);

            $videoIds = $videos
                ->pluck('videos.id')
                ->toArray();

            Redis::setex('videoIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($videoIds));
        }

        $reelData['per_page'] = setting('site.videos_per_reels_page');

        $videoData['data'] = new Videos();

        if (!empty($videoIds)) {
            if($videoDataData = Redis::get('videoDataData' . $cachedVarNameParts)) {
                Redis::expire('videoDataData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $videoData['data'] = json_decode($videoDataData, TRUE);
            } else {
                $videoData['data'] = $videoData['data']
                    ->whereIn('id', $videoIds)
                    ->orderByRaw('FIELD(`id`, ' . implode(', ', $videoIds) . ') ASC')
                    ->get(['videos.id', 'title', 'slug', 'views', 'filter_duration', 'duration', 'playlist', 'preview', 'user_id', 'likes_percent'])
                    ->toArray();

                Redis::setex('videoDataData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($videoData['data']));
            }
        } else {
            $videoData['data'] = $videoIds;
        }

        $videos = new LengthAwarePaginator($videoData['data'], $videoData['total'], $videoData['per_page'], $videoData['current_page'], ['path' => $videoData['path']]);

        if($videoData = Redis::get('videoData' . $cachedVarNameParts)) {
            Redis::expire('videoData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
            $videoData = json_decode($videoData, TRUE);
        } else {
            $videoData = $videos->toArray();

            foreach ($videoData['data'] as $key => $value) {
                if (Storage::disk('public')->exists($videoData['data'][$key]['playlist']) && Storage::disk('public')->exists($videoData['data'][$key]['preview'])) {
                    preg_match_all('/^\d.+\./imu', Storage::disk('public')->get($videoData['data'][$key]['playlist']), $mp4base, PREG_PATTERN_ORDER);
                    $mp4base = $mp4base[0];
                    $allMp4sExist = TRUE;
                    $videosPath = pathinfo($videoData['data'][$key]['playlist'], PATHINFO_DIRNAME);

                    foreach ($mp4base as $mp4) {
                        if (!Storage::disk('public')->exists($videosPath . DIRECTORY_SEPARATOR . $mp4 . 'mp4')) {
                            $allMp4sExist = FALSE;
                        }
                    }

                    if ($allMp4sExist === TRUE) {

                        preg_match_all('/(?<=x)\d+/siu', Storage::disk('public')->get($videoData['data'][$key]['playlist']), $mp4baseKeys, PREG_PATTERN_ORDER);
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

                        if (Storage::disk('public')->exists($videosPath . DIRECTORY_SEPARATOR . 'live_preview.mp4') && (($videoData['data'][$key]['filter_duration'] == 1 && $videoData['data'][$key]['duration'] > '0:20') || $videoData['data'][$key]['filter_duration'] > 1)) {
                            $content = Storage::disk('public')->get($videosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'm3u8');

                            preg_match_all('/(?<=#EXTINF:)\d+(\.\d+)?/i', $content, $times, PREG_PATTERN_ORDER);
                            $times = $times[0];

                            if (count($times) >= 11) {
                                $videoData['data'][$key]['live_preview'] = $videosPath . DIRECTORY_SEPARATOR . 'live_preview.mp4';
                            } else {
                                $videoData['data'][$key]['live_preview'] = $videosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                            }
                        } else {
                            $videoData['data'][$key]['live_preview'] = $videosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                        }

                        $videoData['data'][$key]['thumbnails'] = [];

                        if (Storage::disk('public')->exists($videosPath . DIRECTORY_SEPARATOR . 'thumbs')) {
                            $videoData['data'][$key]['thumbnails'] = Storage::disk('public')->files($videosPath . DIRECTORY_SEPARATOR . 'thumbs');

                            foreach ($videoData['data'][$key]['thumbnails'] as $num => $thumbnail) {
                                if (preg_match('%/\d+_\d+x\d+\.%su', $thumbnail) && strpos($thumbnail, '255x145') === FALSE)
                                    unset($videoData['data'][$key]['thumbnails'][$num]);
                            }

                            $tempThumbnails = $videoData['data'][$key]['thumbnails'];

                            foreach ($videoData['data'][$key]['thumbnails'] as $num => $thumbnail) {
                                if (!preg_match('%/\d+_\d+x\d+\.%su', $thumbnail))
                                    unset($videoData['data'][$key]['thumbnails'][$num]);
                            }

                            if (empty($videoData['data'][$key]['thumbnails']))
                                $videoData['data'][$key]['thumbnails'] = $tempThumbnails;

                            unset($tempThumbnails);

                            if (!empty($videoData['data'][$key]['thumbnails'])) {
                                sort($videoData['data'][$key]['thumbnails'], SORT_NATURAL);
                                $videoData['data'][$key]['preview'] = $videoData['data'][$key]['thumbnails'][array_rand($videoData['data'][$key]['thumbnails'])];
                            }
                        }
                    } else {
                        unset($videoData['data'][$key]);
                    }
                } else {
                    unset($videoData['data'][$key]);
                }
            }

            Redis::setex('videoData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($videoData));
        }

        $extraTablesVideoIds = $extraTablesUserIds = $videoUserDataRelated = $videoLikesDataRelated = $videoLikesTwoDataRelated = $videoFavoritesDataRelated = $videoFavoritesTwoDataRelated = $videoFollowersDataRelated = $videoFollowersTwoDataRelated = [];

        foreach ($videoData['data'] as $videoDatum) {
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

        if ($user_id) {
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

        if ($user_id) {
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

        if ($user_id) {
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
        }

        foreach ($videoData['data'] as $key => $value) {
            if (array_key_exists($videoData['data'][$key]['user_id'], $videoUserDataRelated)) {
                $videoData['data'][$key] = array_merge($videoData['data'][$key], $videoUserDataRelated[$videoData['data'][$key]['user_id']]);
            } else {
                $videoData['data'][$key]['user_name'] = $videoData['data'][$key]['user_slug'] = NULL;
                $videoData['data'][$key]['creator'] = $videoData['data'][$key]['external_creator'] = 0;
            }

            if (array_key_exists($videoData['data'][$key]['id'], $videoLikesDataRelated)) {
                $videoData['data'][$key] = array_merge($videoData['data'][$key], $videoLikesDataRelated[$videoData['data'][$key]['id']]);
            } else {
                $videoData['data'][$key]['likes'] = 0;
            }

            if (array_key_exists($videoData['data'][$key]['id'], $videoLikesTwoDataRelated)) {
                $videoData['data'][$key] = array_merge($videoData['data'][$key], $videoLikesTwoDataRelated[$videoData['data'][$key]['id']]);
            } else {
                $videoData['data'][$key]['liked'] = 0;
            }

            if (array_key_exists($videoData['data'][$key]['id'], $videoFavoritesDataRelated)) {
                $videoData['data'][$key] = array_merge($videoData['data'][$key], $videoFavoritesDataRelated[$videoData['data'][$key]['id']]);
            } else {
                $videoData['data'][$key]['favorites'] = 0;
            }

            if (array_key_exists($videoData['data'][$key]['id'], $videoFavoritesTwoDataRelated)) {
                $videoData['data'][$key] = array_merge($videoData['data'][$key], $videoFavoritesTwoDataRelated[$videoData['data'][$key]['id']]);
            } else {
                $videoData['data'][$key]['favorite'] = 0;
            }

            if (array_key_exists($videoData['data'][$key]['user_id'], $videoFollowersDataRelated)) {
                $videoData['data'][$key] = array_merge($videoData['data'][$key], $videoFollowersDataRelated[$videoData['data'][$key]['user_id']]);
            } else {
                $videoData['data'][$key]['followers'] = 0;
            }

            if (array_key_exists($videoData['data'][$key]['user_id'], $videoFollowersTwoDataRelated)) {
                $videoData['data'][$key] = array_merge($videoData['data'][$key], $videoFollowersTwoDataRelated[$videoData['data'][$key]['user_id']]);
            } else {
                $videoData['data'][$key]['following'] = 0;
            }

            $videoData['data'][$key]['likes_accurately'] = $videoData['data'][$key]['likes'];
            $videoData['data'][$key]['likes'] = viewsFormat((int)$videoData['data'][$key]['likes']);
            $videoData['data'][$key]['views_accurately'] = $videoData['data'][$key]['views'];
            $videoData['data'][$key]['views'] = viewsFormat((int)$videoData['data'][$key]['views']);
            $videoData['data'][$key]['favorites'] = viewsFormat((int)$videoData['data'][$key]['favorites']);
            $videoData['data'][$key]['followers'] = viewsFormat((int)$videoData['data'][$key]['followers']);
        }

        $showBlocks = TRUE;

        if (($request->has('page') && $request->page > 1) || strpos(URL::current(), 'videos') !== FALSE)
            $showBlocks = FALSE;

        if ($showBlocks === TRUE) {
            if($popularData = Redis::get('popularData' . $cachedVarNameParts)) {
                Redis::expire('popularData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $popularData = json_decode($popularData, TRUE);
            } else {
                $populars = Videos::where('public', '=', 1)
                    ->orderBy('views', 'DESC')
                    ->limit(setting('site.populars_on_main'))
                    ->get(['videos.id', 'title', 'slug', 'views', 'filter_duration', 'duration', 'playlist', 'preview', 'user_id', 'likes_percent']);

                $popularData = $populars
                    ->toArray();

                foreach ($popularData as $key => $value) {
                    if (Storage::disk('public')->exists($popularData[$key]['playlist']) && Storage::disk('public')->exists($popularData[$key]['preview'])) {
                        preg_match_all('/^\d.+\./imu', Storage::disk('public')->get($popularData[$key]['playlist']), $mp4base, PREG_PATTERN_ORDER);
                        $mp4base = $mp4base[0];
                        $allMp4sExist = TRUE;
                        $popularsPath = pathinfo($popularData[$key]['playlist'], PATHINFO_DIRNAME);

                        foreach ($mp4base as $mp4) {
                            if (!Storage::disk('public')->exists($popularsPath . DIRECTORY_SEPARATOR . $mp4 . 'mp4')) {
                                $allMp4sExist = FALSE;
                            }
                        }

                        if ($allMp4sExist === TRUE) {
                            preg_match_all('/(?<=x)\d+/siu', Storage::disk('public')->get($popularData[$key]['playlist']), $mp4baseKeys, PREG_PATTERN_ORDER);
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

                            if (Storage::disk('public')->exists($popularsPath . DIRECTORY_SEPARATOR . 'live_preview.mp4') && (($popularData[$key]['filter_duration'] == 1 && $popularData[$key]['duration'] > '0:20') || $popularData[$key]['filter_duration'] > 1)) {
                                $content = Storage::disk('public')->get($popularsPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'm3u8');

                                preg_match_all('/(?<=#EXTINF:)\d+(\.\d+)?/i', $content, $times, PREG_PATTERN_ORDER);
                                $times = $times[0];

                                if (count($times) >= 11) {
                                    $popularData[$key]['live_preview'] = $popularsPath . DIRECTORY_SEPARATOR . 'live_preview.mp4';
                                } else {
                                    $popularData[$key]['live_preview'] = $popularsPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                                }
                            } else {
                                $popularData[$key]['live_preview'] = $popularsPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                            }

                            $popularData[$key]['thumbnails'] = [];

                            if (Storage::disk('public')->exists($popularsPath . DIRECTORY_SEPARATOR . 'thumbs')) {
                                $popularData[$key]['thumbnails'] = Storage::disk('public')->files($popularsPath . DIRECTORY_SEPARATOR . 'thumbs');

                                foreach ($popularData[$key]['thumbnails'] as $num => $thumbnail) {
                                    if (preg_match('%/\d+_\d+x\d+\.%su', $thumbnail) && strpos($thumbnail, '255x145') === FALSE)
                                        unset($popularData[$key]['thumbnails'][$num]);
                                }

                                $tempThumbnails = $popularData[$key]['thumbnails'];

                                foreach ($popularData[$key]['thumbnails'] as $num => $thumbnail) {
                                    if (!preg_match('%/\d+_\d+x\d+\.%su', $thumbnail))
                                        unset($popularData[$key]['thumbnails'][$num]);
                                }

                                if (empty($popularData[$key]['thumbnails']))
                                    $popularData[$key]['thumbnails'] = $tempThumbnails;

                                unset($tempThumbnails);

                                if (!empty($popularData[$key]['thumbnails'])) {
                                    sort($popularData[$key]['thumbnails'], SORT_NATURAL);
                                    $popularData[$key]['preview'] = $popularData[$key]['thumbnails'][array_rand($popularData[$key]['thumbnails'])];
                                }
                            }
                        } else {
                            unset($popularData[$key]);
                        }
                    } else {
                        unset($popularData[$key]);
                    }
                }

                Redis::setex('popularData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($popularData));
            }

            $popularTablesVideoIds = $popularTablesUserIds = $popularUserDataRelated = $popularLikesDataRelated = $popularLikesTwoDataRelated = $popularFavoritesDataRelated = $popularFavoritesTwoDataRelated = $popularFollowersDataRelated = $popularFollowersTwoDataRelated = [];

            foreach ($popularData as $popularDatum) {
                $popularTablesVideoIds[] = $popularDatum['id'];

                if ($popularDatum['user_id'])
                    $popularTablesUserIds[] = $popularDatum['user_id'];
            }

            $popularTablesVideoIds = array_unique($popularTablesVideoIds);
            $popularTablesUserIds = array_unique($popularTablesUserIds);

            $popularUserData = User::whereIn('users.id', $popularTablesUserIds)
                ->get(['users.id as user_id', 'role_id', 'users.name as user_name', 'slug as user_slug', DB::raw('0 as `creator`'), DB::raw('0 as `external_creator`')])
                ->toArray();

            foreach ($popularUserData as $popularUserDatum) {
                foreach ($roles as $name => $role_id) {
                    if ($role_id === $popularUserDatum['role_id'])
                        $popularUserDatum[$name] = 1;
                }

                $key = $popularUserDatum['user_id'];
                unset($popularUserDatum['user_id'], $popularUserDatum['role_id']);
                $popularUserDataRelated[$key] = $popularUserDatum;
            }

            $popularsLikesData = VideosLikes::whereIn('video_id', $popularTablesVideoIds)
                ->groupBy('video_id')
                ->get(['video_id', DB::raw('count(distinct `videos_likes`.`user_id`) as `likes`')])
                ->toArray();

            foreach ($popularsLikesData as $popularLikesDatum) {
                $key = $popularLikesDatum['video_id'];
                unset($popularLikesDatum['video_id']);
                $popularLikesDataRelated[$key] = $popularLikesDatum;
            }

            if ($user_id) {
                $popularsLikesTwoData = VideosLikes::whereIn('video_id', $popularTablesVideoIds)
                    ->where('user_id', '=', (int)$user_id)
                    ->groupBy('video_id')
                    ->get(['video_id', DB::raw('count(distinct `video_id`) as `liked`')])
                    ->toArray();

                foreach ($popularsLikesTwoData as $popularLikesDatum) {
                    $key = $popularLikesDatum['video_id'];
                    unset($popularLikesDatum['video_id']);
                    $popularLikesTwoDataRelated[$key] = $popularLikesDatum;
                }
            }

            $popularsFavoritesData = VideosFavorites::whereIn('video_id', $popularTablesVideoIds)
                ->groupBy('video_id')
                ->get(['video_id', DB::raw('count(distinct `user_id`) as `favorites`')])
                ->toArray();

            foreach ($popularsFavoritesData as $popularFavoritesDatum) {
                $key = $popularFavoritesDatum['video_id'];
                unset($popularFavoritesDatum['video_id']);
                $popularFavoritesDataRelated[$key] = $popularFavoritesDatum;
            }

            if ($user_id) {
                $popularsFavoritesTwoData = VideosFavorites::whereIn('video_id', $popularTablesVideoIds)
                    ->where('user_id', '=', (int)$user_id)
                    ->groupBy('video_id')
                    ->get(['video_id', DB::raw('count(distinct `video_id`) as `favorite`')])
                    ->toArray();

                foreach ($popularsFavoritesTwoData as $popularFavoritesDatum) {
                    $key = $popularFavoritesDatum['video_id'];
                    unset($popularFavoritesDatum['video_id']);
                    $popularFavoritesTwoDataRelated[$key] = $popularFavoritesDatum;
                }
            }

            $popularsFollowersData = Followers::whereIn('user_id', $popularTablesUserIds)
                ->groupBy('user_id')
                ->get(['user_id', DB::raw('count(distinct `follower_id`) as `followers`')])
                ->toArray();

            foreach ($popularsFollowersData as $popularFollowersDatum) {
                $key = $popularFollowersDatum['user_id'];
                unset($popularFollowersDatum['user_id']);
                $popularFollowersDataRelated[$key] = $popularFollowersDatum;
            }

            if ($user_id) {
                $popularsFollowersTwoData = Followers::whereIn('user_id', $popularTablesUserIds)
                    ->where('follower_id', '=', (int)$user_id)
                    ->groupBy('user_id')
                    ->get(['user_id', DB::raw('count(distinct `follower_id`) as `following`')])
                    ->toArray();

                foreach ($popularsFollowersTwoData as $popularFollowersDatum) {
                    $key = $popularFollowersDatum['user_id'];
                    unset($popularFollowersDatum['user_id']);
                    $popularFollowersTwoDataRelated[$key] = $popularFollowersDatum;
                }
            }

            foreach ($popularData as $key => $value) {
                if (array_key_exists($popularData[$key]['user_id'], $popularUserDataRelated)) {
                    $popularData[$key] = array_merge($popularData[$key], $popularUserDataRelated[$popularData[$key]['user_id']]);
                } else {
                    $popularData[$key]['user_name'] = $popularData[$key]['user_slug'] = NULL;
                    $popularData[$key]['creator'] = $popularData[$key]['external_creator'] = 0;
                }

                if (array_key_exists($popularData[$key]['id'], $popularLikesDataRelated)) {
                    $popularData[$key] = array_merge($popularData[$key], $popularLikesDataRelated[$popularData[$key]['id']]);
                } else {
                    $popularData[$key]['likes'] = 0;
                }

                if (array_key_exists($popularData[$key]['id'], $popularLikesTwoDataRelated)) {
                    $popularData[$key] = array_merge($popularData[$key], $popularLikesTwoDataRelated[$popularData[$key]['id']]);
                } else {
                    $popularData[$key]['liked'] = 0;
                }

                if (array_key_exists($popularData[$key]['id'], $popularFavoritesDataRelated)) {
                    $popularData[$key] = array_merge($popularData[$key], $popularFavoritesDataRelated[$popularData[$key]['id']]);
                } else {
                    $popularData[$key]['favorites'] = 0;
                }

                if (array_key_exists($popularData[$key]['id'], $popularFavoritesTwoDataRelated)) {
                    $popularData[$key] = array_merge($popularData[$key], $popularFavoritesTwoDataRelated[$popularData[$key]['id']]);
                } else {
                    $popularData[$key]['favorite'] = 0;
                }

                if (array_key_exists($popularData[$key]['user_id'], $popularFollowersDataRelated)) {
                    $popularData[$key] = array_merge($popularData[$key], $popularFollowersDataRelated[$popularData[$key]['user_id']]);
                } else {
                    $popularData[$key]['followers'] = 0;
                }

                if (array_key_exists($popularData[$key]['user_id'], $popularFollowersTwoDataRelated)) {
                    $popularData[$key] = array_merge($popularData[$key], $popularFollowersTwoDataRelated[$popularData[$key]['user_id']]);
                } else {
                    $popularData[$key]['following'] = 0;
                }

                $popularData[$key]['likes_accurately'] = $popularData[$key]['likes'];
                $popularData[$key]['likes'] = viewsFormat((int)$popularData[$key]['likes']);
                $popularData[$key]['view_accurately'] = $popularData[$key]['views'];
                $popularData[$key]['views'] = viewsFormat((int)$popularData[$key]['views']);
                $popularData[$key]['favorites'] = viewsFormat((int)$popularData[$key]['favorites']);
                $popularData[$key]['followers'] = viewsFormat((int)$popularData[$key]['followers']);
            }

            if($watchedData = Redis::get('watchedData' . $cachedVarNameParts)) {
                Redis::expire('watchedData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $watchedData = json_decode($watchedData, TRUE);
            } else {
                $watchedsOffset = random_int(1, $videosMaxId);

                $watcheds = Videos::where('public', '=', 1);

                if (!$request->has('orderby')) {
                    $watcheds = $watcheds
                        ->where('videos.id', '>=', $watchedsOffset);
                } else {
                    if ($orderBy == 'random') {
                        $watcheds = $watcheds
                            ->inRandomOrder();
                    } elseif ($orderBy == 'duration') {
                        $watcheds = $watcheds
                            ->orderByRaw("time_to_sec(IF ((duration  REGEXP '[0-9]:[0-9]+:[0-9]+'), duration, CONCAT('0:0',duration))) DESC");
                    } elseif ($orderBy == 'likes_percent') {
                        $watcheds = $watcheds
                            ->orderBy($orderBy, 'DESC');
                    } else {
                        $watcheds = $watcheds
                            ->orderBy('videos.' . $orderBy, 'DESC');
                    }
                }

                $watcheds = $watcheds
                    ->limit(setting('site.watched_on_main'))
                    ->get(['videos.id', 'title', 'slug', 'views', 'filter_duration', 'duration', 'playlist', 'preview', 'user_id', 'likes_percent']);

                $watchedData = $watcheds
                    ->toArray();

                foreach ($watchedData as $key => $value) {
                    if (Storage::disk('public')->exists($watchedData[$key]['playlist']) && Storage::disk('public')->exists($watchedData[$key]['preview'])) {
                        preg_match_all('/^\d.+\./imu', Storage::disk('public')->get($watchedData[$key]['playlist']), $mp4base, PREG_PATTERN_ORDER);
                        $mp4base = $mp4base[0];
                        $allMp4sExist = TRUE;
                        $watchedsPath = pathinfo($watchedData[$key]['playlist'], PATHINFO_DIRNAME);

                        foreach ($mp4base as $mp4) {
                            if (!Storage::disk('public')->exists($watchedsPath . DIRECTORY_SEPARATOR . $mp4 . 'mp4')) {
                                $allMp4sExist = FALSE;
                            }
                        }

                        if ($allMp4sExist === TRUE) {
                            preg_match_all('/(?<=x)\d+/siu', Storage::disk('public')->get($watchedData[$key]['playlist']), $mp4baseKeys, PREG_PATTERN_ORDER);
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

                            if (Storage::disk('public')->exists($watchedsPath . DIRECTORY_SEPARATOR . 'live_preview.mp4') && (($watchedData[$key]['filter_duration'] == 1 && $watchedData[$key]['duration'] > '0:20') || $watchedData[$key]['filter_duration'] > 1)) {
                                $content = Storage::disk('public')->get($watchedsPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'm3u8');

                                preg_match_all('/(?<=#EXTINF:)\d+(\.\d+)?/i', $content, $times, PREG_PATTERN_ORDER);
                                $times = $times[0];

                                if (count($times) >= 11) {
                                    $watchedData[$key]['live_preview'] = $watchedsPath . DIRECTORY_SEPARATOR . 'live_preview.mp4';
                                } else {
                                    $watchedData[$key]['live_preview'] = $watchedsPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                                }
                            } else {
                                $watchedData[$key]['live_preview'] = $watchedsPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                            }

                            $watchedData[$key]['thumbnails'] = [];

                            if (Storage::disk('public')->exists($watchedsPath . DIRECTORY_SEPARATOR . 'thumbs')) {
                                $watchedData[$key]['thumbnails'] = Storage::disk('public')->files($watchedsPath . DIRECTORY_SEPARATOR . 'thumbs');

                                foreach ($watchedData[$key]['thumbnails'] as $num => $thumbnail) {
                                    if (preg_match('%/\d+_\d+x\d+\.%su', $thumbnail) && strpos($thumbnail, '255x145') === FALSE)
                                        unset($watchedData[$key]['thumbnails'][$num]);
                                }

                                $tempThumbnails = $watchedData[$key]['thumbnails'];

                                foreach ($watchedData[$key]['thumbnails'] as $num => $thumbnail) {
                                    if (!preg_match('%/\d+_\d+x\d+\.%su', $thumbnail))
                                        unset($watchedData[$key]['thumbnails'][$num]);
                                }

                                if (empty($watchedData[$key]['thumbnails']))
                                    $watchedData[$key]['thumbnails'] = $tempThumbnails;

                                unset($tempThumbnails);

                                if (!empty($watchedData[$key]['thumbnails'])) {
                                    sort($watchedData[$key]['thumbnails'], SORT_NATURAL);
                                    $watchedData[$key]['preview'] = $watchedData[$key]['thumbnails'][array_rand($watchedData[$key]['thumbnails'])];
                                }
                            }
                        } else {
                            unset($watchedData[$key]);
                        }
                    } else {
                        unset($watchedData[$key]);
                    }
                }

                Redis::setex('watchedData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($watchedData));
            }
        }

        $watchedTablesVideoIds = $watchedTablesUserIds = $watchedUserDataRelated = $watchedLikesDataRelated = $watchedLikesTwoDataRelated = $watchedFavoritesDataRelated = $watchedFavoritesTwoDataRelated = $watchedFollowersDataRelated = $watchedFollowersTwoDataRelated = [];

        foreach ($watchedData as $watchedDatum) {
            $watchedTablesVideoIds[] = $watchedDatum['id'];

            if ($watchedDatum['user_id'])
                $watchedTablesUserIds[] = $watchedDatum['user_id'];
        }

        $watchedTablesVideoIds = array_unique($watchedTablesVideoIds);
        $watchedTablesUserIds = array_unique($watchedTablesUserIds);

        $watchedUserData = User::whereIn('users.id', $watchedTablesUserIds)
            ->get(['users.id as user_id', 'role_id', 'users.name as user_name', 'slug as user_slug', DB::raw('0 as `creator`'), DB::raw('0 as `external_creator`')])
            ->toArray();

        foreach ($watchedUserData as $watchedUserDatum) {
            foreach ($roles as $name => $role_id) {
                if ($role_id === $watchedUserDatum['role_id'])
                    $watchedUserDatum[$name] = 1;
            }

            $key = $watchedUserDatum['user_id'];
            unset($watchedUserDatum['user_id'], $watchedUserDatum['role_id']);
            $watchedUserDataRelated[$key] = $watchedUserDatum;
        }

        $watchedsLikesData = VideosLikes::whereIn('video_id', $watchedTablesVideoIds)
            ->groupBy('video_id')
            ->get(['video_id', DB::raw('count(distinct `videos_likes`.`user_id`) as `likes`')])
            ->toArray();

        foreach ($watchedsLikesData as $watchedLikesDatum) {
            $key = $watchedLikesDatum['video_id'];
            unset($watchedLikesDatum['video_id']);
            $watchedLikesDataRelated[$key] = $watchedLikesDatum;
        }

        if ($user_id) {
            $watchedsLikesTwoData = VideosLikes::whereIn('video_id', $watchedTablesVideoIds)
                ->where('user_id', '=', (int)$user_id)
                ->groupBy('video_id')
                ->get(['video_id', DB::raw('count(distinct `video_id`) as `liked`')])
                ->toArray();

            foreach ($watchedsLikesTwoData as $watchedLikesDatum) {
                $key = $watchedLikesDatum['video_id'];
                unset($watchedLikesDatum['video_id']);
                $watchedLikesTwoDataRelated[$key] = $watchedLikesDatum;
            }
        }

        $watchedsFavoritesData = VideosFavorites::whereIn('video_id', $watchedTablesVideoIds)
            ->groupBy('video_id')
            ->get(['video_id', DB::raw('count(distinct `user_id`) as `favorites`')])
            ->toArray();

        foreach ($watchedsFavoritesData as $watchedFavoritesDatum) {
            $key = $watchedFavoritesDatum['video_id'];
            unset($watchedFavoritesDatum['video_id']);
            $watchedFavoritesDataRelated[$key] = $watchedFavoritesDatum;
        }

        if ($user_id) {
            $watchedsFavoritesTwoData = VideosFavorites::whereIn('video_id', $watchedTablesVideoIds)
                ->where('user_id', '=', (int)$user_id)
                ->groupBy('video_id')
                ->get(['video_id', DB::raw('count(distinct `video_id`) as `favorite`')])
                ->toArray();

            foreach ($watchedsFavoritesTwoData as $watchedFavoritesDatum) {
                $key = $watchedFavoritesDatum['video_id'];
                unset($watchedFavoritesDatum['video_id']);
                $watchedFavoritesTwoDataRelated[$key] = $watchedFavoritesDatum;
            }
        }

        $watchedsFollowersData = Followers::whereIn('user_id', $watchedTablesUserIds)
            ->groupBy('user_id')
            ->get(['user_id', DB::raw('count(distinct `follower_id`) as `followers`')])
            ->toArray();

        foreach ($watchedsFollowersData as $watchedFollowersDatum) {
            $key = $watchedFollowersDatum['user_id'];
            unset($watchedFollowersDatum['user_id']);
            $watchedFollowersDataRelated[$key] = $watchedFollowersDatum;
        }

        if ($user_id) {
            $watchedsFollowersTwoData = Followers::whereIn('user_id', $watchedTablesUserIds)
                ->where('follower_id', '=', (int)$user_id)
                ->groupBy('user_id')
                ->get(['user_id', DB::raw('count(distinct `follower_id`) as `following`')])
                ->toArray();

            foreach ($watchedsFollowersTwoData as $watchedFollowersDatum) {
                $key = $watchedFollowersDatum['user_id'];
                unset($watchedFollowersDatum['user_id']);
                $watchedFollowersTwoDataRelated[$key] = $watchedFollowersDatum;
            }
        }

        foreach ($watchedData as $key => $value) {
            if (array_key_exists($watchedData[$key]['user_id'], $watchedUserDataRelated)) {
                $watchedData[$key] = array_merge($watchedData[$key], $watchedUserDataRelated[$watchedData[$key]['user_id']]);
            } else {
                $watchedData[$key]['user_name'] = $watchedData[$key]['user_slug'] = NULL;
                $watchedData[$key]['creator'] = $watchedData[$key]['external_creator'] = 0;
            }

            if (array_key_exists($watchedData[$key]['id'], $watchedLikesDataRelated)) {
                $watchedData[$key] = array_merge($watchedData[$key], $watchedLikesDataRelated[$watchedData[$key]['id']]);
            } else {
                $watchedData[$key]['likes'] = 0;
            }

            if (array_key_exists($watchedData[$key]['id'], $watchedLikesTwoDataRelated)) {
                $watchedData[$key] = array_merge($watchedData[$key], $watchedLikesTwoDataRelated[$watchedData[$key]['id']]);
            } else {
                $watchedData[$key]['liked'] = 0;
            }

            if (array_key_exists($watchedData[$key]['id'], $watchedFavoritesDataRelated)) {
                $watchedData[$key] = array_merge($watchedData[$key], $watchedFavoritesDataRelated[$watchedData[$key]['id']]);
            } else {
                $watchedData[$key]['favorites'] = 0;
            }

            if (array_key_exists($watchedData[$key]['id'], $watchedFavoritesTwoDataRelated)) {
                $watchedData[$key] = array_merge($watchedData[$key], $watchedFavoritesTwoDataRelated[$watchedData[$key]['id']]);
            } else {
                $watchedData[$key]['favorite'] = 0;
            }

            if (array_key_exists($watchedData[$key]['user_id'], $watchedFollowersDataRelated)) {
                $watchedData[$key] = array_merge($watchedData[$key], $watchedFollowersDataRelated[$watchedData[$key]['user_id']]);
            } else {
                $watchedData[$key]['followers'] = 0;
            }

            if (array_key_exists($watchedData[$key]['user_id'], $watchedFollowersTwoDataRelated)) {
                $watchedData[$key] = array_merge($watchedData[$key], $watchedFollowersTwoDataRelated[$watchedData[$key]['user_id']]);
            } else {
                $watchedData[$key]['following'] = 0;
            }

            $watchedData[$key]['likes_accurately'] = $watchedData[$key]['likes'];
            $watchedData[$key]['likes'] = viewsFormat((int)$watchedData[$key]['likes']);
            $watchedData[$key]['views_accurately'] = $watchedData[$key]['views'];
            $watchedData[$key]['views'] = viewsFormat((int)$watchedData[$key]['views']);
            $watchedData[$key]['favorites'] = viewsFormat((int)$watchedData[$key]['favorites']);
            $watchedData[$key]['followers'] = viewsFormat((int)$watchedData[$key]['followers']);
        }

        if (strpos(URL::current(), 'videos') === FALSE) {
            $reelData['current_page'] = 1;

            if ($request->has('page'))
                $reelData['current_page'] = $request->page;

            $reelData['path'] = URL::current();

            $reels = Reels::where('public', '=', 1);

            if ($request->has('created_at') && $request->created_at != 'all_time') {
                $createdAt = $request->created_at;

                switch ($createdAt) {
                    case 'hour':
                        $reels = $reels
                            ->whereRaw('DATE(NOW()) = DATE(`reels`.`created_at`)')
                            ->whereRaw('HOUR(NOW()) = HOUR(`reels`.`created_at`)');
                        break;
                    case 'today':
                        $reels = $reels
                            ->whereRaw('DATE(`reels`.`created_at`) = CURDATE()');
                        break;
                    case 'week':
                        $reels = $reels
                            ->whereRaw('YEARWEEK(`reels`.`created_at`, 1) = YEARWEEK(CURDATE(), 1)');
                        break;
                    case 'month':
                        $reels = $reels
                            ->whereRaw('MONTH(`reels`.`created_at`) = MONTH(CURRENT_DATE())')
                            ->whereRaw('YEAR(`reels`.`created_at`) = YEAR(CURRENT_DATE())');
                        break;
                    case 'year':
                        $reels = $reels
                            ->whereRaw('YEAR(`reels`.`created_at`) = YEAR(CURRENT_DATE())');
                        break;
                }
            }

            if (!empty ($preferences['categories'])) {
                $reels = $reels
                    ->leftJoin('category_reels', 'category_reels.reel_id', '=', 'reels.id')
                    ->orderByRaw('FIELD(`category_id`, ' . implode(', ', $preferences['categories']) . ') DESC');
            }

            if (!empty ($preferences['tags'])) {
                $reels = $reels
                    ->leftJoin('tag_reels', 'tag_reels.reel_id', '=', 'reels.id')
                    ->orderByRaw('FIELD(`tag_id`, ' . implode(', ', $preferences['tags']) . ') DESC');
            }

            if (!empty ($preferences['categories']) || !empty ($preferences['tags'])) {
                $reels = $reels
                    ->distinct();
            }

            if($reelDataTotal = Redis::get('reelDataTotal' . $cachedVarNameParts)) {
                Redis::expire('reelDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $reelData['total'] = json_decode($reelDataTotal, TRUE);
            } else {
                $reelData['total'] = $reels
                    ->count('reels.id');

                Redis::setex('reelDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($reelData['total']));
            }

            if ($reelIds = Redis::get('reelIds' . $cachedVarNameParts)) {
                Redis::expire('reelIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $reelIds = json_decode($reelIds, TRUE);
            } else {
                if ($request->has('page') && $request->page > 1) {
                    if ($orderBy == 'random') {
                        $reels = $reels
                            ->inRandomOrder();
                    } elseif ($orderBy != 'duration' && $orderBy != 'likes_percent') {
                        $reels = $reels
                            ->orderBy('reels.' . $orderBy, 'DESC');
                    } elseif ($orderBy == 'duration') {
                        $reels = $reels
                            ->orderBy('reels.created_at', 'DESC');
                    } elseif ($orderBy == 'likes_percent') {
                        $reels = $reels
                            ->orderBy($orderBy, 'DESC');
                    }
                } else {
                    $reels = $reels
                        ->orderBy('reels.views', 'DESC');
                }

                $reels = $reels
                    ->offset(($reelData['current_page'] - 1) * $reelData['per_page'])
                    ->limit($reelData['per_page']);

                $reelIds = $reels
                    ->pluck('reels.id')
                    ->toArray();

                Redis::setex('reelIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($reelIds));
            }

            $reelData['data'] = new Reels();

            if (!empty($reelIds)) {
                if($reelDataData = Redis::get('reelDataData' . $cachedVarNameParts)) {
                    Redis::expire('reelDataData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                    $reelData['data'] = json_decode($reelDataData, TRUE);
                } else {
                    $reelData['data'] = $reelData['data']
                        ->whereIn('id', $reelIds)
                        ->orderByRaw('FIELD(`id`, ' . implode(', ', $reelIds) . ') ASC')
                        ->get(['reels.id', 'title', 'reels.slug', 'reel_path', 'preview', 'reels.user_id', 'reels.views', 'likes_percent'])
                        ->toArray();

                    Redis::setex('reelDataData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($reelData['data']));
                }
            } else {
                $reelData['data'] = $reelIds;
            }

            $reels = new LengthAwarePaginator($reelData['data'], $reelData['total'], $reelData['per_page'], $reelData['current_page'], ['path' => $reelData['path']]);

            if($reelData = Redis::get('reelData' . $cachedVarNameParts)) {
                Redis::expire('reelData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $reelData = json_decode($reelData, TRUE);
            } else {
                $reelData = $reels->toArray();

                Redis::setex('reelData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($reelData));
            }

            $extraTablesReelIds = $extraTablesUserIds = $reelUserDataRelated = $reelLikesDataRelated = $reelLikesTwoDataRelated = $reelFavoritesDataRelated = $reelFavoritesTwoDataRelated = $reelFollowersDataRelated = $reelFollowersTwoDataRelated = [];

            foreach ($reelData['data'] as $reelDatum) {
                $extraTablesReelIds[] = $reelDatum['id'];

                if ($reelDatum['user_id'])
                    $extraTablesUserIds[] = $reelDatum['user_id'];
            }

            $extraTablesReelIds = array_unique($extraTablesReelIds);
            $extraTablesUserIds = array_unique($extraTablesUserIds);

            $reelUserData = User::whereIn('users.id', $extraTablesUserIds)
                ->get(['users.id as user_id', 'role_id', 'users.name as user_name', 'slug as user_slug', DB::raw('0 as `creator`'), DB::raw('0 as `external_creator`')])
                ->toArray();

            foreach ($reelUserData as $reelUserDatum) {
                foreach ($roles as $name => $role_id) {
                    if ($role_id === $reelUserDatum['role_id'])
                        $reelUserDatum[$name] = 1;
                }

                $key = $reelUserDatum['user_id'];
                unset($reelUserDatum['user_id'], $reelUserDatum['role_id']);
                $reelUserDataRelated[$key] = $reelUserDatum;
            }

            $reelsLikesData = ReelsLikes::whereIn('reel_id', $extraTablesReelIds)
                ->join('reels', 'reels.id', '=', 'reels_likes.reel_id')
                ->groupBy('reel_id')
                ->get(['reel_id', DB::raw('count(distinct `reels_likes`.`user_id`) as `likes`')])
                ->toArray();

            foreach ($reelsLikesData as $reelLikesDatum) {
                $key = $reelLikesDatum['reel_id'];
                unset($reelLikesDatum['reel_id']);
                $reelLikesDataRelated[$key] = $reelLikesDatum;
            }

            if ($user_id) {
                $reelsLikesTwoData = ReelsLikes::whereIn('reel_id', $extraTablesReelIds)
                    ->where('user_id', '=', (int)$user_id)
                    ->groupBy('reel_id')
                    ->get(['reel_id', DB::raw('count(distinct `reel_id`) as `liked`')])
                    ->toArray();

                foreach ($reelsLikesTwoData as $reelLikesDatum) {
                    $key = $reelLikesDatum['reel_id'];
                    unset($reelLikesDatum['reel_id']);
                    $reelLikesTwoDataRelated[$key] = $reelLikesDatum;
                }
            }

            $reelsFavoritesData = ReelsFavorites::whereIn('reel_id', $extraTablesReelIds)
                ->groupBy('reel_id')
                ->get(['reel_id', DB::raw('count(distinct `user_id`) as `favorites`')])
                ->toArray();

            foreach ($reelsFavoritesData as $reelFavoritesDatum) {
                $key = $reelFavoritesDatum['reel_id'];
                unset($reelFavoritesDatum['reel_id']);
                $reelFavoritesDataRelated[$key] = $reelFavoritesDatum;
            }

            if ($user_id) {
                $reelsFavoritesTwoData = ReelsFavorites::whereIn('reel_id', $extraTablesReelIds)
                    ->where('user_id', '=', (int)$user_id)
                    ->groupBy('reel_id')
                    ->get(['reel_id', DB::raw('count(distinct `reel_id`) as `favorite`')])
                    ->toArray();

                foreach ($reelsFavoritesTwoData as $reelFavoritesDatum) {
                    $key = $reelFavoritesDatum['reel_id'];
                    unset($reelFavoritesDatum['reel_id']);
                    $reelFavoritesTwoDataRelated[$key] = $reelFavoritesDatum;
                }
            }

            $reelsFollowersData = Followers::whereIn('user_id', $extraTablesUserIds)
                ->groupBy('user_id')
                ->get(['user_id', DB::raw('count(distinct `follower_id`) as `followers`')])
                ->toArray();

            foreach ($reelsFollowersData as $reelFollowersDatum) {
                $key = $reelFollowersDatum['user_id'];
                unset($reelFollowersDatum['user_id']);
                $reelFollowersDataRelated[$key] = $reelFollowersDatum;
            }

            if ($user_id) {
                $reelsFollowersTwoData = Followers::whereIn('user_id', $extraTablesUserIds)
                    ->where('follower_id', '=', (int)$user_id)
                    ->groupBy('user_id')
                    ->get(['user_id', DB::raw('count(distinct `follower_id`) as `following`')])
                    ->toArray();

                foreach ($reelsFollowersTwoData as $reelFollowersDatum) {
                    $key = $reelFollowersDatum['user_id'];
                    unset($reelFollowersDatum['user_id']);
                    $reelFollowersTwoDataRelated[$key] = $reelFollowersDatum;
                }
            }

            if ($reelData['data']) {
                foreach ($reelData['data'] as $key => $reel) {
                    if (Storage::disk('public')->exists($reelData['data'][$key]['reel_path']) && Storage::disk('public')->exists($reelData['data'][$key]['preview'])) {
                        if (array_key_exists($reelData['data'][$key]['user_id'], $reelUserDataRelated)) {
                            $reelData['data'][$key] = array_merge($reelData['data'][$key], $reelUserDataRelated[$reelData['data'][$key]['user_id']]);
                        } else {
                            $reelData['data'][$key]['user_name'] = $reelData['data'][$key]['user_slug'] = NULL;
                            $reelData['data'][$key]['creator'] = $reelData['data'][$key]['external_creator'] = 0;
                        }

                        if (array_key_exists($reelData['data'][$key]['id'], $reelLikesDataRelated)) {
                            $reelData['data'][$key] = array_merge($reelData['data'][$key], $reelLikesDataRelated[$reelData['data'][$key]['id']]);
                        } else {
                            $reelData['data'][$key]['likes'] = 0;
                        }

                        if (array_key_exists($reelData['data'][$key]['id'], $reelLikesTwoDataRelated)) {
                            $reelData['data'][$key] = array_merge($reelData['data'][$key], $reelLikesTwoDataRelated[$reelData['data'][$key]['id']]);
                        } else {
                            $reelData['data'][$key]['liked'] = 0;
                        }

                        if (array_key_exists($reelData['data'][$key]['id'], $reelFavoritesDataRelated)) {
                            $reelData['data'][$key] = array_merge($reelData['data'][$key], $reelFavoritesDataRelated[$reelData['data'][$key]['id']]);
                        } else {
                            $reelData['data'][$key]['favorites'] = 0;
                        }

                        if (array_key_exists($reelData['data'][$key]['id'], $reelFavoritesTwoDataRelated)) {
                            $reelData['data'][$key] = array_merge($reelData['data'][$key], $reelFavoritesTwoDataRelated[$reelData['data'][$key]['id']]);
                        } else {
                            $reelData['data'][$key]['favorite'] = 0;
                        }

                        if (array_key_exists($reelData['data'][$key]['user_id'], $reelFollowersDataRelated)) {
                            $reelData['data'][$key] = array_merge($reelData['data'][$key], $reelFollowersDataRelated[$reelData['data'][$key]['user_id']]);
                        } else {
                            $reelData['data'][$key]['followers'] = 0;
                        }

                        if (array_key_exists($reelData['data'][$key]['user_id'], $reelFollowersTwoDataRelated)) {
                            $reelData['data'][$key] = array_merge($reelData['data'][$key], $reelFollowersTwoDataRelated[$reelData['data'][$key]['user_id']]);
                        } else {
                            $reelData['data'][$key]['following'] = 0;
                        }

                        $reelData['data'][$key]['likes_accurately'] = $reelData['data'][$key]['likes'];
                        $reelData['data'][$key]['likes'] = viewsFormat((int)$reelData['data'][$key]['likes']);
                        $reelData['data'][$key]['views_accurately'] = $reelData['data'][$key]['views'];
                        $reelData['data'][$key]['views'] = viewsFormat((int)$reelData['data'][$key]['views']);
                        $reelData['data'][$key]['favorites'] = viewsFormat((int)$reelData['data'][$key]['favorites']);
                        $reelData['data'][$key]['followers'] = viewsFormat((int)$reelData['data'][$key]['followers']);
                    } else {
                        unset($reelData['data'][$key]);
                    }
                }
            }
        }

        $storageURLPath = Storage::disk('public')->url('');
        $filter = '';

        if (!is_null($request->filter))
            $filter = $request->filter;


        if (strpos(URL::current(), '/videos') !== FALSE) {
            $view = 'videos_page.videos';
            $categoriesList = categoriesList($request, 0, '', 0, FALSE, 'videos_number', FALSE);
        } else if ($request->has('page') && $request->page > 1) {
            $view = 'videos_page.all';
            $categoriesList = categoriesList($request, 0, '', 0, FALSE, DB::raw('`videos_number` + `reels_number`'), FALSE);
        } else {
            $view = 'home.index';
        }

        $id = 0;
        $nodeType = NULL;

        if ($request->has('nodetype')) {
            $nodeType = $request->nodetype;
            $view = 'videos_page.all';
        }

        $viewData = compact('pageTitle', 'pageDescription', 'pageKeywords', 'pageCanonical', 'filter', 'videoData', 'videos', 'popularData', 'populars', 'watchedData', 'watcheds', 'popularCats', 'reels', 'reelData', 'storageURLPath', 'showBlocks', 'id', 'nodeType', 'preferences', 'user', 'user_id', 'videosMaxId');

        if (isset($categoriesList))
            $viewData['categoriesList'] = $categoriesList;

        if ($request->input('orderby') === 'views')
            $viewData['isPopular'] = 'Popular';

        if (!is_null($nodeType)) {
            $output = [];
            $output['html'] = view($view, $viewData)->render();
            $output['html'] = preg_replace('%\s*<!DOCTYPE html.+/html>\s*%s', '', $output['html']);

            preg_match_all('/(\?|(&amp;))?nodetype=[a-z0-9]+(&amp;)?/', $output['html'], $occurencies, PREG_PATTERN_ORDER);
            $occurencies = $occurencies[0];

            if (!empty($occurencies)) {
                $occurencies = array_unique($occurencies);

                foreach ($occurencies as $occurency) {
                    if (strpos($occurency, '?') === 0 && strpos($occurency, '&amp;') !== FALSE) {
                        $occurency = str_replace('?', '', $occurency);
                        $output['html'] = str_replace($occurency, '', $output['html']);
                    }

                    if (strpos($occurency, '&amp;') === 0 && strrpos($occurency, '&amp;') === 0) {
                        $output['html'] = str_replace(rtrim($occurency, '&amp;'), '', $output['html']);
                    }

                    if (strpos($occurency, '&amp;') === 0 && strrpos($occurency, '&amp;') > 0) {
                        $output['html'] = str_replace($occurency, '', $output['html']);
                    }
                }
            }

            $output['left_side'] = view('videos_page.components.left_side', $viewData)->render();
            $output['meta_title'] = $pageTitle;
            $output['meta_description'] = $pageDescription;
            $output['meta_keywords'] = $pageKeywords;
            return response()->json($output);
        } else {
            return view($view, $viewData);
        }
    }

    public function reels(Request $request) {
        $route = Route::current()->parametersWithoutNulls();

        $orderBy = 'created_at';

        $reelData = [];
        $reelData['per_page'] = setting('site.videos_per_reels_page');

        if ($request->has('orderby')) {
            $orderBy = $request->orderby;
        }

        $pageTitle = 'Reels - ' . setting('site.title');
        $pageDescription = setting('site.description');
        $pageKeywords = setting('site.keywords');
        $pageCanonical = '';

        SetRoles::SetRolesSessionRedis();

        $roles = Session::get('roles');

        $user = $request->user();
        $user_id = $user ? $user->id : NULL;

        $preferences = GetUserPreferences::CategoriesTagsSetInRedis($user_id, $request);

        $cachedVarNameParts = 'homepage_reels';

        $reels = Reels::where('public', '=', 1);

        if ($request->has('created_at') && $request->created_at != 'all_time') {
            $createdAt = $request->created_at;
            $cachedVarNameParts .= '_' . $createdAt;

            switch ($createdAt) {
                case 'hour':
                    $reels = $reels
                        ->whereRaw('DATE(NOW()) = DATE(`reels`.`created_at`)')
                        ->whereRaw('HOUR(NOW()) = HOUR(`reels`.`created_at`)');
                    break;
                case 'today':
                    $reels = $reels
                        ->whereRaw('DATE(`reels`.`created_at`) = CURDATE()');
                    break;
                case 'week':
                    $reels = $reels
                        ->whereRaw('YEARWEEK(`reels`.`created_at`, 1) = YEARWEEK(CURDATE(), 1)');
                    break;
                case 'month':
                    $reels = $reels
                        ->whereRaw('MONTH(`reels`.`created_at`) = MONTH(CURRENT_DATE())')
                        ->whereRaw('YEAR(`reels`.`created_at`) = YEAR(CURRENT_DATE())');
                    break;
                case 'year':
                    $reels = $reels
                        ->whereRaw('YEAR(`reels`.`created_at`) = YEAR(CURRENT_DATE())');
                    break;
            }
        }

        $reelData['current_page'] = 1;

        if ($request->has('page')) {
            $reelData['current_page'] = $request->page;
        }

        $reelData['path'] = URL::current();

        if (!empty ($preferences['categories'])) {
            $reels = $reels
                ->leftJoin('category_reels', 'category_reels.reel_id', '=', 'reels.id')
                ->orderByRaw('FIELD(`category_id`, ' . implode(', ', $preferences['categories']) . ') DESC');

            $cachedVarNameParts .= '_' . implode('_', $preferences['categories']);
        }

        if (!empty ($preferences['tags'])) {
            $reels = $reels
                ->leftJoin('tag_reels', 'tag_reels.reel_id', '=', 'reels.id')
                ->orderByRaw('FIELD(`tag_id`, ' . implode(', ', $preferences['tags']) . ') DESC');

            $cachedVarNameParts .= '_' . implode('_', $preferences['tags']);
        }

        if (!empty ($preferences['categories']) || !empty ($preferences['tags'])) {
            $reels = $reels
                ->distinct();

            $cachedVarNameParts .= '_distinct';
        }

        $cachedVarNameParts .= '_' . $orderBy . '_' . $reelData['current_page'];

        if($reelDataTotal = Redis::get('reelDataTotal' . $cachedVarNameParts)) {
            Redis::expire('reelDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
            $reelData['total'] = json_decode($reelDataTotal, TRUE);
        } else {
            $reelData['total'] = $reels
                ->count('reels.id');

            Redis::setex('reelDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($reelData['total']));
        }


        if ($reelIds = Redis::get('reelIds' . $cachedVarNameParts)) {
            Redis::expire('reelIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
            $reelIds = json_decode($reelIds, TRUE);
        } else {
            if ($orderBy == 'random') {
                $reels = $reels
                    ->inRandomOrder();
            } elseif ($orderBy != 'duration' && $orderBy != 'likes_percent') {
                $reels = $reels
                    ->orderBy('reels.' . $orderBy, 'DESC');
            } elseif ($orderBy == 'duration') {
                $reels = $reels
                    ->orderBy('reels.created_at', 'DESC');
            } elseif ($orderBy == 'likes_percent') {
                $reels = $reels
                    ->orderBy($orderBy, 'DESC');
            }

            $reels = $reels
                ->offset(($reelData['current_page'] - 1) * $reelData['per_page'])
                ->limit($reelData['per_page']);

            $reels = $reels
                ->offset(($reelData['current_page'] - 1) * $reelData['per_page'])
                ->limit($reelData['per_page']);

            $reelIds = $reels
                ->pluck('reels.id')
                ->toArray();

            Redis::setex('reelIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($reelIds));
        }

        if (!empty($reelIds)) {
            if($reelDataData = Redis::get('reelDataData' . $cachedVarNameParts)) {
                Redis::expire('reelDataData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $reelData['data'] = json_decode($reelDataData, TRUE);
            } else {
                $reelData['data'] = new Reels();

                $reelData['data'] = $reelData['data']
                    ->whereIn('id', $reelIds)
                    ->orderByRaw('FIELD(`id`, ' . implode(', ', $reelIds) . ') ASC')
                    ->get(['reels.id', 'title', 'reels.slug', 'reel_path', 'preview', 'reels.user_id', 'reels.views', 'likes_percent'])
                    ->toArray();

                Redis::setex('reelDataData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($reelData['data']));
            }
        } else {
            $reelData['data'] = $reelIds;
        }

        $reels = new LengthAwarePaginator($reelData['data'], $reelData['total'], $reelData['per_page'], $reelData['current_page'], ['path' => $reelData['path']]);

        if($reelData = Redis::get('reelData' . $cachedVarNameParts)) {
            Redis::expire('reelData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
            $reelData = json_decode($reelData, TRUE);
        } else {
            $reelData = $reels->toArray();

            Redis::setex('reelData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($reelData));
        }

        $extraTablesReelIds = $extraTablesUserIds = $reelUserDataRelated = $reelLikesDataRelated = $reelLikesTwoDataRelated = $reelFavoritesDataRelated = $reelFavoritesTwoDataRelated = $reelFollowersDataRelated = $reelFollowersTwoDataRelated = [];

        foreach ($reelData['data'] as $reelDatum) {
            $extraTablesReelIds[] = $reelDatum['id'];

            if ($reelDatum['user_id'])
                $extraTablesUserIds[] = $reelDatum['user_id'];
        }

        $extraTablesReelIds = array_unique($extraTablesReelIds);
        $extraTablesUserIds = array_unique($extraTablesUserIds);

        $reelUserData = User::whereIn('users.id', $extraTablesUserIds)
            ->get(['users.id as user_id', 'role_id', 'users.name as user_name', 'slug as user_slug', DB::raw('0 as `creator`'), DB::raw('0 as `external_creator`')])
            ->toArray();

        foreach ($reelUserData as $reelUserDatum) {
            foreach ($roles as $name => $role_id) {
                if ($role_id === $reelUserDatum['role_id'])
                    $reelUserDatum[$name] = 1;
            }

            $key = $reelUserDatum['user_id'];
            unset($reelUserDatum['user_id'], $reelUserDatum['role_id']);
            $reelUserDataRelated[$key] = $reelUserDatum;
        }

        $reelsLikesData = ReelsLikes::whereIn('reel_id', $extraTablesReelIds)
            ->join('reels', 'reels.id', '=', 'reels_likes.reel_id')
            ->groupBy('reel_id')
            ->get(['reel_id', DB::raw('count(distinct `reels_likes`.`user_id`) as `likes`')])
            ->toArray();

        foreach ($reelsLikesData as $reelLikesDatum) {
            $key = $reelLikesDatum['reel_id'];
            unset($reelLikesDatum['reel_id']);
            $reelLikesDataRelated[$key] = $reelLikesDatum;
        }

        if ($user_id) {
            $reelsLikesTwoData = ReelsLikes::whereIn('reel_id', $extraTablesReelIds)
                ->where('user_id', '=', (int)$user_id)
                ->groupBy('reel_id')
                ->get(['reel_id', DB::raw('count(distinct `reel_id`) as `liked`')])
                ->toArray();

            foreach ($reelsLikesTwoData as $reelLikesDatum) {
                $key = $reelLikesDatum['reel_id'];
                unset($reelLikesDatum['reel_id']);
                $reelLikesTwoDataRelated[$key] = $reelLikesDatum;
            }
        }

        $reelsFavoritesData = ReelsFavorites::whereIn('reel_id', $extraTablesReelIds)
            ->groupBy('reel_id')
            ->get(['reel_id', DB::raw('count(distinct `user_id`) as `favorites`')])
            ->toArray();

        foreach ($reelsFavoritesData as $reelFavoritesDatum) {
            $key = $reelFavoritesDatum['reel_id'];
            unset($reelFavoritesDatum['reel_id']);
            $reelFavoritesDataRelated[$key] = $reelFavoritesDatum;
        }

        if ($user_id) {
            $reelsFavoritesTwoData = ReelsFavorites::whereIn('reel_id', $extraTablesReelIds)
                ->where('user_id', '=', (int)$user_id)
                ->groupBy('reel_id')
                ->get(['reel_id', DB::raw('count(distinct `reel_id`) as `favorite`')])
                ->toArray();

            foreach ($reelsFavoritesTwoData as $reelFavoritesDatum) {
                $key = $reelFavoritesDatum['reel_id'];
                unset($reelFavoritesDatum['reel_id']);
                $reelFavoritesTwoDataRelated[$key] = $reelFavoritesDatum;
            }
        }

        $reelsFollowersData = Followers::whereIn('user_id', $extraTablesUserIds)
            ->groupBy('user_id')
            ->get(['user_id', DB::raw('count(distinct `follower_id`) as `followers`')])
            ->toArray();

        foreach ($reelsFollowersData as $reelFollowersDatum) {
            $key = $reelFollowersDatum['user_id'];
            unset($reelFollowersDatum['user_id']);
            $reelFollowersDataRelated[$key] = $reelFollowersDatum;
        }

        if ($user_id) {
            $reelsFollowersTwoData = Followers::whereIn('user_id', $extraTablesUserIds)
                ->where('follower_id', '=', (int)$user_id)
                ->groupBy('user_id')
                ->get(['user_id', DB::raw('count(distinct `follower_id`) as `following`')])
                ->toArray();

            foreach ($reelsFollowersTwoData as $reelFollowersDatum) {
                $key = $reelFollowersDatum['user_id'];
                unset($reelFollowersDatum['user_id']);
                $reelFollowersTwoDataRelated[$key] = $reelFollowersDatum;
            }
        }

        if ($reelData['data']) {
            foreach ($reelData['data'] as $key => $reel) {
                if (Storage::disk('public')->exists($reelData['data'][$key]['reel_path']) && Storage::disk('public')->exists($reelData['data'][$key]['preview'])) {
                    if (array_key_exists($reelData['data'][$key]['user_id'], $reelUserDataRelated)) {
                        $reelData['data'][$key] = array_merge($reelData['data'][$key], $reelUserDataRelated[$reelData['data'][$key]['user_id']]);
                    } else {
                        $reelData['data'][$key]['user_name'] = $reelData['data'][$key]['user_slug'] = NULL;
                        $reelData['data'][$key]['creator'] = $reelData['data'][$key]['external_creator'] = 0;
                    }

                    if (array_key_exists($reelData['data'][$key]['id'], $reelLikesDataRelated)) {
                        $reelData['data'][$key] = array_merge($reelData['data'][$key], $reelLikesDataRelated[$reelData['data'][$key]['id']]);
                    } else {
                        $reelData['data'][$key]['likes'] = 0;
                    }

                    if (array_key_exists($reelData['data'][$key]['id'], $reelLikesTwoDataRelated)) {
                        $reelData['data'][$key] = array_merge($reelData['data'][$key], $reelLikesTwoDataRelated[$reelData['data'][$key]['id']]);
                    } else {
                        $reelData['data'][$key]['liked'] = 0;
                    }

                    if (array_key_exists($reelData['data'][$key]['id'], $reelFavoritesDataRelated)) {
                        $reelData['data'][$key] = array_merge($reelData['data'][$key], $reelFavoritesDataRelated[$reelData['data'][$key]['id']]);
                    } else {
                        $reelData['data'][$key]['favorites'] = 0;
                    }

                    if (array_key_exists($reelData['data'][$key]['id'], $reelFavoritesTwoDataRelated)) {
                        $reelData['data'][$key] = array_merge($reelData['data'][$key], $reelFavoritesTwoDataRelated[$reelData['data'][$key]['id']]);
                    } else {
                        $reelData['data'][$key]['favorite'] = 0;
                    }

                    if (array_key_exists($reelData['data'][$key]['user_id'], $reelFollowersDataRelated)) {
                        $reelData['data'][$key] = array_merge($reelData['data'][$key], $reelFollowersDataRelated[$reelData['data'][$key]['user_id']]);
                    } else {
                        $reelData['data'][$key]['followers'] = 0;
                    }

                    if (array_key_exists($reelData['data'][$key]['user_id'], $reelFollowersTwoDataRelated)) {
                        $reelData['data'][$key] = array_merge($reelData['data'][$key], $reelFollowersTwoDataRelated[$reelData['data'][$key]['user_id']]);
                    } else {
                        $reelData['data'][$key]['following'] = 0;
                    }

                    $reelData['data'][$key]['likes'] = viewsFormat((int)$reelData['data'][$key]['likes']);
                    $reelData['data'][$key]['views'] = viewsFormat((int)$reelData['data'][$key]['views']);
                    $reelData['data'][$key]['favorites'] = viewsFormat((int)$reelData['data'][$key]['favorites']);
                    $reelData['data'][$key]['followers'] = viewsFormat((int)$reelData['data'][$key]['followers']);
                } else {
                    unset($reelData['data'][$key]);
                }
            }
        }

        $storageURLPath = Storage::disk('public')->url('');
        $filter = '';

        if (!is_null($request->filter))
            $filter = $request->filter;

        $view = 'videos_page.reels';

        $id = 0;
        $nodeType = NULL;
        $categoriesList = categoriesList($request, 0, '', 0, FALSE, 'reels_number', FALSE);

        if ($request->has('nodetype')) {
            $nodeType = $request->nodetype;
        }

        $viewData = compact('pageTitle', 'pageDescription', 'pageKeywords', 'pageCanonical', 'filter', 'reels', 'reelData', 'storageURLPath', 'id', 'nodeType', 'categoriesList', 'user', 'user_id', 'preferences');

        if ($request->input('orderby') === 'views')
            $viewData['isPopular'] = 'Popular';

        if (!is_null($nodeType)) {
            $output = [];
            $output['html'] = view($view, $viewData)->render();
            $output['html'] = preg_replace('%\s*<!DOCTYPE html.+/html>\s*%s', '', $output['html']);

            preg_match_all('/(\?|(&amp;))?nodetype=[a-z0-9]+(&amp;)?/', $output['html'], $occurencies, PREG_PATTERN_ORDER);
            $occurencies = $occurencies[0];

            if (!empty($occurencies)) {
                $occurencies = array_unique($occurencies);

                foreach ($occurencies as $occurency) {
                    if (strpos($occurency, '?') === 0 && strpos($occurency, '&amp;') !== FALSE) {
                        $occurency = str_replace('?', '', $occurency);
                        $output['html'] = str_replace($occurency, '', $output['html']);
                    }

                    if (strpos($occurency, '&amp;') === 0 && strrpos($occurency, '&amp;') === 0) {
                        $output['html'] = str_replace(rtrim($occurency, '&amp;'), '', $output['html']);
                    }

                    if (strpos($occurency, '&amp;') === 0 && strrpos($occurency, '&amp;') > 0) {
                        $output['html'] = str_replace($occurency, '', $output['html']);
                    }
                }
            }

            $output['left_side'] = view('videos_page.components.left_side', $viewData)->render();
            $output['meta_title'] = $pageTitle;
            $output['meta_description'] = $pageDescription;
            $output['meta_keywords'] = $pageKeywords;
            return response()->json($output);
        } else {
            return view($view, $viewData);
        }
    }

    public function discover(Request $request) {
        if ($request->has('orderby')) {
            $orderBy = $request->orderby;
        }

        $pageTitle = setting('site.title');
        $pageDescription = setting('site.description');
        $pageKeywords = setting('site.keywords');

        $popularCats = Categories::where('categories.hidden', '=', 0)
            ->where('videos.public', '=', 1)
            ->join('category_videos', 'category_videos.category_id', '=', 'categories.id')
            ->join('videos', 'category_videos.video_id', '=', 'videos.id')
            ->groupBy('categories.id')
            ->orderByRaw('SUM(videos.views) DESC')
            ->limit(setting('site.top_menu_cats'))
            ->get(['categories.id', 'categories.category_name', 'categories.category_slug', 'categories.seo_slug'])
            ->toArray();

        foreach ($popularCats as $key => $value) {
            if ($value['seo_slug']) {
                $popularCats[$key]['category_slug'] = $value['seo_slug'];
            }

            unset($popularCats[$key]['seo_slug']);
        }

        $idsForPreviews = $previews = $realPreviews = $exclVideoIds = $counts = [];

        foreach($popularCats as $cat)
            $idsForPreviews[] = $cat['id'];

        $inclCatIds = $idsForPreviews;

        do {
            $previewsSubQuery = CategoryVideo::where('videos.public', '=', 1)
                ->whereIn('category_videos.category_id', $inclCatIds);

            if (!empty($exclVideoIds)) {
                $previewsSubQuery
                    ->whereNotIn('videos.id', $exclVideoIds);
            }

            $previewsSubQuery
                ->leftJoin('videos', 'category_videos.video_id', '=', 'videos.id')
                ->select('category_id', DB::raw('max(`videos`.`id`) as `videos_id`'))
                ->groupBy('category_id');

            $previews = Categories::whereIn('categories.id', $inclCatIds)
                ->leftJoinSub($previewsSubQuery, 'tmp', function ($join) {
                    $join->on('tmp.category_id', '=', 'categories.id');
                })
                ->leftJoin('videos', 'videos_id', '=', 'videos.id')
                ->get(['preview', 'videos.id AS videos_id', 'categories.id AS categories_id'])
                ->toArray();

            foreach ($previews as $preview) {
                $previewsPath = pathinfo($preview['preview'], PATHINFO_DIRNAME);

                $thumbnails = [];

                if (Storage::disk('public')->exists($previewsPath . DIRECTORY_SEPARATOR . 'thumbs')) {
                    $thumbnails = Storage::disk('public')->files($previewsPath . DIRECTORY_SEPARATOR . 'thumbs');

                    foreach ($thumbnails as $num => $thumbnail) {
                        if (preg_match('%/\d+_\d+x\d+\.%su', $thumbnail) && strpos($thumbnail, '255x145') === FALSE)
                            unset($thumbnails[$num]);
                    }

                    $tempThumbnails = $thumbnails;

                    foreach ($thumbnails as $num => $thumbnail) {
                        if (!preg_match('%/\d+_\d+x\d+\.%su', $thumbnail))
                            unset($thumbnails[$num]);
                    }

                    if (empty($thumbnails))
                        $thumbnails = $tempThumbnails;

                    unset($tempThumbnails);

                    sort($thumbnails, SORT_NATURAL);
                    $thumbnails = array_slice($thumbnails, 1, 8);
                    $preview['preview'] = $thumbnails[array_rand($thumbnails)];
                }

                if (array_search($preview['videos_id'], $exclVideoIds) === FALSE) {
                    $exclVideoIds[] = $preview['videos_id'];
                    $removingCatId = array_search($preview['categories_id'], $inclCatIds);
                    unset($inclCatIds[$removingCatId]);
                    $realPreviews[] = $preview;
                }
            }

            $counts[] = count($previews);
            $unicounts = array_unique($counts);
        } while ((count($realPreviews) < count($idsForPreviews)) && (count($counts) <= count($unicounts)));

        foreach ($realPreviews as $preview) {
            $key = array_search($preview['categories_id'], $idsForPreviews);

            if (!empty($preview['preview']))
                $popularCats[$key]['preview'] = Storage::disk('public')->url($preview['preview']);
        }

        $view = 'home.discover';

        $id = 0;
        $nodeType = NULL;

        $viewData = compact('pageTitle', 'pageDescription', 'pageKeywords', 'popularCats', 'id', 'nodeType');

        return view($view, $viewData);
    }
}
