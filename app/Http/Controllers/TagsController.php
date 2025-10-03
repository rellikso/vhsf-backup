<?php

namespace App\Http\Controllers;

use App\Actions\Sql\PrepareSql;
use App\Http\Controllers\Controller;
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
use App\Models\TagVideo;
use App\Models\User;
use App\Models\Videos;
use App\Models\VideosFavorites;
use App\Models\VideosLikes;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use TCG\Voyager\Models\Role;
use App\Constants\RegExpPattern as Pattern;
use App\Actions\Users\SetRoles;
use App\Actions\Users\GetUserPreferences;

class TagsController extends Controller
{
    public function index ($tag, Request $request) {
        $tagArray = preg_split('/-(?=\d+$)/iu', $tag, -1, PREG_SPLIT_NO_EMPTY);

        if (!array_key_exists(1, $tagArray) || (array_key_exists(1, $tagArray) && !preg_match(Pattern::POSITIVE_NUMBER, $tagArray[1])))
            abort(404);

        $id = $tagArray[1];
        $route = Route::current()->parametersWithoutNulls();

        $orderBy = 'created_at';

        $videoData = $reels = $reelData = [];

        if (strpos(URL::current(), '/videos') !== FALSE) {
            $videoData['per_page'] = setting('site.videos_per_videos_page');
        } else {
            $videoData['per_page'] = setting('site.videos_per_page');
            $reelData['per_page'] = setting('site.videos_per_reels_page');
        }

        $videoData['current_page'] = 1;

        if ($request->has('page'))
            $videoData['current_page'] = $request->page;

        $videoData['path'] = URL::current();

        $user = $request->user();
        $user_id = $user ? $user->id : NULL;

        SetRoles::SetRolesSessionRedis();

        $roles = Session::get('roles');

        $preferences = GetUserPreferences::CategoriesTagsSetInRedis($user_id, $request);

        if ($request->has('orderby')) {
            $orderBy = $request->orderby;
        }

        $tag = Tags::where([
            'tag' => trim($tagArray[0]),
            'hidden' => 0,
            'id' => $id
        ])
            ->first(['id', 'tag', 'slug']);

        if (!($tag instanceof Tags))
           abort(404);

        $cachedVarNameParts = 'tag_' . $tagArray[0] . '_' . $id . '_' . $videoData['current_page'] . '_' . $orderBy;

        if (strpos(URL::current(), '/videos') !== FALSE) {
            $cachedVarNameParts .= "_videos";
        } else {
            $cachedVarNameParts .= "_all";
        }

        $pageTitle = str_replace('-', ' ', ucfirst($tag['tag'])) . ' - ' . setting('site.title');
        $pageDescription = str_replace('-', ' ', ucfirst($tag['tag'])) . ' ' . setting('site.description');
        $pageKeywords = str_replace('-', ' ', ucfirst($tag['tag'])) . ', ' . setting('site.keywords');
        $pageCanonical = '/tags/' . trim($tag['slug']);

        $videos = $tag
           ->videos()
           ->where('public', '=',  1);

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

            $videos = $videos->whereIn('filter_duration', $durations);

            $cachedVarNameParts .= '_' . implode('_', $durations);
        }

       if (!empty ($preferences['categories'])) {
           $videos = $videos
               ->leftJoin('category_videos', 'category_videos.video_id', '=', 'videos.id')
               ->orderByRaw('FIELD(`category_id`, ' . implode(', ', $preferences['categories']) . ') DESC');

           $cachedVarNameParts .= '_' . implode('_', $preferences['categories']);
       }

