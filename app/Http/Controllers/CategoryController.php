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
use App\Models\Videos;
use App\Models\VideosFavorites;
use App\Models\VideosLikes;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use TCG\Voyager\Models\Role;
use App\Constants\RegExpPattern as Pattern;
use App\Actions\Users\SetRoles;
use App\Actions\Categories as ActionsCategories;
use App\Actions\Users\GetUserPreferences;

class CategoryController extends Controller
{
    public function index ($slug, Request $request) {
        $slugArray = preg_split('/-(?=\d+$)/iu', $slug, -1, PREG_SPLIT_NO_EMPTY);

        if (!array_key_exists(1, $slugArray) || (array_key_exists(1, $slugArray) && !preg_match(Pattern::POSITIVE_NUMBER, $slugArray[1]))) {
           $idBySeoSlug = Categories::where([
               'seo_slug' => trim($slug)
           ])
               ->pluck('id')
               ->toArray();

           if (!array_key_exists(0, $idBySeoSlug))
               abort(404);

           $id = $idBySeoSlug[0];
        } else {
           $id = $slugArray[1];
        }

        if ($id != (int)$id)
           abort(404);

        $route = Route::current()->parametersWithoutNulls();

        $orderBy = 'created_at';

        SetRoles::SetRolesSessionRedis();

        $roles = Session::get('roles');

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

        $preferences = GetUserPreferences::CategoriesTagsSetInRedis($user_id, $request);

        if ($request->has('orderby')) {
            $orderBy = $request->orderby;
        }

        $category = Categories::where([
            'id' => $id,
            'hidden' => 0
        ])
            ->where(function ($query) use ($slugArray, $id) {
                $query
                    ->where(['category_slug' => $slugArray[0] . '-' . $id])
                    ->orWhere(['seo_slug' => $slugArray[0]]);
            })
            ->first(['id', 'meta_title', 'meta_description', 'meta_keywords']);

        if (!($category instanceof Categories)) {
            abort(404);
        }

        $cachedVarNameParts = 'category_' . $slugArray[0] . '_' . $id . '_' . $videoData['current_page'] . '_' . $orderBy;

        if (strpos(URL::current(), '/videos') !== FALSE) {
            $cachedVarNameParts .= "_videos";
        } else {
            $cachedVarNameParts .= "_all";
        }

        if ($categoryData = Redis::get($cachedVarNameParts)) {
            Redis::expire(json_decode($cachedVarNameParts, true), setting('site.redis_cache_ttl'));
            $categoryData = json_decode($categoryData, TRUE);
        } else {
            $categoryData = $category
                ->toArray();

            $categoryData['headers'] = $category
                ->headers()
                ->where(['hidden' => 0])
                ->orderBy('sort_order', 'asc')
                ->get(['level', 'header', 'seo_text'])
                ->toArray();

            Redis::setex($cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($categoryData));
        }

        $videos = $category
            ->videos()
            ->where('public', '=', 1);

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
            if (!$request->has('created_at') && !$request->has('resolution') && !$request->has('duration')) {
                $videoData['total'] = Categories::where([
                        'id' => $id,
                        'hidden' => 0
                    ])
                    ->value('videos_number');
            } else {
                $videoData['total'] = $videos
                    ->count('videos.id');
            }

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

        $pageTitle = $categoryData['meta_title'] . ' - ' . setting('site.title');
        $pageDescription = $categoryData['meta_description'] . ' ' . setting('site.description');
        $pageKeywords = $categoryData['meta_keywords'] . ', ' . setting('site.keywords');
        $pageCanonical = '/categories/' . trim($slug);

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

        $type = 'categories';

        $storageURLPath = Storage::disk('public')->url('');
        $filter = '';

        if ($request->has('filter'))
           $filter = $request->filter;

        $nodeType = NULL;

        if ($request->has('nodetype'))
          $nodeType = $request->nodetype;

        if (strpos(URL::current(), 'videos') === FALSE) {
            $cachedVarNameParts .= "_reels";

           $reels = $category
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

        if (strpos(URL::current(), '/videos') !== FALSE) {
           $view = 'videos_page.videos';
           $categoriesList = categoriesList($request, $id, $type, 0, FALSE, 'videos_number', FALSE);
        } else {
           $view = 'videos_page.all';
           $categoriesList = categoriesList($request, $id, $type, 0, FALSE, DB::raw('`videos_number` + `reels_number`'), FALSE);
        }

        $viewData = compact('id', 'type', 'categoriesList', 'categoryData', 'pageTitle', 'pageDescription', 'pageKeywords', 'pageCanonical', 'filter', 'videos', 'videoData', 'reels', 'reelData', 'storageURLPath', 'id', 'nodeType', 'preferences', 'user', 'user_id');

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

   public function reels ($slug, Request $request) {
       // https://mars.loc/categories/cumshot-26/reels/year:
       // $slug = cumshot-26 from Categories.category_slug
       // or
       // https://mars.loc/categories/gay-33/reels
       // $slug = cumshot-26 from Categories.seo_slug
       // What is correct?
       $slugArray = preg_split('/-(?=\d+$)/iu', $slug, -1, PREG_SPLIT_NO_EMPTY);

       if (!array_key_exists(1, $slugArray) || (array_key_exists(1, $slugArray) && !preg_match(Pattern::POSITIVE_NUMBER, $slugArray[1]))) {
           $idBySeoSlug = Categories::where([
               'seo_slug' => trim($slug)
           ])
               ->pluck('id')
               ->toArray();

           $id = $idBySeoSlug[0];
       } else {
           $id = $slugArray[1];
       }

       if ($id != (int)$id)
           abort(404);

       $route = Route::current()->parametersWithoutNulls();

        $orderBy = 'created_at';

       $reelData = [];
       $reelData['per_page'] = setting('site.videos_per_reels_page');
       $reelData['path'] = URL::current();
       $reelData['current_page'] = 1;

       if ($request->has('page'))
           $reelData['current_page'] = $request->page;

     if ($request->has('orderby')) {
       $orderBy = $request->orderby;
     }

       $category = Categories::where([
           'id' => $id,
           'hidden' => 0
       ])
           ->where(function ($query) use ($slugArray, $id) {
               $query
                   ->where(['category_slug' => $slugArray[0] . '-' . $id])
                   ->orWhere(['seo_slug' => $slugArray[0]]);
           })
           ->first(['id', 'meta_title', 'meta_description', 'meta_keywords']);

       if (!($category instanceof Categories)) {
           abort(404);
       }

       $cachedVarNameParts = 'category_' . $slugArray[0] . '_' . $id . '_' . $orderBy . '_reels_' . $reelData['current_page'];

       if ($categoryData = Redis::get($cachedVarNameParts)) {
           Redis::expire(json_decode($cachedVarNameParts, true), setting('site.redis_cache_ttl'));
           $categoryData = json_decode($categoryData, TRUE);
       } else {
           $categoryData = $category
               ->toArray();

           $categoryData['headers'] = $category
               ->headers()
               ->where(['hidden' => 0])
               ->orderBy('sort_order', 'asc')
               ->get(['level', 'header', 'seo_text'])
               ->toArray();

           Redis::setex($cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($categoryData));
       }

       $pageTitle = $categoryData['meta_title'] . ' - ' . setting('site.title');
       $pageDescription = $categoryData['meta_description'] . ' ' . setting('site.description');
       $pageKeywords = $categoryData['meta_keywords'] . ', ' . setting('site.keywords');
       $pageCanonical = '/categories/' . trim($slug);

       $user = $request->user();
       $user_id = $user ? $user->id : NULL;

       SetRoles::SetRolesSessionRedis();

       $roles = Session::get('roles');

       $preferences = GetUserPreferences::CategoriesTagsSetInRedis($user_id, $request);

       $reels = $category
           ->reels()
           ->where('public', '=', 1);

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
               ->orderByRaw('FIELD(`category_id`, ' . implode(', ', $preferences['categories']) . ') DESC');

           $cachedVarNameParts .= '_' . implode(', ', $preferences['categories']);
       }

       if (!empty ($preferences['tags'])) {
           $reels = $reels
               ->leftJoin('tag_reels', 'tag_reels.reel_id', '=', 'reels.id')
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

       $type = 'categories';

       $storageURLPath = Storage::disk('public')->url('');
       $filter = '';

       if ($request->has('filter'))
           $filter = $request->filter;

       $nodeType = NULL;

       if ($request->has('nodetype'))
          $nodeType = $request->nodetype;

       $categoriesList = categoriesList($request, $id, $type, 0, FALSE, 'reels_number', FALSE);

       $viewData = compact('id', 'type', 'categoryData', 'categoriesList', 'pageTitle', 'pageDescription', 'pageKeywords', 'pageCanonical', 'filter', 'reels', 'reelData', 'storageURLPath', 'id', 'nodeType', 'preferences', 'user', 'user_id');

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

   public function getAll (Request $request) {
       $allCategoriesData = $categoryData = $tagData = [];
       $start = $request->start;
       $filter = $request->filter;
       $pageTitle = 'Categories list';

       $popularCats = [];

       $alphabet = [0 => '#'];

       foreach (range('a', 'z') as $letter)
           $alphabet[$letter] = strtoupper($letter);

       if (is_null($start) || (!is_null($start) && preg_match('#^[0a-z]$#', $start))) {
           if ($popularCats = Redis::get('popularCats')) {
               Redis::expire('popularCats', setting('site.redis_cache_ttl'));
               $popularCats = json_decode($popularCats, TRUE);
           } else {
               $popularCats = Categories::where('hidden', '=', 0)
                   ->orderBy('videos_number', 'desc')
                   ->limit(18)
                   ->get(['id', 'category_name', 'category_slug', 'seo_slug'])
                   ->toArray();

               foreach ($popularCats as $key => $value) {
                   if ($value['seo_slug']) {
                       $popularCats[$key]['category_slug'] = $value['seo_slug'];
                   }

                   unset($popularCats[$key]['seo_slug']);
               }

               $idsForPreviews = $previews = $realPreviews = [];

               foreach($popularCats as $cat)
                   $idsForPreviews[] = $cat['id'];

               $realPreviews = ActionsCategories\Previews::GetRealPreviews($idsForPreviews);

               foreach ($realPreviews as $preview) {
                   $key = array_search($preview['categories_id'], $idsForPreviews);

                   if (!empty($preview['preview']))
                       $popularCats[$key]['preview'] = Storage::disk('public')->url($preview['preview']);
               }

               Redis::setex('popularCats', setting('site.redis_cache_ttl'), json_encode($popularCats));
           }

           $allCategoriesData = [];

         if (is_null($start)) {
             if ($allCategoriesData = Redis::get('allCategoriesData')) {
                 Redis::expire('allCategoriesData', setting('site.redis_cache_ttl'));
                 $allCategoriesData = json_decode($allCategoriesData, TRUE);
             } else {
                 $categoryData = Categories::where('hidden', '=', 0)
                     ->select(['id', 'category_name', 'category_slug', 'seo_slug', DB::raw('\'categories\' AS type')])
                     ->orderBy('category_name', 'ASC')
                     ->get()
                     ->toArray();

                 foreach ($categoryData as $key => $value) {
                     if ($value['seo_slug']) {
                         $categoryData[$key]['category_slug'] = $value['seo_slug'];
                     }

                     unset($categoryData[$key]['seo_slug']);
                 }
                 unset($key, $value);

                 $arEngAlphabet = range('a', 'z');
                 $arKeyEngAlphabet = array_fill_keys(range('a', 'z'), []);
                 $allCategoriesData[0] = [];
                 $allCategoriesData = array_merge($allCategoriesData, $arKeyEngAlphabet);
                 foreach ($categoryData as $key => $value) {
                     $categoryNameFirstLetter = mb_strtolower(mb_substr($value['category_name'], 0, 1));
                     if(!in_array($categoryNameFirstLetter, $arEngAlphabet)) {
                         $allCategoriesData[0][] = $value;
                     } else {
                         $allCategoriesData[$categoryNameFirstLetter][] = $value;
                     }
                 }
                 unset($key, $value);

                 foreach ($allCategoriesData as &$value) {
                     if(count($value) > 24)
                         $value = array_slice($value, 0, 24);
                 }
                 unset($value);

                 Redis::setex('allCategoriesData', setting('site.redis_cache_ttl'), json_encode($allCategoriesData));
             }
           } else {
               $pageTitle .= ' starting with ' . ($start === '0' ? '#' : strtoupper($start));

             if ($allCategoriesData[$start] = Redis::get('allCategoriesData_' . $start)) {
                 Redis::expire('allCategoriesData_' . $start, setting('site.redis_cache_ttl'));
                 $allCategoriesData[$start] = json_decode($allCategoriesData[$start], TRUE);
             } else {
                 $categoryData = Categories::where('hidden', '=', 0)
                     ->select(['id', 'category_name', 'category_slug', 'seo_slug', DB::raw('\'categories\' AS type')]);

                 if ($start === '0') {
                     $categoryData = $categoryData
                         ->where('category_name', 'REGEXP', '^[^a-z]');
                 } else {
                     $categoryData = $categoryData
                         ->where('category_name', 'LIKE', "{$start}%");
                 }

                 $categoryData = $categoryData
                     ->orderBy('category_name', 'ASC')
                     ->get()
                     ->toArray();

                 foreach ($categoryData as $key => $value) {
                     if ($value['seo_slug']) {
                         $categoryData[$key]['category_slug'] = $value['seo_slug'];
                     }

                     unset($categoryData[$key]['seo_slug']);
                 }

                 /*$tagData = Tags::where('hidden', '=', 0)
                     ->select(['id', DB::raw('tag AS category_name'), DB::raw('slug AS category_slug'), DB::raw('\'tags\' AS type')]);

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

                 $categoryData = array_merge($categoryData, $tagData);*/
                 $allCategoriesData[$start] = $categoryData;

                 Redis::setex('allCategoriesData_' . $start, setting('site.redis_cache_ttl'), json_encode($allCategoriesData[$start]));
             }
           }

           //$categoriesList = categoriesList($request);
           $pageTitle .= ' - ' . setting('site.title');

           $viewData = compact('start', 'alphabet', 'allCategoriesData', /*'categoriesList',*/ 'pageTitle', 'filter', 'popularCats');

           return view('categories.all', $viewData);
       } else {
           return redirect('/categories/show', 301);
       }
   }

   public function getList (Request $request, $id = 0, $type = '') {
       $categoriesList = categoriesList($request, $id, $type);

       $filter = $request->filter;
       $initiator = $request->initiator;

       switch ($initiator) {
           case 'catTagsListFilter':
               if ($request->withInputs == 0) {
                   $view = 'layouts.cattags';
                   $viewData = compact('categoriesList', 'filter');
               } else {
                   $view = 'layouts.cattagsctrl';
                   $videosCount = getVideosTotal();

                   if ($request->has('id'))
                      $id = (int)$request->id;

                   if ($request->has('type'))
                      $type = $request->type;

                   $viewData = compact('id', 'type', 'categoriesList', 'videosCount', 'filter');
               }

               break;
           case 'allCatTagsListFilter':
               $view = 'layouts.cattagsall';
               $viewData = compact('categoriesList', 'filter');
               break;
       }

       return view($view, $viewData);
   }

   public function JSONCategoriesList (Request $request) {
       $categoryData = [];
       $categoryData['per_page'] = setting('site.upload_form_items_per_scroll');

       $categoryData['current_page'] = 1;

       if ($request->has('page'))
           $categoryData['current_page'] = $request->page;

       $categoryData['path'] = URL::current();

       $categories = Categories::where('hidden', '=', 0);

       $cachedVarNameParts = 'json_categories';
       
       if ($request->has('category') && strlen($request->category) > 2) {
           $categories = $categories
               ->where('category_name', 'LIKE', "{$request->category}%");

           $cachedVarNameParts .= '_' . $request->category;
       }

       if($categoryData['total'] = Redis::get('categoryDataTotal' . $cachedVarNameParts)) {
           Redis::expire('categoryDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
       } else {
           $categoryData['total'] = $categories
               ->count();

           Redis::setex('categoryDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'), $categoryData['total']);
       }

       if($categoriesResult = Redis::get($cachedVarNameParts)) {
           Redis::expire($cachedVarNameParts, setting('site.redis_cache_ttl'));
       } else {
           $categories = $categories
               ->orderBy('category_name', 'ASC')
               ->offset(($categoryData['current_page'] - 1) * $categoryData['per_page'])
               ->limit($categoryData['per_page'])
               ->get(['category_name', 'category_slug', 'seo_slug']);

           $categoryData['data'] = $categories
               ->toArray();

           foreach ($categoryData['data'] as $key => $value) {
               if ($value['seo_slug']) {
                   $categoryData['data'][$key]['category_slug'] = $value['seo_slug'];
               }

               unset($categoryData['data'][$key]['seo_slug']);
           }

           $categoriesResult = new LengthAwarePaginator($categoryData['data'], $categoryData['total'], $categoryData['per_page'], $categoryData['current_page'], ['path' => $categoryData['path']]);

           $categoriesResult = $categoriesResult
               ->toJson();

           Redis::setex($cachedVarNameParts, setting('site.redis_cache_ttl'), $categoriesResult);
       }

       return $categoriesResult;
   }
}