       if (!empty ($preferences['tags'])) {
           $videos = $videos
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

        if ($videoIds = Redis::get('videoIds' . $cachedVarNameParts)) {
            Redis::expire('videoIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
            $videoIds = json_decode($videoIds, TRUE);
        } else {
            $videoIds = $videos
                ->pluck('videos.id')
                ->toArray();

            Redis::setex('videoIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($videoIds));
        }

        if (!empty($videoIds)) {
            if ($videoData['data'] = Redis::get('videoDataData' . $cachedVarNameParts)) {
                Redis::expire('videoDataData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $videoData['data'] = json_decode($videoData['data'], TRUE);
            } else {
                $videoData['data'] = new Videos();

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

        if ($videoData = Redis::get('videoData' . $cachedVarNameParts)) {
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
                                if (preg_match('%/\d+_\d+x\d+\.%su', $thumbnail) && strpos($thumbnail, '440x246') === FALSE)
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

            $videoData['data'][$key]['likes'] = viewsFormat((int)$videoData['data'][$key]['likes']);
            $videoData['data'][$key]['views'] = viewsFormat((int)$videoData['data'][$key]['views']);
            $videoData['data'][$key]['favorites'] = viewsFormat((int)$videoData['data'][$key]['favorites']);
            $videoData['data'][$key]['followers'] = viewsFormat((int)$videoData['data'][$key]['followers']);
        }

        $type = 'tags';

        $storageURLPath = Storage::disk('public')->url('');
        $filter = '';

        if (!is_null($request->filter))
           $filter = $request->filter;

        $nodeType = NULL;

        if ($request->has('nodetype'))
            $nodeType = $request->nodetype;

        if (strpos(URL::current(), 'videos') === FALSE) {
            $cachedVarNameParts .= "_reels";

            $reels = $tag
                ->reels()
                ->where('public', '=', 1);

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

            $reelData['current_page'] = 1;

            if ($request->has('page'))
                $reelData['current_page'] = $request->page;

            $reelData['path'] = URL::current();

            if (!empty ($preferences['categories'])) {
               $reels = $reels
                   ->leftJoin('category_reels', 'category_reels.reel_id', '=', 'reels.id')
                   ->orderByRaw('FIELD(`category_id`, ' . implode(', ', $preferences['categories']) . ') DESC');
            }

            if (!empty ($preferences['tags'])) {
               $reels = $reels
                   ->orderByRaw('FIELD(`tag_id`, ' . implode(', ', $preferences['tags']) . ') DESC');
            }

            if (!empty ($preferences['categories']) || !empty ($preferences['tags'])) {
                $reels = $reels
                    ->distinct();
            }

            if ($reelData['total'] = Redis::get('reelDataTotal' . $cachedVarNameParts)) {
                Redis::expire('reelDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
            } else {
                $reelData['total'] = $reels
                    ->count('reels.id');

                Redis::setex('reelDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'), $reelData['total']);
            }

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

            if ($reelIds = Redis::get('reelIds' . $cachedVarNameParts)) {
                Redis::expire('reelIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $reelIds = json_decode($reelIds, TRUE);
            } else {
                $reelIds = $reels
                    ->pluck('reels.id')
                    ->toArray();

                Redis::setex('reelIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($reelIds));
            }

            if (!empty($reelIds)) {
                if ($reelData['data'] = Redis::get('reelDataData' . $cachedVarNameParts)) {
                    Redis::expire('reelDataData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                    $reelData['data'] = json_decode($reelData['data'], TRUE);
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

            if ($reelData = Redis::get('reelData' . $cachedVarNameParts)) {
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

            $reelsFavoritesData = ReelsFavorites::whereIn('reel_id', $extraTablesReelIds)
                ->groupBy('reel_id')
                ->get(['reel_id', DB::raw('count(distinct `user_id`) as `favorites`')])
                ->toArray();

            foreach ($reelsFavoritesData as $reelFavoritesDatum) {
                $key = $reelFavoritesDatum['reel_id'];
                unset($reelFavoritesDatum['reel_id']);
                $reelFavoritesDataRelated[$key] = $reelFavoritesDatum;
            }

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

            $reelsFollowersData = Followers::whereIn('user_id', $extraTablesUserIds)
                ->groupBy('user_id')
                ->get(['user_id', DB::raw('count(distinct `follower_id`) as `followers`')])
                ->toArray();

            foreach ($reelsFollowersData as $reelFollowersDatum) {
                $key = $reelFollowersDatum['user_id'];
                unset($reelFollowersDatum['user_id']);
                $reelFollowersDataRelated[$key] = $reelFollowersDatum;
            }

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

        $tag = $tag
          ->toArray();

        if (strpos(URL::current(), '/videos') !== FALSE) {
            $view = 'videos_page.videos';
            $categoriesList = categoriesList($request, $id, $type, 0, FALSE, 'videos_number', FALSE);
        } else {
            $view = 'videos_page.all';
            $categoriesList = categoriesList($request, $id, $type, 0, FALSE, DB::raw('`videos_number` + `reels_number`'), FALSE);
        }

        $viewData = compact('id', 'type', 'categoriesList', 'tag', 'pageTitle', 'pageDescription', 'pageKeywords', 'pageCanonical', 'filter', 'videos', 'videoData', 'reels', 'reelData', 'storageURLPath', 'nodeType', 'preferences', 'user', 'user_id');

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

    public function reels ($tag, Request $request) {
        $tagArray = preg_split('/-(?=\d+$)/iu', $tag, -1, PREG_SPLIT_NO_EMPTY);

        if (!array_key_exists(1, $tagArray) || (array_key_exists(1, $tagArray) && !preg_match(Pattern::POSITIVE_NUMBER, $tagArray[1])))
            abort(404);

        $id = $tagArray[1];
        $route = Route::current()->parametersWithoutNulls();

        $orderBy = 'created_at';

        if ($request->has('orderby')) {
            $orderBy = $request->orderby;
        }

        $reelData = [];
        $reelData['per_page'] = setting('site.videos_per_reels_page');

        $reelData['current_page'] = 1;

        if ($request->has('page'))
            $reelData['current_page'] = $request->page;

        $reelData['path'] = URL::current();

        $tag = Tags::where([
            'tag' => trim($tagArray[0]),
            'hidden' => 0,
            'id' => $id
        ])
            ->first(['id', 'tag']);

        if (!($tag instanceof Tags))
            abort(404);

        $cachedVarNameParts = 'tag_' . $tagArray[0] . '_' . $id . '_' . $reelData['current_page'] . '_' . $orderBy;

        $pageTitle = str_replace('-', ' ', ucfirst($tag['tag'])) . ' - ' . setting('site.title');
        $pageDescription = str_replace('-', ' ', ucfirst($tag['tag'])) . ' ' . setting('site.description');
        $pageKeywords = str_replace('-', ' ', ucfirst($tag['tag'])) . ', ' . setting('site.keywords');
        $pageCanonical = '/tags/' . trim($tag);

        $user = $request->user();
        $user_id = $user ? $user->id : NULL;

        SetRoles::SetRolesSessionRedis();

        $roles = Session::get('roles');

        $preferences = GetUserPreferences::CategoriesTagsSetInRedis($user_id, $request);

        $reels = $tag
            ->reels()
            ->where('reels.public', '=', 1);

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

        if (!empty ($preferences['categories'])) {
            $reels = $reels
                ->leftJoin('category_reels', 'category_reels.reel_id', '=', 'reels.id')
                ->orderByRaw('FIELD(`category_id`, ' . implode(', ', $preferences['categories']) . ') DESC');

            $cachedVarNameParts .= '_' . implode(', ', $preferences['categories']);
        }

        if (!empty ($preferences['tags'])) {
            $reels = $reels
                ->orderByRaw('FIELD(`tag_id`, ' . implode(', ', $preferences['tags']) . ') DESC');

            $cachedVarNameParts .= '_' . implode(', ', $preferences['tags']);
        }

        if (!empty ($preferences['categories']) || !empty ($preferences['tags'])) {
            $reels = $reels
                ->distinct();

            $cachedVarNameParts .= '_distinct';
        }

        if ($reelData['total'] = Redis::get('reelDataTotal' . $cachedVarNameParts)) {
            Redis::expire('reelDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
        } else {
            $reelData['total'] = $reels
                ->count('reels.id');

            Redis::setex('reelDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'), $reelData['total']);
        }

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

        if ($reelIds = Redis::get('reelIds' . $cachedVarNameParts)) {
            Redis::expire('reelIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
            $reelIds = json_decode($reelIds, TRUE);
        } else {
            $reelIds = $reels
                ->pluck('reels.id')
                ->toArray();

            Redis::setex('reelIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($reelIds));
        }

        if (!empty($reelIds)) {
            if ($reelData['data'] = Redis::get('reelDataData' . $cachedVarNameParts)) {
                Redis::expire('reelDataData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $reelData['data'] = json_decode($reelData['data'], TRUE);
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
        
        if ($reelData = Redis::get('reelData' . $cachedVarNameParts)) {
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

        $reelsFavoritesData = ReelsFavorites::whereIn('reel_id', $extraTablesReelIds)
            ->groupBy('reel_id')
            ->get(['reel_id', DB::raw('count(distinct `user_id`) as `favorites`')])
            ->toArray();

        foreach ($reelsFavoritesData as $reelFavoritesDatum) {
            $key = $reelFavoritesDatum['reel_id'];
            unset($reelFavoritesDatum['reel_id']);
            $reelFavoritesDataRelated[$key] = $reelFavoritesDatum;
        }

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

        $reelsFollowersData = Followers::whereIn('user_id', $extraTablesUserIds)
            ->groupBy('user_id')
            ->get(['user_id', DB::raw('count(distinct `follower_id`) as `followers`')])
            ->toArray();

        foreach ($reelsFollowersData as $reelFollowersDatum) {
            $key = $reelFollowersDatum['user_id'];
            unset($reelFollowersDatum['user_id']);
            $reelFollowersDataRelated[$key] = $reelFollowersDatum;
        }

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

        $type = 'tags';
        
        $storageURLPath = Storage::disk('public')->url('');
        $filter = '';
        
        if ($request->has('filter'))
            $filter = $request->filter;
        
        $nodeType = NULL;
        
        if ($request->has('nodetype'))
            $nodeType = $request->nodetype;
        
        $tag = $tag
            ->toArray();

        $categoriesList = categoriesList($request, $id, $type, 0, FALSE, 'reels_number', FALSE);

        $viewData = compact('id', 'type', 'categoriesList', 'tag', 'pageTitle', 'pageDescription', 'pageKeywords', 'pageCanonical', 'filter', 'reels', 'reelData', 'storageURLPath', 'nodeType', 'preferences', 'user', 'user_id');

        if ($request->input('orderby') === 'views')
            $viewData['isPopular'] = 'Popular';
        
        if (!is_null($nodeType)) {
            $output = [];
            $output['html'] = view('videos_page.reels', $viewData)->render();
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
            return view('videos_page.reels', $viewData);
        }
    }

    public function JSONTagsList (Request $request) {
        $tagData = [];
        $tagData['per_page'] = setting('site.upload_form_items_per_scroll');

        $tagData['current_page'] = 1;

        if ($request->has('page'))
            $tagData['current_page'] = $request->page;

        $tagData['path'] = URL::current();

        $tags = Tags::where('hidden', '=', 0);

        $cachedVarNameParts = 'json_tags';

        if ($request->has('tags') && strlen($request->tag) > 2) {
            $tags = $tags
                ->where('tag', 'LIKE', "{$request->tag}%");

            $cachedVarNameParts .= '_' . $request->tag;
        }
        
        if($tagData['total'] = Redis::get('tagDataTotal' . $cachedVarNameParts)) {
            Redis::expire('tagDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
        } else {
            $tagData['total'] = $tags
                ->count();

            Redis::setex('tagDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'), $tagData['total']);
        }

        if($tagsResult = Redis::get($cachedVarNameParts)) {
            Redis::expire($cachedVarNameParts, setting('site.redis_cache_ttl'));
        } else {
            $tags = $tags
                ->orderBy('tag', 'ASC')
                ->offset(($tagData['current_page'] - 1) * $tagData['per_page'])
                ->limit($tagData['per_page'])
                ->get(['tag', 'slug']);

            $tagData['data'] = $tags
                ->toArray();

            /*foreach ($tagData['data'] as $key => $value) {
                if ($value['seo_slug']) {
                    $tagData['data'][$key]['slug'] = $value['seo_slug'];
                }

                unset($tagData['data'][$key]['seo_slug']);
            }*/

            $tagsResult = new LengthAwarePaginator($tagData['data'], $tagData['total'], $tagData['per_page'], $tagData['current_page'], ['path' => $tagData['path']]);

            $tagsResult = $tagsResult
                ->toJson();

            Redis::setex($cachedVarNameParts, setting('site.redis_cache_ttl'), $tagsResult);
        }

        return $tagsResult;
    }

    public function getAll (Request $request) {
        $start = $request->start;
        $filter = $request->filter;
        $pageTitle = 'Tags list';

        $popularTags = [];

        $alphabet = [0 => '#'];

        foreach (range('a', 'z') as $letter)
            $alphabet[$letter] = strtoupper($letter);

        if (is_null($start) || (!is_null($start) && preg_match('#^[0a-z]$#', $start))) {
            if ($popularTags = Redis::get('popularTags')) {
                Redis::expire('popularTags', setting('site.redis_cache_ttl'));
                $popularTags = json_decode($popularTags, TRUE);
            } else {
                $popularTags = Tags::where('hidden', '=', 0)
                    ->where(function ($query) {
                        $query->where('videos_number', '>', 0)
                              ->orWhere('reels_number', '>', 0);
                    })
                    ->orderBy('videos_number', 'desc')
                    ->limit(18)
                    ->get(['id', 'tag', 'slug'])
                    ->toArray();

                $idsForPreviews = $previews = $realPreviews = [];

                foreach($popularTags as $tag)
                    $idsForPreviews[] = $tag['id'];

                $realPreviews = DB::select(DB::raw('
                    WITH base AS (
                       SELECT *
                       FROM tag_videos
                       WHERE tag_id IN (' . implode(',', $idsForPreviews) . ')
                    ),
                    freq AS (
                        SELECT tag_id, video_id
                        FROM base
                        GROUP BY video_id
                    ),
                    cfreq AS (
                        SELECT tag_id AS tags_id, MAX(video_id) AS videos_id
                        FROM freq
                        GROUP BY tag_id
                    )
                    SELECT videos.preview, f.videos_id, f.tags_id
                    FROM cfreq f
                    LEFT JOIN videos ON videos.id = f.videos_id
                    WHERE videos.public = 1
               '));
                $realPreviews = array_map(function ($item) {
                    return (array)$item;
                }, $realPreviews);

                foreach ($realPreviews as &$preview) {
                    $previewsPath = pathinfo($preview['preview'], PATHINFO_DIRNAME);
                    $previewsPath = $previewsPath . DIRECTORY_SEPARATOR . 'thumbs';

                    $thumbnails = [];

                    if (Storage::disk('public')->exists($previewsPath)) {
                        $thumbnails = Storage::disk('public')->files($previewsPath);

                        foreach ($thumbnails as $num => $thumbnail) {
                            if (strpos($thumbnail, '255x145') === false && preg_match('%/\d+_\d+x\d+\.%su', $thumbnail))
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

                        if (!empty($thumbnails)) {
                            sort($thumbnails, SORT_NATURAL);
                            $preview['preview'] = $thumbnails[array_rand($thumbnails)];
                        }
                    }
                }
                unset($preview);

                foreach ($realPreviews as $preview) {
                    $key = array_search($preview['tags_id'], $idsForPreviews);

                    if (!empty($preview['preview']))
                        $popularTags[$key]['preview'] = Storage::disk('public')->url($preview['preview']);
                }

                Redis::setex('popularTags', setting('site.redis_cache_ttl'), json_encode($popularTags));
            }

            $allTagsData = $tagData = [];

            if (is_null($start)) {
                if ($allTagsData = Redis::get('allTagsData')) {
                    Redis::expire('allTagsData', setting('site.redis_cache_ttl'));
                    $allTagsData = json_decode($allTagsData, TRUE);
                } else {
                    $tagData = Tags::where('hidden', '=', 0)
                        ->where(function ($query) {
                            $query->where('videos_number', '>', 0)
                                  ->orWhere('reels_number', '>', 0);
                        })
                        ->select(['id', 'tag', 'slug', DB::raw('\'tags\' AS type')])
                        ->where('tag', 'REGEXP', '^[^a-z]')
                        ->orderBy('tag', 'ASC')
                        ->take(24)
                        ->get()
                        ->toArray();

                    $allTagsData[0] = $tagData;

                    foreach (range('a', 'z') as $letter) {
                        $tagData = [];

                        $tagData = Tags::where('hidden', '=', 0)
                            ->where(function ($query) {
                                $query->where('videos_number', '>', 0)
                                    ->orWhere('reels_number', '>', 0);
                            })
                            ->where('tag', 'LIKE', "{$letter}%")
                            ->select(['id', 'tag', 'slug', DB::raw('\'tags\' AS type')])
                            ->orderBy('tag', 'ASC')
                            ->take(24)
                            ->get()
                            ->toArray();

                        $allTagsData[$letter] = $tagData;
                    }

                    Redis::setex('allTagsData', setting('site.redis_cache_ttl'), json_encode($allTagsData));
                }
            } else {
                $pageTitle .= ' starting with ' . ($start === '0' ? '#' : strtoupper($start));

                if ($allTagsData[$start] = Redis::get('allTagsData_' . $start)) {
                    Redis::expire('allTagsData_' . $start, setting('site.redis_cache_ttl'));
                    $allTagsData[$start] = json_decode($allTagsData[$start], TRUE);
                } else {
                    $tagData = Tags::where('hidden', '=', 0)
                        ->where(function ($query) {
                            $query->where('videos_number', '>', 0)
                                  ->orWhere('reels_number', '>', 0);
                        })
                        ->select(['id', 'tag', 'slug', DB::raw('\'tags\' AS type')]);

                    if ($start === '0') {
                        $tagData = $tagData
                            ->where('tag', 'REGEXP', '^[^a-z]');
                    } else {
                        $tagData = $tagData
                            ->where('tag', 'LIKE', "{$start}%");
                    }

                    $tagData = $tagData
                        ->orderBy('tag', 'ASC')
                        ->get()
                        ->toArray();

                    $allTagsData[$start] = $tagData;

                    Redis::setex('allTagsData_' . $start, setting('site.redis_cache_ttl'), json_encode($allTagsData[$start]));
                }
            }

            //$categoriesList = categoriesList($request);
            $pageTitle .= ' - ' . setting('site.title');

            $viewData = compact('start', 'alphabet', 'allTagsData', /*'categoriesList',*/ 'pageTitle', 'filter', 'popularTags');

            return view('tags.all', $viewData);
        } else {
            return redirect('/tags/show', 301);
        }
    }

}
