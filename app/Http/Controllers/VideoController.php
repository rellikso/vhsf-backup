<?php

namespace App\Http\Controllers;

use App\Actions\Sql\PrepareSql;
use App\Classes\ShellCommand;
use App\Http\Controllers\Controller;
use App\Models\Categories;
use App\Models\CategoryReel;
use App\Models\CategoryUser;
use App\Models\Comments;
use App\Models\Durations;
use App\Models\Followers;
use App\Models\Reels;
use App\Models\ReelsComments;
use App\Models\ReelsFavorites;
use App\Models\ReelsLikes;
use App\Models\SearchQueries;
use App\Models\TagReel;
use App\Models\Tags;
use App\Models\TagUser;
use App\Models\TagVideo;
use App\Models\User;
use App\Models\Videos;
use App\Models\VideosCaptionsClicks;
use App\Models\VideosEnhancedThumbsClicks;
use App\Models\VideosFavorites;
use App\Models\VideosLikes;
use App\Models\VideosTimelineClicks;
use FFMpeg\Coordinate\TimeCode;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Intervention\Image\Constraint;
use Intervention\Image\Facades\Image;
use ProtoneMedia\LaravelFFMpeg\Support\FFMpeg;
use TCG\Voyager\Models\Role;
use App\Constants\RegExpPattern as Pattern;
use App\Constants\RoutePath;
use App\Actions\Users\SetRoles;
use App\Actions\Users\GetUserPreferences;

class VideoController extends Controller
{
    private function closestNum($num, $resolutions) {
        $res = false;
        sort($resolutions);
        $less = array_filter($resolutions, function($a) use ($num){return $a <= $num;});
        $greater = array_filter($resolutions, function($a) use ($num){return $a > $num;});
        $min = end($less);
        $max = reset($greater);
        $avg = (($min + $max) / 2);

        if ($min && $max){
            if ($num == $min) {
                $res = $min;
            } else {
                $res = $num == $avg ? $max : ($num > $avg ? $max : $min);
            }
        } else {
            $res = ($min ? $min : $max);
        }

        return $res;
    }

    private function closestTime($array, $date)
    {
        $interval = [];

        foreach ($array as $day)
            $interval[] = abs(strtotime($date) - strtotime($day));

        asort($interval);
        $closest = key($interval);

        return $array[$closest];
    }

    public function index ($slug, Request $request) {
        $slugArray = preg_split('/-(?=\d+$)/iu', $slug, -1, PREG_SPLIT_NO_EMPTY);

        if (!array_key_exists(1, $slugArray) || (array_key_exists(1, $slugArray) && !preg_match(Pattern::POSITIVE_NUMBER, $slugArray[1])))
            abort(404);

        $id = $slugArray[1];

        SetRoles::SetRolesSessionRedis();

        $roles = Session::get('roles');

        $user = $request->user();
        $user_id = $user ? $user->id : NULL;

        $preferences = GetUserPreferences::CategoriesTagsSetInRedis($user_id, $request);

        $video = Videos::where([
            'id' => $id,
            'slug' => trim($slug)
        ]);

        if($videoCheck = Redis::get('videoCheck_' . $id)) {
            Redis::expire('videoCheck_' . $id, setting('site.redis_cache_ttl'));
            $videoCheck = json_decode($videoCheck, TRUE);
        } else {
            $videoCheck = $video
                ->first(['user_id']);

            if (!($videoCheck instanceof Videos))
                abort(404);

            $videoCheck = $videoCheck
                ->toArray();

            Redis::setex('videoCheck_' . $id, setting('site.redis_cache_ttl'), json_encode($videoCheck));
        }

        if ($videoCheck['user_id'] === 0 || $videoCheck['user_id'] !== (int)$user_id) {
            $video = $video
                ->where('public', '=',1);
        }

        $video = $video
            ->first(['videos.id', 'title', 'meta_title', 'meta_description', 'description', 'meta_keywords', 'videos.slug', 'resolution', 'videos.views', 'filter_duration', 'duration', 'playlist', 'poster', 'preview', 'videos.user_id', 'videos.created_at', 'videos.likes_percent']);

        if (!($video instanceof Videos))
            abort(404);

        if (!$request->wantsJson()) {
            $video->views++;
            $video->saveOrFail();
        }

        $storageURLPath = Storage::disk('public')->url('');

        $cachedVarNameParts = 'video_' . $id;

        if($videoData = Redis::get($cachedVarNameParts)) {
            Redis::expire($cachedVarNameParts, setting('site.redis_cache_ttl'));
            $videoData = json_decode($videoData, TRUE);
        } else {
            $videoData = $video
                ->toArray();

            $videoData['poster'] = Storage::disk('public')->url($videoData['poster']);
            $videoData['preview'] = Storage::disk('public')->url($videoData['preview']);

            $videoUserData = User::where('users.id', '=', $videoData['user_id'])
                ->get(['users.id as user_id', 'role_id', 'users.name as user_name', 'slug as user_slug', 'avatar', DB::raw('0 as `creator`'), DB::raw('0 as `external_creator`')])
                ->toArray();

            foreach ($videoUserData as $key => $videoUserDatum) {
                foreach ($roles as $name => $role_id) {
                    if ($role_id === $videoUserDatum['role_id'])
                        $videoUserDatum[$name] = 1;
                }

                unset($videoUserDatum['role_id']);
                $videoUserData[$key] = $videoUserDatum;
            }

            $videoData = array_merge($videoData, $videoUserData[0]);

            $videoCommentsData = Comments::where('video_id', '=', $videoData['id'])
                ->get([DB::raw('count(distinct `id`) as `comments`')])
                ->toArray();

            $videoData = array_merge($videoData, $videoCommentsData[0]);

            $videoData['categories'] = $video
                ->categories()
                ->orderBy('category_name', 'ASC')
                ->get(['categories.id', 'category_name', 'category_slug', 'seo_slug'])
                ->toArray();

            foreach ($videoData['categories'] as $key => $value) {
                if ($value['seo_slug']) {
                    $videoData['categories'][$key]['category_slug'] = $value['seo_slug'];
                }

                unset($videoData['categories'][$key]['seo_slug']);
            }

            $videoData['tags'] = $video
                ->tags()
                ->orderBy('tag', 'ASC')
                ->get(['tags.id', 'tags.slug', 'tag'])
                ->toArray();

            $videoData['pornstars'] = $video
                ->pornstars()
                ->leftJoin('users', 'users.id', '=', 'videos_users.user_id')
                ->orderBy('name', 'ASC')
                ->get(['users.id', 'users.slug', 'name', 'avatar'])
                ->toArray();

            foreach ($videoData['pornstars'] as $user_id => $pornstar)
                $videoData['pornstars'][$user_id]['avatar'] = Storage::disk('public')->url($pornstar['avatar']);

            $videoData['label'] = '';
            $videoData['sourcetype'] = 'application/x-mpegURL';

            $videosPath = pathinfo($videoData['playlist'], PATHINFO_DIRNAME);

            $videoData['sections'] = [];
            $videoData['captions'] = '';

            if (Storage::disk('public')->exists($videosPath . '/vtts/captions.vtt'))
                $videoData['captions'] = Storage::disk('public')->url($videosPath . '/vtts/captions.vtt');

            $videoData['metadata'] = '';

            if (Storage::disk('public')->exists($videosPath . '/vtts/metadata.vtt'))
                $videoData['metadata'] = Storage::disk('public')->url($videosPath . '/vtts/metadata.vtt');

            if (Storage::disk('public')->exists($videosPath . '/vtts/captions.vtt') && Storage::disk('public')->exists($videosPath . '/vtts/metadata.vtt')) {
                $captionsContent = Storage::disk('public')->get($videosPath . '/vtts/captions.vtt');
                $metadataContent = Storage::disk('public')->get($videosPath . '/vtts/metadata.vtt');

                preg_match_all('/(?<=-->)\s*\d{2}:\d{2}:\d{2}\.\d{3}\n[^\n]+/si', $captionsContent, $captionsContentArray, PREG_PATTERN_ORDER);
                $captionsContentArray = $captionsContentArray[0];

                preg_match_all('/(?<=-->)\s*\d{2}:\d{2}:\d{2}\.\d{3}\n[^\n]+/si', $metadataContent, $metadataContentArray, PREG_PATTERN_ORDER);
                $metadataContentArray = $metadataContentArray[0];
                $closestCandidates = [];

                foreach ($metadataContentArray as $key => $value) {
                    $metadataContentArray[$key] = preg_split('/\.\d{3}\n/si', trim($value), -1, PREG_SPLIT_NO_EMPTY);
                    $closestCandidates[$key] = $metadataContentArray[$key][0];
                }

                foreach ($captionsContentArray as $key => $value) {
                    $value = preg_split('/\.\d{3}\n/si', trim($value), -1, PREG_SPLIT_NO_EMPTY);
                    $captionsContentArray[$value[0]] = ['caption' => $value[1]];
                    unset($captionsContentArray[$key]);

                    $closestTime = $this->closestTime($closestCandidates, $value[0]);
                    $closestCandidate = array_search($closestTime, $closestCandidates);
                    $captionsContentArray[$value[0]]['src'] = Storage::disk('public')
                        ->url(preg_replace('#^/storage#u', '', $metadataContentArray[$closestCandidate][1]));
                }

                $videoData['sections'] = $captionsContentArray;
            }

            if (preg_match('/((\.mp4)|(\.mov))$/siUu', $videoData['playlist'])) {
                $videoData['label'] = ' label="' . (int)$videoData['resolution'] . 'P"';
                if (preg_match('/\.mp4$/siUu', $videoData['playlist'])) {
                    $videoData['sourcetype'] = 'video/mp4';
                } else {
                    $videoData['sourcetype'] = 'video/quicktime';
                }

                $videoData['download_src'] = Storage::disk('public')
                    ->url($videoData['playlist']);
            } else {
                preg_match_all('/(?<=iPhone OS )\d+/siu', $request->header('User-Agent'), $iOSVersion, PREG_PATTERN_ORDER);

                if (isset($iOSVersion[0][0]))
                    $iOSVersion = (int)$iOSVersion[0][0];

                $mp4s = [];

                preg_match_all('/^\d.+\./imu', Storage::disk('public')->get($videoData['playlist']), $mp4base, PREG_PATTERN_ORDER);
                $mp4base = $mp4base[0];

                preg_match_all('/(?<=x)\d+/siu', Storage::disk('public')->get($videoData['playlist']), $mp4baseKeys, PREG_PATTERN_ORDER);
                $mp4baseKeys = $mp4baseKeys[0];

                foreach ($mp4base as $key => $mp4) {
                    $mp4s[$mp4baseKeys[$key]] = $videosPath . DIRECTORY_SEPARATOR . $mp4 . 'mp4';
                }

                $resolutions = array_keys($mp4s);
                $midResolution = ceil(array_sum($resolutions) / count($resolutions));
                $downloadKey = $this->closestNum($midResolution, $resolutions);
                $videoData['download_src'] = Storage::disk('public')
                    ->url($mp4s[$downloadKey]);

                if (is_int($iOSVersion) && $iOSVersion >= 15) {
                    $videoData['mp4s'] = $mp4s;
                    $videoData['sourcetype'] = 'video/mp4';
                } else {
                    $videoData['sourcetype'] = 'application/x-mpegURL';
                }
            }


            $videoData['videos'] = Videos::where([
                'public' => 1,
                'user_id' => $videoData['user_id']
            ])
                ->count('id');
            $videoData['avatar'] = Storage::disk('public')->url($videoData['avatar']);

            $now = date_create(date('Y-m-d'));
            $videoData['created_ago'] = createdAtFormat($videoData['created_at'], $now);

            Redis::setex($cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($videoData));
        }

        $videoLikesData = VideosLikes::where('video_id', '=', $videoData['id'])
            ->get([DB::raw('count(distinct `videos_likes`.`user_id`) as `likes`')])
            ->toArray();

        $videoData = array_merge($videoData, $videoLikesData[0]);

        $videoLikedData = VideosLikes::where('video_id', '=', $videoData['id'])
            ->where('user_id', '=', (int)$user_id)
            ->get([DB::raw('count(distinct `video_id`) as `liked`')])
            ->toArray();

        $videoData = array_merge($videoData, $videoLikedData[0]);

        $videoFavoritesData = VideosFavorites::where('video_id', '=', $videoData['id'])
            ->get([DB::raw('count(distinct `user_id`) as `favorites`')])
            ->toArray();

        $videoData = array_merge($videoData, $videoFavoritesData[0]);

        $videoFavoriteData = VideosFavorites::where('video_id', '=', $videoData['id'])
            ->where('user_id', '=', (int)$user_id)
            ->get([DB::raw('count(distinct `video_id`) as `favorite`')])
            ->toArray();

        $videoData = array_merge($videoData, $videoFavoriteData[0]);

        $videoFollowersData = Followers::where('user_id', '=', $videoData['user_id'])
            ->get([DB::raw('count(distinct `follower_id`) as `followers`')])
            ->toArray();

        $videoData = array_merge($videoData, $videoFollowersData[0]);

        $videosFollowingData = Followers::where('user_id', '=', $videoData['user_id'])
            ->where('follower_id', '=', (int)$user_id)
            ->get([DB::raw('count(distinct `follower_id`) as `following`')])
            ->toArray();

        $videoData = array_merge($videoData, $videosFollowingData[0]);

        $videoData['videos'] = viewsFormat((int)$videoData['videos']);
        $videoData['likes_accurately'] = $videoData['likes'];
        $videoData['likes'] = viewsFormat((int)$videoData['likes']);
        $videoData['views_accurately'] = $videoData['views'];
        $videoData['views'] = viewsFormat((int)$videoData['views']);
        $videoData['favorites_accurately'] =$videoData['favorites'];
        $videoData['favorites'] = viewsFormat((int)$videoData['favorites']);
        $videoData['followers'] = viewsFormat((int)$videoData['followers']);

        $tagIds = [];

        foreach ($videoData['tags'] as $tag)
            $tagIds[] = $tag['id'];

        if ($user) {
            if($user->favoriteVideos = Redis::get('userFavoriteVideos_' . $user->id)) {
                Redis::expire('userFavoriteVideos_' . $user->id, setting('site.redis_cache_ttl'));
                $user->favoriteVideos = json_decode($user->favoriteVideos, TRUE);
            } else {
                $user->favoriteVideos = $user
                    ->favoriteVideos()
                    ->count();

                Redis::setex('userFavoriteVideos_' . $user->id, setting('site.redis_cache_ttl'), json_encode($user->favoriteVideos));
            }
        }

        $pageTitle = $videoData['meta_title'] . ' - ' . setting('site.title');
        $pageDescription = $videoData['meta_description'] . ' ' . setting('site.description');
        $pageKeywords = $videoData['meta_keywords'] . ', ' . setting('site.keywords');

        if($videosMaxCandidates = Redis::get('videosMaxCandidates_' . $id)) {
            Redis::expire('videosMaxCandidates_' . $id, setting('site.redis_cache_ttl'));
            $videosMaxCandidates = json_decode($videosMaxCandidates, TRUE);
        } else {
            $videosMaxCandidates = TagVideo::whereIn('tag_id', $tagIds)
                ->where('video_id', '!=', $id)
                ->distinct();

            $videosMaxCandidatesNum = $videosMaxCandidates
                ->count('video_id');

            $pluckField = 'tag_id';

            if ($videosMaxCandidatesNum == 0) {
                $videosMaxCandidates = Videos::where('public', '=', 1)
                    ->where('videos.id', '!=', $id);

                $videosMaxCandidatesNum = $videosMaxCandidates
                    ->count();

                $pluckField = 'id';
            }

            if ($videosMaxCandidatesNum > 0) {
                $videosMaxCandidates = $videosMaxCandidates
                    ->pluck($pluckField)
                    ->toArray();
            }

            shuffle($videosMaxCandidates);
            $videosMaxCandidates = array_slice($videosMaxCandidates, 0, 6);

            Redis::setex('videosMaxCandidates_' . $id, setting('site.redis_cache_ttl'), json_encode($videosMaxCandidates));
        }

        if($relatedVideos = Redis::get('relatedVideos_' . $id)) {
            Redis::expire('relatedVideos_' . $id, setting('site.redis_cache_ttl'));
            $relatedVideos = json_decode($relatedVideos, TRUE);
        } else {
            $relatedVideos = Videos::where([
                'public' =>  1
            ])
                ->whereIn('videos.id', $videosMaxCandidates);

            if (!empty ($preferences['categories'])) {
                $relatedVideos = $relatedVideos
                    ->leftJoin('category_videos', 'category_videos.video_id', '=', 'videos.id')
                    ->orderByRaw('FIELD(`category_id`, ' . implode(', ', $preferences['categories']) . ') DESC');
            }

            if (!empty ($preferences['tags'])) {
                $relatedVideos = $relatedVideos
                    ->leftJoin('tag_videos', 'tag_videos.video_id', '=', 'videos.id')
                    ->orderByRaw('FIELD(`tag_id`, ' . implode(', ', $preferences['tags']) . ') DESC');
            }

            $relatedVideos = $relatedVideos
                ->limit(6)
                ->distinct()
                ->get(['videos.id', 'videos.title', 'videos.slug', 'videos.playlist', 'videos.preview', 'videos.filter_duration', 'videos.duration', 'videos.views', 'videos.user_id', 'likes_percent'])
                ->toArray();

            foreach ($relatedVideos as $key => $relatedVideo) {
                if (Storage::disk('public')->exists($relatedVideos[$key]['playlist']) && Storage::disk('public')->exists($relatedVideos[$key]['preview'])) {
                    preg_match_all('/^\d.+\./imu', Storage::disk('public')->get($relatedVideos[$key]['playlist']), $mp4base, PREG_PATTERN_ORDER);
                    $mp4base = $mp4base[0];
                    $allMp4sExist = TRUE;
                    $relatedPath = pathinfo($relatedVideos[$key]['playlist'], PATHINFO_DIRNAME);

                    foreach ($mp4base as $mp4) {
                        if (!Storage::disk('public')->exists($relatedPath . DIRECTORY_SEPARATOR . $mp4 . 'mp4')) {
                            $allMp4sExist = FALSE;
                        }
                    }

                    if ($allMp4sExist === TRUE) {
                        preg_match_all('/(?<=x)\d+/siu', Storage::disk('public')->get($relatedVideos[$key]['playlist']), $mp4baseKeys, PREG_PATTERN_ORDER);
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

                        if (Storage::disk('public')->exists($relatedPath . DIRECTORY_SEPARATOR . 'live_preview.mp4') && (($relatedVideos[$key]['filter_duration'] == 1 && $relatedVideos[$key]['duration'] > '0:20') || $relatedVideos[$key]['filter_duration'] > 1)) {
                            $content = Storage::disk('public')->get($relatedPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'm3u8');

                            preg_match_all('/(?<=#EXTINF:)\d+(\.\d+)?/i', $content, $times, PREG_PATTERN_ORDER);
                            $times = $times[0];

                            if (count($times) >= 11) {
                                $relatedVideos[$key]['live_preview'] = $relatedPath . DIRECTORY_SEPARATOR . 'live_preview.mp4';
                            } else {
                                $relatedVideos[$key]['live_preview'] = $relatedPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                            }
                        } else {
                            $relatedVideos[$key]['live_preview'] = $relatedPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                        }

                        $relatedVideos[$key]['thumbnails'] = [];

                        if (Storage::disk('public')->exists($relatedPath . DIRECTORY_SEPARATOR . 'thumbs')) {
                            $relatedVideos[$key]['thumbnails'] = Storage::disk('public')->files($relatedPath . DIRECTORY_SEPARATOR . 'thumbs');

                            foreach ($relatedVideos[$key]['thumbnails'] as $num => $thumbnail) {
                                if (preg_match('%/\d+_\d+x\d+\.%su', $thumbnail) && strpos($thumbnail, '440x246') === FALSE)
                                    unset($relatedVideos[$key]['thumbnails'][$num]);
                            }

                            $tempThumbnails = $relatedVideos[$key]['thumbnails'];

                            foreach ($relatedVideos[$key]['thumbnails'] as $num => $thumbnail) {
                                if (!preg_match('%/\d+_\d+x\d+\.%su', $thumbnail))
                                    unset($relatedVideos[$key]['thumbnails'][$num]);
                            }

                            if (empty($relatedVideos[$key]['thumbnails']))
                                $relatedVideos[$key]['thumbnails'] = $tempThumbnails;

                            unset($tempThumbnails);

                            if (!empty($relatedVideos[$key]['thumbnails'])) {
                                sort($relatedVideos[$key]['thumbnails'], SORT_NATURAL);
                                $relatedVideos[$key]['preview'] = $relatedVideos[$key]['thumbnails'][array_rand($relatedVideos[$key]['thumbnails'])];
                            }
                        }
                    } else {
                        unset($relatedVideos[$key]);
                    }
                } else {
                    unset($relatedVideos[$key]);
                }
            }

            Redis::setex('relatedVideos_' . $id, setting('site.redis_cache_ttl'), json_encode($relatedVideos));
        }

        $extraTablesVideoIds = $extraTablesUserIds = $videoUserDataRelated = $videoLikesDataRelated = $videoLikesTwoDataRelated = $videoFavoritesDataRelated = $videoFavoritesTwoDataRelated = $videoFollowersDataRelated = $videoFollowersTwoDataRelated = [];

        foreach ($relatedVideos as $videoDatum) {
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

        foreach ($relatedVideos as $key => $relatedVideo) {
            if (array_key_exists($relatedVideos[$key]['user_id'], $videoUserDataRelated)) {
                $relatedVideos[$key] = array_merge($relatedVideos[$key], $videoUserDataRelated[$relatedVideos[$key]['user_id']]);
            } else {
                $relatedVideos[$key]['user_name'] = $relatedVideos[$key]['user_slug'] = NULL;
                $relatedVideos[$key]['creator'] = $relatedVideos[$key]['external_creator'] = 0;
            }

            if (array_key_exists($relatedVideos[$key]['id'], $videoLikesDataRelated)) {
                $relatedVideos[$key] = array_merge($relatedVideos[$key], $videoLikesDataRelated[$relatedVideos[$key]['id']]);
            } else {
                $relatedVideos[$key]['likes'] = 0;
            }

            if (array_key_exists($relatedVideos[$key]['id'], $videoLikesTwoDataRelated)) {
                $relatedVideos[$key] = array_merge($relatedVideos[$key], $videoLikesTwoDataRelated[$relatedVideos[$key]['id']]);
            } else {
                $relatedVideos[$key]['liked'] = 0;
            }

            if (array_key_exists($relatedVideos[$key]['id'], $videoFavoritesDataRelated)) {
                $relatedVideos[$key] = array_merge($relatedVideos[$key], $videoFavoritesDataRelated[$relatedVideos[$key]['id']]);
            } else {
                $relatedVideos[$key]['favorites'] = 0;
            }

            if (array_key_exists($relatedVideos[$key]['id'], $videoFavoritesTwoDataRelated)) {
                $relatedVideos[$key] = array_merge($relatedVideos[$key], $videoFavoritesTwoDataRelated[$relatedVideos[$key]['id']]);
            } else {
                $relatedVideos[$key]['favorite'] = 0;
            }

            if (array_key_exists($relatedVideos[$key]['user_id'], $videoFollowersDataRelated)) {
                $relatedVideos[$key] = array_merge($relatedVideos[$key], $videoFollowersDataRelated[$relatedVideos[$key]['user_id']]);
            } else {
                $relatedVideos[$key]['followers'] = 0;
            }

            if (array_key_exists($relatedVideos[$key]['user_id'], $videoFollowersTwoDataRelated)) {
                $relatedVideos[$key] = array_merge($relatedVideos[$key], $videoFollowersTwoDataRelated[$relatedVideos[$key]['user_id']]);
            } else {
                $relatedVideos[$key]['following'] = 0;
            }

            $relatedVideos[$key]['likes'] = viewsFormat((int)$relatedVideos[$key]['likes']);
            $relatedVideos[$key]['views'] = viewsFormat((int)$relatedVideos[$key]['views']);
            $relatedVideos[$key]['favorites'] = viewsFormat((int)$relatedVideos[$key]['favorites']);
            $relatedVideos[$key]['followers'] = viewsFormat((int)$relatedVideos[$key]['followers']);
        }

        $relatedReels = [];

        /*
        if($relatedReels = Redis::get('relatedReels_' . $id)) {
            Redis::expire('relatedReels_' . $id, setting('site.redis_cache_ttl'));
            $relatedReels = json_decode($relatedReels, TRUE);
        } else {
            $reelsMaxId = Reels::whereIn('tag_id', $tagIds)
                ->where('reels.public', '=', 1)
                ->join('tag_reels', 'reels.id', '=', 'tag_reels.reel_id')
                ->max('reels.id');

            if ($reelsMaxId > 6)
                $reelsMaxId -= 6;

            if ((int)$reelsMaxId >= 1) {
                $relatedOffset = random_int(1, $reelsMaxId);

                $relatedReels = TagReel::whereIn('tag_id', $tagIds)
                    ->where('reels.id', '>=', $relatedOffset)
                    ->join('reels', 'reels.id', '=', 'tag_reels.reel_id')
                    ->leftJoin('users', 'users.id', '=', 'reels.user_id')
                    ->leftJoin('roles', 'roles.id', '=', 'users.role_id')
                    ->leftJoin('reels_likes as rl1', 'reels.id', '=', 'rl1.reel_id')
                    ->leftJoin('reels_likes as rl2', function (JoinClause $join) use ($user_id) {
                        $join->on(function ($join) use ($user_id) {
                            $join
                                ->on('reels.id', '=', 'rl2.reel_id')
                                ->where('rl2.user_id', '=', (int)$user_id);
                        });
                    })
                    ->leftJoin('reels_favorites as rf1', 'reels.id', '=', 'rf1.reel_id')
                    ->leftJoin('reels_favorites as rf2', function (JoinClause $join) use ($user_id) {
                        $join->on(function ($join) use ($user_id) {
                            $join
                                ->on('reels.id', '=', 'rf2.reel_id')
                                ->where('rf2.user_id', '=', (int)$user_id);
                        });
                    })
                    ->leftJoin('followers as f1', 'reels.user_id', '=', 'f1.user_id')
                    ->leftJoin('followers as f2', function (JoinClause $join) use ($user_id) {
                        $join->on(function ($join) use ($user_id) {
                            $join
                                ->on('reels.user_id', '=', 'f2.user_id')
                                ->where('f2.follower_id', '=', (int)$user_id);
                        });
                    })
                    ->groupBy('reels.id');

                if (!empty ($preferences['categories'])) {
                    $relatedReels = $relatedReels
                        ->leftJoin('category_reels', 'category_reels.reel_id', '=', 'reels.id')
                        ->orderByRaw('FIELD(`category_id`, ' . implode(', ', $preferences['categories']) . ') DESC');
                }

                if (!empty ($preferences['tags'])) {
                    $relatedReels = $relatedReels
                        ->orderByRaw('FIELD(`tag_id`, ' . implode(', ', $preferences['tags']) . ') DESC');
                }

                $relatedReels = $relatedReels
                    ->limit(6)
                    ->distinct()
                    ->get(['reels.id', 'reels.title', 'reels.slug', 'reels.reel_path', 'reels.preview', 'reels.views', 'reels.user_id', 'users.name as user_name', 'users.slug as user_slug', DB::raw('if(`roles`.`name` = \'creator\', 1, 0) as `creator`'), DB::raw('if(`roles`.`name` = \'external_creator\', 1, 0) as `external_creator`'), DB::raw('count(distinct `rl1`.`user_id`) as `likes`'), DB::raw('count(distinct `rl2`.`reel_id`) as `liked`'), DB::raw('ifnull(round((count(distinct `rl1`.`reel_id`) / `reels`.`views`) * 100), 0) as `likes_percent`'), DB::raw('count(distinct `rf1`.`user_id`) as `favorites`'), DB::raw('count(distinct `rf2`.`reel_id`) as `favorite`'), DB::raw('count(distinct `f1`.`follower_id`) as `followers`'), DB::raw('count(distinct `f2`.`follower_id`) as `following`')])
                    ->toArray();
            }

            if (empty($relatedReels)) {
                $reelsMaxId = Reels::where('reels.public', '=', 1)
                    ->max('reels.id');

                if ($reelsMaxId > 6)
                    $reelsMaxId -= 6;

                if ($reelsMaxId >= 1) {
                    $relatedOffset = random_int(1, $reelsMaxId);

                    $relatedReels = Reels::where('public', '=', 1)
                        ->where('reels.id', '>=', $relatedOffset)
                        ->leftJoin('users', 'users.id', '=', 'reels.user_id')
                        ->leftJoin('roles', 'roles.id', '=', 'users.role_id')
                        ->leftJoin('roles', 'roles.id', '=', 'users.role_id')
                        ->leftJoin('reels_likes as rl1', 'reels.id', '=', 'rl1.reel_id')
                        ->leftJoin('reels_likes as rl2', function (JoinClause $join) use ($user_id) {
                            $join->on(function ($join) use ($user_id) {
                                $join
                                    ->on('reels.id', '=', 'rl2.reel_id')
                                    ->where('rl2.user_id', '=', (int)$user_id);
                            });
                        })
                        ->leftJoin('reels_favorites as rf1', 'reels.id', '=', 'rf1.reel_id')
                        ->leftJoin('reels_favorites as rf2', function (JoinClause $join) use ($user_id) {
                            $join->on(function ($join) use ($user_id) {
                                $join
                                    ->on('reels.id', '=', 'rf2.reel_id')
                                    ->where('rf2.user_id', '=', (int)$user_id);
                            });
                        })
                        ->leftJoin('followers as f1', 'reels.user_id', '=', 'f1.user_id')
                        ->leftJoin('followers as f2', function (JoinClause $join) use ($user_id) {
                            $join->on(function ($join) use ($user_id) {
                                $join
                                    ->on('reels.user_id', '=', 'f2.user_id')
                                    ->where('f2.follower_id', '=', (int)$user_id);
                            });
                        })
                        ->groupBy('reels.id');

                    if (!empty ($preferences['categories'])) {
                        $relatedReels = $relatedReels
                            ->leftJoin('category_reels', 'category_reels.reel_id', '=', 'reels.id')
                            ->orderByRaw('FIELD(`category_id`, ' . implode(', ', $preferences['categories']) . ') DESC');
                    }

                    if (!empty ($preferences['tags'])) {
                        $relatedReels = $relatedReels
                            ->leftJoin('tag_reels', 'tag_reels.reel_id', '=', 'reels.id')
                            ->orderByRaw('FIELD(`tag_id`, ' . implode(', ', $preferences['tags']) . ') DESC');
                    }

                    $relatedReels = $relatedReels
                        ->limit(6)
                        ->distinct()
                        ->get(['reels.id', 'reels.title', 'reels.slug', 'reels.reel_path', 'reels.preview', 'reels.views', 'reels.user_id', 'users.name as user_name', 'users.slug as user_slug', DB::raw('if(`roles`.`name` = \'creator\', 1, 0) as `creator`'), DB::raw('if(`roles`.`name` = \'external_creator\', 1, 0) as `external_creator`'), DB::raw('count(distinct `rl1`.`user_id`) as `likes`'), DB::raw('count(distinct `rl2`.`reel_id`) as `liked`'), DB::raw('ifnull(round((count(distinct `rl1`.`reel_id`) / `reels`.`views`) * 100), 0) as `likes_percent`'), DB::raw('count(distinct `rf1`.`user_id`) as `favorites`'), DB::raw('count(distinct `rf2`.`reel_id`) as `favorite`'), DB::raw('count(distinct `f1`.`follower_id`) as `followers`'), DB::raw('count(distinct `f2`.`follower_id`) as `following`')])
                        ->toArray();
                } else {
                    $relatedReels = [];
                }
            }

            foreach ($relatedReels as $key => $relatedReel) {
                if (Storage::disk('public')->exists($relatedReels[$key]['reel_path']) && Storage::disk('public')->exists($relatedReels[$key]['preview'])) {
                    $relatedReels[$key]['likes'] = viewsFormat((int)$relatedReels[$key]['likes']);
                    $relatedReels[$key]['views'] = viewsFormat((int)$relatedReels[$key]['views']);
                    $relatedReels[$key]['favorites'] = viewsFormat((int)$relatedReels[$key]['favorites']);
                    $relatedReels[$key]['followers'] = viewsFormat((int)$relatedReels[$key]['followers']);
                } else {
                    unset($relatedReels[$key]);
                }
            }

            Redis::setex('relatedReels_' . $id, setting('site.redis_cache_ttl'), json_encode($relatedReels));
        }
        */

        $comments = $this->getComments($id, $request);
        $commentsHTML = $this->getCommentsHtml($id, $request, $comments);

        $videoData['comments'] = $comments['total'];

        if($reelsFromVideo = Redis::get('reelsFromVideo_' . $id)) {
            Redis::expire('reelsFromVideo_' . $id, setting('site.redis_cache_ttl'));
            $reelsFromVideo = json_decode($reelsFromVideo, TRUE);
        } else {
            $reelsFromVideo = Reels::where('public', '=', 1)
                ->where('video_id', '=', $id);

            if (!empty ($preferences['categories'])) {
                $reelsFromVideo = $reelsFromVideo
                    ->leftJoin('category_reels', 'category_reels.reel_id', '=', 'reels.id')
                    ->orderByRaw('FIELD(`category_id`, ' . implode(', ', $preferences['categories']) . ') DESC');
            }

            if (!empty ($preferences['tags'])) {
                $reelsFromVideo = $reelsFromVideo
                    ->leftJoin('tag_reels', 'tag_reels.reel_id', '=', 'reels.id')
                    ->orderByRaw('FIELD(`tag_id`, ' . implode(', ', $preferences['tags']) . ') DESC');
            }

            $reelsFromVideo = $reelsFromVideo
                ->orderBy('reels.created_at', 'DESC')
                ->limit(7)
                ->distinct()
                ->get(['reels.id', 'reels.title', 'reels.slug', 'reel_path', 'reels.preview', 'reels.user_id', 'reels.views', 'likes_percent'])
                ->toArray();

            $extraTablesReelIds = $extraTablesUserIds = $reelUserDataRelated = $reelLikesDataRelated = $reelLikesTwoDataRelated = $reelFavoritesDataRelated = $reelFavoritesTwoDataRelated = $reelFollowersDataRelated = $reelFollowersTwoDataRelated = [];

            foreach ($reelsFromVideo as $reelDatum) {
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

            foreach ($reelsFromVideo as $key => $reel) {
                if (Storage::disk('public')->exists($reelsFromVideo[$key]['reel_path']) && Storage::disk('public')->exists($reelsFromVideo[$key]['preview'])) {
                    if (array_key_exists($reelsFromVideo[$key]['user_id'], $reelUserDataRelated)) {
                        $reelsFromVideo[$key] = array_merge($reelsFromVideo[$key], $reelUserDataRelated[$reelsFromVideo[$key]['user_id']]);
                    } else {
                        $reelsFromVideo[$key]['user_name'] = $reelsFromVideo[$key]['user_slug'] = NULL;
                        $reelsFromVideo[$key]['creator'] = $reelsFromVideo[$key]['external_creator'] = 0;
                    }

                    if (array_key_exists($reelsFromVideo[$key]['id'], $reelLikesDataRelated)) {
                        $reelsFromVideo[$key] = array_merge($reelsFromVideo[$key], $reelLikesDataRelated[$reelsFromVideo[$key]['id']]);
                    } else {
                        $reelsFromVideo[$key]['likes'] = 0;
                    }

                    if (array_key_exists($reelsFromVideo[$key]['id'], $reelLikesTwoDataRelated)) {
                        $reelsFromVideo[$key] = array_merge($reelsFromVideo[$key], $reelLikesTwoDataRelated[$reelsFromVideo[$key]['id']]);
                    } else {
                        $reelsFromVideo[$key]['liked'] = 0;
                    }

                    if (array_key_exists($reelsFromVideo[$key]['id'], $reelFavoritesDataRelated)) {
                        $reelsFromVideo[$key] = array_merge($reelsFromVideo[$key], $reelFavoritesDataRelated[$reelsFromVideo[$key]['id']]);
                    } else {
                        $reelsFromVideo[$key]['favorites'] = 0;
                    }

                    if (array_key_exists($reelsFromVideo[$key]['id'], $reelFavoritesTwoDataRelated)) {
                        $reelsFromVideo[$key] = array_merge($reelsFromVideo[$key], $reelFavoritesTwoDataRelated[$reelsFromVideo[$key]['id']]);
                    } else {
                        $reelsFromVideo[$key]['favorite'] = 0;
                    }

                    if (array_key_exists($reelsFromVideo[$key]['user_id'], $reelFollowersDataRelated)) {
                        $reelsFromVideo[$key] = array_merge($reelsFromVideo[$key], $reelFollowersDataRelated[$reelsFromVideo[$key]['user_id']]);
                    } else {
                        $reelsFromVideo[$key]['followers'] = 0;
                    }

                    if (array_key_exists($reelsFromVideo[$key]['user_id'], $reelFollowersTwoDataRelated)) {
                        $reelsFromVideo[$key] = array_merge($reelsFromVideo[$key], $reelFollowersTwoDataRelated[$reelsFromVideo[$key]['user_id']]);
                    } else {
                        $reelsFromVideo[$key]['following'] = 0;
                    }

                    $reelsFromVideo[$key]['likes'] = viewsFormat((int)$reelsFromVideo[$key]['likes']);
                    $reelsFromVideo[$key]['views'] = viewsFormat((int)$reelsFromVideo[$key]['views']);
                    $reelsFromVideo[$key]['favorites'] = viewsFormat((int)$reelsFromVideo[$key]['favorites']);
                    $reelsFromVideo[$key]['followers'] = viewsFormat((int)$reelsFromVideo[$key]['followers']);
                } else {
                    unset($reelsFromVideo[$key]);
                }
            }

            Redis::setex('reelsFromVideo_' . $id, setting('site.redis_cache_ttl'), json_encode($reelsFromVideo));
        }

        if (Session::has('etClickVideoId') && Session::has('etClickThumbId') && Session::get('etClickVideoId') == (int)$id) {
            $newClick = VideosEnhancedThumbsClicks::firstOrCreate(
                [
                    'video_id' => Session::pull('etClickVideoId'),
                    'thumb_id' => ltrim(Session::pull('etClickThumbId'), '0')
                ]
            );

            $newClick->clicks++;
            $newClick->save();

            Session::forget('etClickThumbId');
            Session::forget('etClickVideoId');
            Session::save();
        }

        $id = 0;
        $type = '';
        $viewData = compact('id', 'type', 'pageTitle', 'pageDescription', 'pageKeywords', 'comments', 'commentsHTML', 'videoData', 'storageURLPath', 'relatedVideos', 'relatedReels', 'reelsFromVideo', 'user', 'preferences');

        return response()
            ->view('video.index', $viewData)
            ->withHeaders([
                'Expires' => 'Mon, 26 Jul 1997 05:00:00 GMT',
                'Last-Modified' => gmdate('D, d M Y H:i:s') . 'GMT',
                'Cache-Control' => 'no-store, must-revalidate',
                'Pragma' => 'no-cache'
            ]);
    }

    public function search (Request $request) {
        $route = Route::current()->parametersWithoutNulls();

        $orderBy = 'created_at';

        if (array_key_exists('slugData', $route)) {
            $route = explode('/', $route['slugData']);

            if ($route[0]) {
                $request->merge([
                    'q' => urldecode($route[0]),
                ]);

                unset($route[0]);
            }

            if (
                (
                    array_key_exists(1, $route)
                    &&
                    !in_array($route[1], RoutePath::ROUTE_PATH_TIME_ORDER_PAGE)
                    &&
                    !preg_match(Pattern::NUMBERS_WITH_DASHES, $route[1])
                    &&
                    !preg_match(Pattern::THREE_OR_FOUR_DIGITS_WITH_P, $route[1])
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[1])
                )
                ||
                (
                    array_key_exists(2, $route)
                    &&
                    !in_array($route[2], RoutePath::ROUTE_PATH_ORDER_PAGE)
                    &&
                    !preg_match(Pattern::NUMBERS_WITH_DASHES, $route[2])
                    &&
                    !preg_match(Pattern::THREE_OR_FOUR_DIGITS_WITH_P, $route[2])
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[2])
                )
                ||
                (
                    array_key_exists(3, $route)
                    &&
                    !in_array($route[3], RoutePath::ROUTE_PATH_ORDER_PAGE)
                    &&
                    !preg_match(Pattern::THREE_OR_FOUR_DIGITS_WITH_P, $route[3])
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[3])
                )
                ||
                (
                    array_key_exists(4, $route)
                    &&
                    !in_array($route[4], RoutePath::ROUTE_PATH_ORDER_PAGE)
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[4])
                )
                ||
                (
                    array_key_exists(5, $route)
                    &&
                    $route[5] !='page'
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[5])
                )
                ||
                (
                    array_key_exists(6, $route)
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[6])
                )
            ) {
                abort(404);
            }

            if (array_key_exists(1, $route)) {
                if (in_array($route[1], RoutePath::ROUTE_PATH_TIME_ORDER)) {
                    switch ($route[1]) {
                        case 'hour':
                        case 'today':
                        case 'week':
                        case 'month':
                        case 'year':
                        case 'all_time':
                            $request->merge([
                                'created_at' => $route[1],
                            ]);
                            break;
                        case 'newest':
                            $request->merge([
                                'orderby' => 'created_at',
                            ]);
                            break;
                        case 'random':
                            $request->merge([
                                'orderby' => 'random',
                            ]);
                            break;
                        case 'longest':
                            $request->merge([
                                'orderby' => 'duration',
                            ]);
                            break;
                        case 'top-rated':
                            $request->merge([
                                'orderby' => 'likes_percent',
                            ]);
                            break;
                        case 'popular':
                            $isPopular = 'Popular';
                            $request->merge([
                                'orderby' => 'views',
                            ]);
                            break;
                    }
                } elseif (preg_match(Pattern::NUMBERS_WITH_DASHES, $route[1])) {
                    $request->merge([
                        'duration' => explode('-', $route[1]),
                    ]);
                } elseif (preg_match(Pattern::THREE_OR_FOUR_DIGITS_WITH_P, $route[1])) {
                    $request->merge([
                        'resolution' => $route[1],
                    ]);
                } elseif ($route[1] == 'page') {
                    if (!array_key_exists(2, $route) || (array_key_exists(2, $route) && !preg_match(Pattern::POSITIVE_NUMBER, $route[2]))) {
                        abort(404);
                    } else {
                        if ($route[2] > 1) {
                            $request->merge([
                                'page' => $route[2],
                            ]);
                        }

                        unset($route[2]);
                    }
                } else {
                    abort(404);
                }

                unset($route[1]);
            }

            if (array_key_exists(2, $route)) {
                if (in_array($route[2], RoutePath::ROUTE_PATH_ORDER)) {
                    switch ($route[2]) {
                        case 'newest':
                            $request->merge([
                                'orderby' => 'created_at',
                            ]);
                            break;
                        case 'random':
                            $request->merge([
                                'orderby' => 'random',
                            ]);
                            break;
                        case 'longest':
                            $request->merge([
                                'orderby' => 'duration',
                            ]);
                            break;
                        case 'top-rated':
                            $request->merge([
                                'orderby' => 'likes_percent',
                            ]);
                            break;
                        case 'popular':
                            $isPopular = 'Popular';
                            $request->merge([
                                'orderby' => 'views',
                            ]);
                            break;
                    }
                } elseif (preg_match(Pattern::NUMBERS_WITH_DASHES, $route[2])) {
                    $request->merge([
                        'duration' => explode('-', $route[2]),
                    ]);
                } elseif (preg_match(Pattern::THREE_OR_FOUR_DIGITS_WITH_P, $route[2])) {
                    $request->merge([
                        'resolution' => $route[2],
                    ]);
                } elseif ($route[2] == 'page') {
                    if (!array_key_exists(3, $route) || (array_key_exists(3, $route) && !preg_match(Pattern::POSITIVE_NUMBER, $route[3]))) {
                        abort(404);
                    } else {
                        if ($route[3] > 1) {
                            $request->merge([
                                'page' => $route[3],
                            ]);
                        }

                        unset($route[3]);
                    }
                } else {
                    abort(404);
                }

                unset($route[2]);
            }

            if (array_key_exists(3, $route)) {
                if (in_array($route[3], RoutePath::ROUTE_PATH_ORDER)) {
                    switch ($route[3]) {
                        case 'newest':
                            $request->merge([
                                'orderby' => 'created_at',
                            ]);
                            break;
                        case 'random':
                            $request->merge([
                                'orderby' => 'random',
                            ]);
                            break;
                        case 'longest':
                            $request->merge([
                                'orderby' => 'duration',
                            ]);
                            break;
                        case 'top-rated':
                            $request->merge([
                                'orderby' => 'likes_percent',
                            ]);
                            break;
                        case 'popular':
                            $isPopular = 'Popular';
                            $request->merge([
                                'orderby' => 'views',
                            ]);
                            break;
                    }
                } elseif (preg_match(Pattern::THREE_OR_FOUR_DIGITS_WITH_P, $route[3])) {
                    $request->merge([
                        'resolution' => $route[3],
                    ]);
                } elseif ($route[3] == 'page') {
                    if (!array_key_exists(4, $route) || (array_key_exists(4, $route) && !preg_match(Pattern::POSITIVE_NUMBER, $route[4]))) {
                        abort(404);
                    } else {
                        if ($route[4] > 1) {
                            $request->merge([
                                'page' => $route[4],
                            ]);
                        }

                        unset($route[4]);
                    }
                } else {
                    abort(404);
                }

                unset($route[3]);
            }

            if (array_key_exists(4, $route)) {
                if (in_array($route[4], RoutePath::ROUTE_PATH_ORDER)) {
                    switch ($route[4]) {
                        case 'newest':
                            $request->merge([
                                'orderby' => 'created_at',
                            ]);
                            break;
                        case 'random':
                            $request->merge([
                                'orderby' => 'random',
                            ]);
                            break;
                        case 'longest':
                            $request->merge([
                                'orderby' => 'duration',
                            ]);
                            break;
                        case 'top-rated':
                            $request->merge([
                                'orderby' => 'likes_percent',
                            ]);
                            break;
                        case 'popular':
                            $isPopular = 'Popular';
                            $request->merge([
                                'orderby' => 'views',
                            ]);
                            break;
                    }
                } elseif ($route[4] == 'page') {
                    if (!array_key_exists(5, $route) || (array_key_exists(5, $route) && !preg_match(Pattern::POSITIVE_NUMBER, $route[5]))) {
                        abort(404);
                    } else {
                        if ($route[5] > 1) {
                            $request->merge([
                                'page' => $route[5],
                            ]);
                        }

                        unset($route[5]);
                    }
                } else {
                    abort(404);
                }

                unset($route[4]);
            }

            if (array_key_exists(5, $route)) {
                if ($route[5] == 'page') {
                    if (!array_key_exists(6, $route) || (array_key_exists(6, $route) && !preg_match(Pattern::POSITIVE_NUMBER, $route[6]))) {
                        abort(404);
                    } else {
                        if ($route[6] > 1) {
                            $request->merge([
                                'page' => $route[6],
                            ]);
                        }

                        unset($route[6]);
                    }
                } else {
                    abort(404);
                }

                unset($route[5]);
            }

            if (!empty($route))
                abort(404);
        }

        if(!$request->input('q')){
            return redirect('/');
        }

        $videoData = $reels = $reelData = [];

        $user = $request->user();
        $user_id = $user ? $user->id : NULL;

        SetRoles::SetRolesSessionRedis();

        $roles = Session::get('roles');

        $preferences = GetUserPreferences::CategoriesTagsSetInRedis($user_id, $request);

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

        if ($request->has('orderby')) {
            $orderBy = $request->orderby;
        }

        $title = preg_split('/\s+/siu', trim(rawurldecode(rawurldecode($request->q))));

        foreach ($title as $key => $word) {
            if (strlen($word) <= 3 && strtolower($word) !== 'sex')
                unset($title[$key]);
        }

        $cachedVarNameParts = 'search_' . str_replace(' ', '_', trim($request->q)) . '_' . $videoData['current_page'] . '_' . $orderBy;

        if (strpos(URL::current(), '/videos') !== FALSE) {
            $cachedVarNameParts .= "_videos";
        } else {
            $cachedVarNameParts .= "_all";
        }

        $videos = new Videos();

        $videos = $videos
            ->where(function ($query) use ($request, $title) {
                $query
                    ->where('title', 'LIKE', '%' . trim(rawurldecode(rawurldecode($request->q))) . '%')
                    ->orWhere(function ($query2) use ($title) {
                        foreach ($title as $key => $word) {
                            if ($key === array_key_first($title)) {
                                $query2
                                    ->where('title', 'LIKE', '%' . $word . '%');
                            } else {
                                $query2 = $query2
                                    ->orWhere('title', 'LIKE', '%' . $word . '%');
                            }
                        }
                    });
            })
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

        if (strpos(URL::current(), 'videos') === FALSE) {
            $cachedVarNameParts .= "_reels";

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

            $reels = $reels
                ->where(function ($query) use ($request, $title) {
                    $query
                        ->where('title', 'LIKE', '%' . trim($request->q) . '%')
                        ->orWhere(function ($query2) use ($title) {
                            foreach ($title as $key => $word) {
                                if ($key === array_key_first($title)) {
                                    $query2
                                        ->where('title', 'LIKE', '%' . $word . '%');
                                } else {
                                    $query2 = $query2
                                        ->orWhere('title', 'LIKE', '%' . $word . '%');
                                }
                            }
                        });
                });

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

        $vsValue = trim(rawurldecode(rawurldecode($request->q)));

        $storageURLPath = Storage::disk('public')->url('');
        $filter = '';

        if (!is_null($request->filter))
            $filter = $request->filter;

        $pageTitle = 'Search results for \'' . trim($request->q) . '\'' . ' - ' . setting('site.title');
        $pageDescription = 'Search results for \'' . trim($request->q) . '\'' . ' ' . setting('site.description');
        $pageKeywords = 'Search results for \'' . trim($request->q) . '\'' . ', ' . setting('site.keywords');
        $pageCanonical = '/search/' . trim($request->q);

        $id = 0;
        $type = '';

        $nodeType = NULL;

        if ($request->has('nodetype'))
            $nodeType = $request->nodetype;

        if (strpos(URL::current(), '/videos') !== FALSE) {
            $view = 'videos_page.videos';
            $categoriesList = categoriesList($request, $id, $type, 0, FALSE, 'videos_number');
        } else {
            $view = 'videos_page.all';
            $categoriesList = categoriesList($request, $id, $type, 0, FALSE, DB::raw('`videos_number` + `reels_number`'));
        }

        $viewData = compact('id', 'type', 'pageTitle', 'pageDescription', 'pageKeywords', 'pageCanonical', 'filter', 'reels', 'reelData', 'videos', 'videoData', 'vsValue', 'storageURLPath', 'id', 'nodeType', 'preferences', 'user', 'user_id', 'categoriesList');

        if (isset($isPopular))
            $viewData['isPopular'] = $isPopular;

        if (!is_null($nodeType)) {
            $output = [];
            $output['html'] = view($view, $viewData)->render();
            $output['html'] = preg_replace('%\s*<!DOCTYPE html.+/html>\s*%s', '', $output['html']);

            preg_match_all('/(\?nodetype=[a-z0-9]+(&amp;)?)|((&amp;)?nodetype=[a-z0-9]+)/', $output['html'], $occurencies, PREG_PATTERN_ORDER);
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

    public function searchReels (Request $request) {
        $route = Route::current()->parametersWithoutNulls();

        $orderBy = 'created_at';

        if (array_key_exists('slugData', $route)) {
            $route = explode('/', $route['slugData']);

            if ($route[0]) {
                $request->merge([
                    'q' => $route[0],
                ]);

                unset($route[0]);
            }

            if (
                (
                    array_key_exists(1, $route)
                    &&
                    !in_array($route[1], RoutePath::ROUTE_PATH_TIME_ORDER_PAGE)
                    &&
                    !preg_match(Pattern::NUMBERS_WITH_DASHES, $route[1])
                    &&
                    !preg_match(Pattern::THREE_OR_FOUR_DIGITS_WITH_P, $route[1])
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[1])
                )
                ||
                (
                    array_key_exists(2, $route)
                    &&
                    !in_array($route[2], RoutePath::ROUTE_PATH_ORDER_PAGE)
                    &&
                    !preg_match(Pattern::NUMBERS_WITH_DASHES, $route[2])
                    &&
                    !preg_match(Pattern::THREE_OR_FOUR_DIGITS_WITH_P, $route[2])
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[2])
                )
                ||
                (
                    array_key_exists(3, $route)
                    &&
                    !in_array($route[3], RoutePath::ROUTE_PATH_ORDER_PAGE)
                    &&
                    !preg_match(Pattern::THREE_OR_FOUR_DIGITS_WITH_P, $route[3])
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[3])
                )
                ||
                (
                    array_key_exists(4, $route)
                    &&
                    !in_array($route[4], RoutePath::ROUTE_PATH_ORDER_PAGE)
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[4])
                )
                ||
                (
                    array_key_exists(5, $route)
                    &&
                    $route[5] !='page'
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[5])
                )
                ||
                (
                    array_key_exists(6, $route)
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[6])
                )
            ) {
                abort(404);
            }

            if (array_key_exists(1, $route)) {
                if (in_array($route[1], ['hour', 'today', 'week', 'month', 'year', 'all_time', 'newest', 'longest', 'random', 'popular'])) {
                    switch ($route[1]) {
                        case 'hour':
                        case 'today':
                        case 'week':
                        case 'month':
                        case 'year':
                        case 'all_time':
                            $request->merge([
                                'created_at' => $route[1],
                            ]);
                            break;
                        case 'newest':
                            $request->merge([
                                'orderby' => 'created_at',
                            ]);
                            break;
                        case 'random':
                            $request->merge([
                                'orderby' => 'random',
                            ]);
                            break;
                        case 'longest':
                            $request->merge([
                                'orderby' => 'duration',
                            ]);
                            break;
                        case 'top-rated':
                            $request->merge([
                                'orderby' => 'likes_percent',
                            ]);
                            break;
                        case 'popular':
                            $isPopular = 'Popular';
                            $request->merge([
                                'orderby' => 'views',
                            ]);
                            break;
                    }
                } elseif (preg_match(Pattern::NUMBERS_WITH_DASHES, $route[1])) {
                    $request->merge([
                        'duration' => explode('-', $route[1]),
                    ]);
                } elseif (preg_match(Pattern::THREE_OR_FOUR_DIGITS_WITH_P, $route[1])) {
                    $request->merge([
                        'resolution' => $route[1],
                    ]);
                } elseif ($route[1] == 'page') {
                    if (!array_key_exists(2, $route) || (array_key_exists(2, $route) && !preg_match(Pattern::POSITIVE_NUMBER, $route[2]))) {
                        abort(404);
                    } else {
                        if ($route[2] > 1) {
                            $request->merge([
                                'page' => $route[2],
                            ]);
                        }

                        unset($route[2]);
                    }
                } else {
                    abort(404);
                }

                unset($route[1]);
            }

            if (array_key_exists(2, $route)) {
                if (in_array($route[2], ['newest', 'longest', 'random', 'popular'])) {
                    switch ($route[2]) {
                        case 'newest':
                            $request->merge([
                                'orderby' => 'created_at',
                            ]);
                            break;
                        case 'random':
                            $request->merge([
                                'orderby' => 'random',
                            ]);
                            break;
                        case 'longest':
                            $request->merge([
                                'orderby' => 'duration',
                            ]);
                            break;
                        case 'top-rated':
                            $request->merge([
                                'orderby' => 'likes_percent',
                            ]);
                            break;
                        case 'popular':
                            $isPopular = 'Popular';
                            $request->merge([
                                'orderby' => 'views',
                            ]);
                            break;
                    }
                } elseif (preg_match(Pattern::NUMBERS_WITH_DASHES, $route[2])) {
                    $request->merge([
                        'duration' => explode('-', $route[2]),
                    ]);
                } elseif (preg_match(Pattern::THREE_OR_FOUR_DIGITS_WITH_P, $route[2])) {
                    $request->merge([
                        'resolution' => $route[2],
                    ]);
                } elseif ($route[2] == 'page') {
                    if (!array_key_exists(3, $route) || (array_key_exists(3, $route) && !preg_match(Pattern::POSITIVE_NUMBER, $route[3]))) {
                        abort(404);
                    } else {
                        if ($route[3] > 1) {
                            $request->merge([
                                'page' => $route[3],
                            ]);
                        }

                        unset($route[3]);
                    }
                } else {
                    abort(404);
                }

                unset($route[2]);
            }

            if (array_key_exists(3, $route)) {
                if (in_array($route[3], ['newest', 'longest', 'random', 'popular'])) {
                    switch ($route[3]) {
                        case 'newest':
                            $request->merge([
                                'orderby' => 'created_at',
                            ]);
                            break;
                        case 'random':
                            $request->merge([
                                'orderby' => 'random',
                            ]);
                            break;
                        case 'longest':
                            $request->merge([
                                'orderby' => 'duration',
                            ]);
                            break;
                        case 'top-rated':
                            $request->merge([
                                'orderby' => 'likes_percent',
                            ]);
                            break;
                        case 'popular':
                            $isPopular = 'Popular';
                            $request->merge([
                                'orderby' => 'views',
                            ]);
                            break;
                    }
                } elseif (preg_match(Pattern::THREE_OR_FOUR_DIGITS_WITH_P, $route[3])) {
                    $request->merge([
                        'resolution' => $route[3],
                    ]);
                } elseif ($route[3] == 'page') {
                    if (!array_key_exists(4, $route) || (array_key_exists(4, $route) && !preg_match(Pattern::POSITIVE_NUMBER, $route[4]))) {
                        abort(404);
                    } else {
                        if ($route[4] > 1) {
                            $request->merge([
                                'page' => $route[4],
                            ]);
                        }

                        unset($route[4]);
                    }
                } else {
                    abort(404);
                }

                unset($route[3]);
            }

            if (array_key_exists(4, $route)) {
                if (in_array($route[4], ['newest', 'longest', 'random', 'popular'])) {
                    switch ($route[4]) {
                        case 'newest':
                            $request->merge([
                                'orderby' => 'created_at',
                            ]);
                            break;
                        case 'random':
                            $request->merge([
                                'orderby' => 'random',
                            ]);
                            break;
                        case 'longest':
                            $request->merge([
                                'orderby' => 'duration',
                            ]);
                            break;
                        case 'top-rated':
                            $request->merge([
                                'orderby' => 'likes_percent',
                            ]);
                            break;
                        case 'popular':
                            $isPopular = 'Popular';
                            $request->merge([
                                'orderby' => 'views',
                            ]);
                            break;
                    }
                } elseif ($route[4] == 'page') {
                    if (!array_key_exists(5, $route) || (array_key_exists(5, $route) && !preg_match(Pattern::POSITIVE_NUMBER, $route[5]))) {
                        abort(404);
                    } else {
                        if ($route[5] > 1) {
                            $request->merge([
                                'page' => $route[5],
                            ]);
                        }

                        unset($route[5]);
                    }
                } else {
                    abort(404);
                }

                unset($route[4]);
            }

            if (array_key_exists(5, $route)) {
                if ($route[5] == 'page') {
                    if (!array_key_exists(6, $route) || (array_key_exists(6, $route) && !preg_match(Pattern::POSITIVE_NUMBER, $route[6]))) {
                        abort(404);
                    } else {
                        if ($route[6] > 1) {
                            $request->merge([
                                'page' => $route[6],
                            ]);
                        }

                        unset($route[6]);
                    }
                } else {
                    abort(404);
                }

                unset($route[5]);
            }

            if (!empty($route))
                abort(404);
        }

        if(!$request->input('q')){
            return redirect('/');
        }

        $reelData = [];
        $reelData['per_page'] = setting('site.videos_per_reels_page');

        $reelData['current_page'] = 1;

        if ($request->has('page'))
            $reelData['current_page'] = $request->page;

        $reelData['path'] = URL::current();

        if ($request->has('orderby')) {
            $orderBy = $request->orderby;
        }

        $user = $request->user();
        $user_id = $user ? $user->id : NULL;

        SetRoles::SetRolesSessionRedis();

        $roles = Session::get('roles');

        $preferences = GetUserPreferences::CategoriesTagsSetInRedis($user_id, $request);

        $cachedVarNameParts = 'search_' . str_replace(' ', '_', trim($request->q)) . '_' . $reelData['current_page'] . '_' . $orderBy;

        $reels = Reels::where('reels.public', '=', 1);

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

        $title = preg_split('/\s+/siu', trim(rawurldecode(rawurldecode($request->q))));

        foreach ($title as $key => $word) {
            if (strlen($word) <= 3 && strtolower($word) !== 'sex')
                unset($title[$key]);
        }

        $reels = $reels
            ->where(function ($query) use ($request, $title) {
                $query
                    ->where('title', 'LIKE', '%' . trim(rawurldecode(rawurldecode($request->q))) . '%')
                    ->orWhere(function ($query2) use ($title) {
                        foreach ($title as $key => $word) {
                            if ($key === array_key_first($title)) {
                                $query2
                                    ->where('title', 'LIKE', '%' . $word . '%');
                            } else {
                                $query2 = $query2
                                    ->orWhere('title', 'LIKE', '%' . $word . '%');
                            }
                        }
                    });
            });

        if (!empty ($preferences['categories'])) {
            $reels = $reels
                ->leftJoin('category_reels', 'category_reels.reel_id', '=', 'reels.id')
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

        $vsValue = trim(rawurldecode(rawurldecode($request->q)));

        $storageURLPath = Storage::disk('public')->url('');
        $filter = '';

        if (!is_null($request->filter))
            $filter = $request->filter;

        $pageTitle = 'Search results for \'' . trim($request->q) . '\'' . ' - ' . setting('site.title');
        $pageDescription = 'Search results for \'' . trim($request->q) . '\'' . ' ' . setting('site.description');
        $pageKeywords = 'Search results for \'' . trim($request->q) . '\'' . ', ' . setting('site.keywords');
        $pageCanonical = '/search/' . trim($request->q);

        $id = 0;
        $type = '';

        $nodeType = NULL;

        if ($request->has('nodetype'))
            $nodeType = $request->nodetype;

        $categoriesList = categoriesList($request, $id, $type, 0, FALSE, 'reels_number');

        $viewData = compact('id', 'type', 'pageTitle', 'pageDescription', 'pageKeywords', 'pageCanonical', 'filter', 'reels', 'reelData', 'vsValue', 'storageURLPath', 'nodeType', 'preferences', 'user', 'user_id', 'categoriesList');

        if (isset($isPopular))
            $viewData['isPopular'] = $isPopular;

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

    public function searchSuggestions (Request $request) {
        $title = '';
        $categories = $pornStars = $searchQueries = [];

        $videos = new Videos();

        $videos = $videos
            ->where('public', '=', 1);

        /*$reels = new Reels();

        $reels = $reels
          ->where('public', '=', 1);*/

        if($request->input('q')){
            $titleString = trim($request->q);
            $title = preg_split('/\s+/siu', trim($request->q));

            foreach ($title as $key => $word) {
                if (strlen($word) <= 3)
                    unset($title[$key]);
            }

            $titles = [
                'searches' => 'Search results',
                'pornstars' => 'Pornstars'
            ];

            $searchQueries = [trim($request->q)];
            $searchQuery = SearchQueries::where('search_query', '=', trim($request->q));

            if ($searchQueryCount = Redis::get('searchQueryCount_' . str_replace(' ', '_', trim($request->q)))) {
                Redis::expire('searchQueryCount_' . str_replace(' ', '_', trim($request->q)), setting('site.redis_cache_ttl'));
            } else {
                $searchQueryCount = $searchQuery->count();

                Redis::setex('searchQueryCount_' . str_replace(' ', '_', trim($request->q)), setting('site.redis_cache_ttl'), $searchQueryCount);
            }

            if (!$searchQueryCount) {
                if ($videosNumber = Redis::get('videosNumber_' . str_replace(' ', '_', trim($request->q)))) {
                    Redis::expire('videosNumber_' . str_replace(' ', '_', trim($request->q)), setting('site.redis_cache_ttl'));
                } else {
                    $videosNumber = $videos
                        ->where(function ($query) use ($title, $titleString) {
                            $query
                                ->where('title', 'LIKE', '%' . $titleString . '%')
                                ->orWhere(function ($query2) use ($title) {
                                    foreach ($title as $key => $word) {
                                        if ($key === array_key_first($title)) {
                                            $query2
                                                ->where('title', 'LIKE', '%' . $word . '%');
                                        } else {
                                            $query2 = $query2
                                                ->orWhere('title', 'LIKE', '%' . $word . '%');
                                        }
                                    }
                                });
                        })
                        ->distinct()
                        ->count(['id']);

                    Redis::setex('videosNumber_' . str_replace(' ', '_', trim($request->q)), setting('site.redis_cache_ttl'), $videosNumber);
                }

                /*
                if ($reelsNumber = Redis::get('reelsNumber_' . str_replace(' ', '_', trim($request->q)))) {
                    Redis::expire('reelsNumber_' . str_replace(' ', '_', trim($request->q)), setting('site.redis_cache_ttl'));
                } else {
                    $reelsNumber = $reels
                        ->where(function ($query) use ($title) {
                            $query
                                ->where('title', 'LIKE', '%' . implode(' ', $title) . '%')
                                ->orWhere(function ($query2) use ($title) {
                                    foreach ($title as $key => $word) {
                                        if ($key === array_key_first($title)) {
                                            $query2
                                                ->where('title', 'LIKE', '%' . $word . '%');
                                        } else {
                                            $query2 = $query2
                                                ->orWhere('title', 'LIKE', '%' . $word . '%');
                                        }
                                    }
                                });
                        })
                        ->distinct()
                        ->count(['id']);

                    Redis::setex('reelsNumber_' . str_replace(' ', '_', trim($request->q)), setting('site.redis_cache_ttl'), $reelsNumber);
                }
                */

                $record = new SearchQueries();
                $record->search_query = trim($request->q);
                $record->videos_number = $videosNumber;
                //$record->reels_number = $reelsNumber;
                $record->save();
            }

            $searchQuery = SearchQueries::where('search_query', 'like', trim($request->q) . '%');

            foreach ($searchQuery->get() as $item) {
                $item->counter++;
                $item->save();
            }

            /*
            $searchQueriesToCheck = $searchQuery
                ->pluck('search_query', 'id')
                ->toArray();

            foreach ($searchQueriesToCheck as $id => $item) {
                if (count($searchQueriesToCheck) > 1 && $item === trim($request->q)) {
                    $searchQueryToDelete = SearchQueries::find($id);
                    $delCounter = $searchQueryToDelete->counter;
                    SearchQueries::destroy($id);
                    $searchQueryPlusCounter = SearchQueries::where('search_query', 'like', '%' . trim($request->q) . '%')
                        ->get();

                    foreach ($searchQueryPlusCounter as $item) {
                        $item->counter += $delCounter;
                        $item->save();
                    }
                } else {
                    $updatedQuery = SearchQueries::find($id);
                    $updatedQuery->counter++;
                    $updatedQuery->save();
                }
            }
            */

            $searchQueries = $searchQuery
                ->orderBy('counter', 'desc');
        } else {
            $titles = [
                'searches' => 'Popular searches',
                'pornstars' => 'Popular pornstars'
            ];

            $searchQueries = SearchQueries::orderBy('counter', 'desc');
        }

        if ($searchQueriesForTitle = Redis::get('searchQueriesForTitle_' . str_replace(' ', '_', trim($request->q)))) {
            Redis::expire('searchQueriesForTitle' . str_replace(' ', '_', trim($request->q)), setting('site.redis_cache_ttl'));
            $searchQueriesForTitle = json_decode($searchQueriesForTitle, TRUE);
        } else {
            $searchQueriesForTitle = $searchQueries
                ->limit(5)
                ->pluck('search_query', 'id')
                ->toArray();

            Redis::setex('searchQueriesForTitle_' . str_replace(' ', '_', trim($request->q)), setting('site.redis_cache_ttl'), json_encode($searchQueriesForTitle));
        }
        //dd($title, $searchQueriesForTitle);

        if (!$title) {
            $title = array_unique(preg_split('/\s+/siu', implode(' ', $searchQueriesForTitle), -1, PREG_SPLIT_NO_EMPTY));

            if (!isset($titleString)) {
                $titleString = implode(' ', $title);
            }
        }

        foreach ($title as $key => $word) {
            if (strlen($word) <= 3)
                unset($title[$key]);
        }

        if ($videosCached = Redis::get('videos_' . str_replace(' ', '_', trim($request->q)))) {
            Redis::expire('videos' . str_replace(' ', '_', trim($request->q)), setting('site.redis_cache_ttl'));
            $videosCached = json_decode($videosCached, TRUE);
        } else {
            $videosCached = $videos
                ->where(function ($query) use ($title, $titleString) {
                    $query
                        ->where('title', 'LIKE', '%' . $titleString . '%')
                        ->orWhere(function ($query2) use ($title) {
                            foreach ($title as $key => $word) {
                                if ($key === array_key_first($title)) {
                                    $query2
                                        ->where('title', 'LIKE', '%' . $word . '%');
                                } else {
                                    $query2 = $query2
                                        ->orWhere('title', 'LIKE', '%' . $word . '%');
                                }
                            }
                        });
                })
                ->pluck('id')
                ->toArray();

            if (is_array($videosCached)) {
                $videosCached = array_unique($videosCached);
                shuffle($videosCached);
                $videosCached = array_slice($videosCached, 0, 65535);
            }

            Redis::setex('videos_' . str_replace(' ', '_', trim($request->q)), setting('site.redis_cache_ttl'), json_encode($videosCached));
        }

        /*$reels = $reels
            ->where(function ($query) use ($title) {
                $query
                    ->where('title', 'LIKE', '%' . implode(' ', $title) . '%')
                    ->orWhere(function ($query2) use ($title) {
                        foreach ($title as $key => $word) {
                            if ($key === array_key_first($title)) {
                                $query2
                                    ->where('title', 'LIKE', '%' . $word . '%');
                            } else {
                                $query2 = $query2
                                    ->orWhere('title', 'LIKE', '%' . $word . '%');
                            }
                        }
                    });
            })
            ->pluck('id')
            ->toArray();

        $reels = array_unique($reels);*/

        if (!$request->has('q')) {
            if ($categories = Redis::get('categories_' . str_replace(' ', '_', trim($request->q)))) {
                Redis::expire('categories' . str_replace(' ', '_', trim($request->q)), setting('site.redis_cache_ttl'));
                $categories = json_decode($categories, TRUE);
            } else {
                if ($videosCached) {
                    $categories = Categories::whereIn('category_videos.video_id', $videosCached)
                        ->leftJoin('category_videos', 'category_videos.category_id', '=','categories.id')
                        ->groupBy('categories.id')
                        ->orderBy('categories.videos_number', 'DESC')
                        ->limit(5)
                        ->get(['categories.id', 'categories.category_name', 'categories.category_slug', 'categories.seo_slug', DB::raw('count(distinct `category_videos`.`video_id`) as `videos_number`')])
                        ->toArray();

                    foreach ($categories as $key => $value) {
                        if ($value['seo_slug']) {
                            $categories[$key]['category_slug'] = $value['seo_slug'];
                        }

                        unset($categories[$key]['seo_slug']);
                    }
                } else {
                    $categories = [];
                }

                Redis::setex('categories_' . str_replace(' ', '_', trim($request->q)), setting('site.redis_cache_ttl'), json_encode($categories));
            }
        } else {
            if ($searchQueriesCached = Redis::get('searchQueries_' . str_replace(' ', '_', trim($request->q)))) {
                Redis::expire('searchQueries' . str_replace(' ', '_', trim($request->q)), setting('site.redis_cache_ttl'));
                $searchQueriesCached = json_decode($searchQueriesCached, TRUE);
            } else {
                $searchQueriesCached = $searchQueries
                    ->limit(5)
                    ->get(['search_query', 'videos_number', 'reels_number'])
                    ->toArray();

                Redis::setex('searchQueries_' . str_replace(' ', '_', trim($request->q)), setting('site.redis_cache_ttl'), json_encode($searchQueriesCached));
            }

            $searchQueries = $searchQueriesCached;
        }

        if ($pornStars = Redis::get('pornStars_' . str_replace(' ', '_', trim($request->q)))) {
            Redis::expire('pornStars' . str_replace(' ', '_', trim($request->q)), setting('site.redis_cache_ttl'));
            $pornStars = json_decode($pornStars, TRUE);
        } else {
            if ($videosCached) {
                $pornStars = User::whereIn('videos.id', $videosCached)
                    ->select(['users.id', 'users.name', 'users.slug', 'users.avatar', DB::raw('count(distinct `videos`.`id`) as `videos_number`')])
                    ->leftJoin('videos', 'videos.user_id', '=', 'users.id')
                    ->groupBy('users.id')
                    ->orderBy('videos_number', 'DESC')
                    ->limit(5)
                    ->get()
                    ->toArray();

                foreach ($pornStars as $id => $star)
                    $pornStars[$id]['avatar'] = Storage::disk('public')
                        ->url($star['avatar']);
            } else {
                $pornStars = [];
            }

            Redis::setex('pornStars_' . str_replace(' ', '_', trim($request->q)), setting('site.redis_cache_ttl'), json_encode($pornStars));
        }

        if (!is_array($searchQueries))
            $searchQueries = [];

        $viewData = compact('titles', 'searchQueries', 'categories', 'pornStars');

        return view('video.suggestions', $viewData);
    }

    public function deleteVideo (Request $request) {
        if ($request->has('video_id')) {
            if ($request->has('path')) {
                $path = $request->path;
            } else {
                $path = '';

                if ($request->video_type === 'video') {
                    $video = Videos::find($request->video_id);
                } elseif ($request->video_type === 'reel') {
                    $video = Reels::find($request->video_id);
                }

                if ($video) {
                    if ($request->video_type === 'video') {
                        $dirnames = [
                            $video->playlist,
                            $video->poster,
                            $video->preview
                        ];
                    } elseif ($request->video_type === 'reel') {
                        $dirnames = [
                            $video->reel_path,
                            $video->preview
                        ];
                    }

                    foreach ($dirnames as $key => $dirname) {
                        $dirname = pathinfo($dirname,PATHINFO_DIRNAME);

                        if (!empty($dirname)) {
                            $dirnames[$key] = $dirname;
                        } else {
                            unset($dirnames[$key]);
                        }
                    }

                    $dirnames = array_unique($dirnames);

                    if (!empty($dirnames))
                        $path = $dirnames[0];
                } else {
                    return back()->with('error', strtoupper($request->video_type) . ' was not found.');
                }
            }

            if ($request->video_type === 'video') {
                Videos::where('id', $request->video_id)
                    ->delete();
            } elseif ($request->video_type === 'reel') {
                Reels::where('id', $request->video_id)
                    ->delete();
            }

            if (!empty($path)) {
                $pathParts = explode(DIRECTORY_SEPARATOR, $path);
                $finalPath = $pathParts[0];

                if (Storage::disk('public')->exists($path))
                    Storage::disk('public')->deleteDirectory($path);

                unset($pathParts[count($pathParts) - 1]);
                $remainingPath = implode(DIRECTORY_SEPARATOR, $pathParts);

                do {
                    $directories = Storage::disk('public')->directories($remainingPath);
                    $files = Storage::disk('public')->files($remainingPath);

                    if (!empty($directories) || !empty($files)) break;

                    if (Storage::disk('public')->exists($remainingPath))
                        Storage::disk('public')->deleteDirectory($remainingPath);

                    $pathParts = explode(DIRECTORY_SEPARATOR, $remainingPath);
                    unset($pathParts[count($pathParts) - 1]);
                    $remainingPath = implode(DIRECTORY_SEPARATOR, $pathParts);
                } while ($remainingPath !== $finalPath);
            }

            $backRequestURL = '/account/videos';

            if ($request->has('back_url'))
                $backRequestURL = $request->back_url;

            return redirect($backRequestURL)->with('success', strtoupper($request->video_type) . ' has been deleted successfully.');
        }

        return back()->with('error', strtoupper($request->video_type) . ' was not found.');
    }

    public function showHideVideo(Request $request) {
        if ($request->has('id')) {
            $video = Videos::find($request->id);
            $hidden = (int)!(bool)$video->hidden;
            $video->hidden = $hidden;
            $video->public = $hidden == 0 && $video->approved == 1 ? 1 : 0;
            $video->saveOrFail();

            return response()->json(['hidden' => $video->hidden])->header('X-Inertia', 'true');
        }

        return response()->json(['error' => 'Video was not found.'])->header('X-Inertia', 'true');
    }

    public function showHideReel(Request $request) {
        if ($request->has('id')) {
            $reel = Reels::find($request->id);
            $hidden = (int)!(bool)$reel->hidden;
            $reel->hidden = $hidden;
            $reel->public = $hidden == 0 && $reel->approved == 1 ? 1 : 0;
            $reel->saveOrFail();

            return response()->json(['hidden' => $reel->hidden])->header('X-Inertia', 'true');
        }

        return response()->json(['error' => 'Video was not found.'])->header('X-Inertia', 'true');
    }

    public function getVideoDataForEdit (Request $request) {
        if ($request->has('id')) {
            $cachedVarNameParts = 'get_video_data_for_edit_' . $request->video_type . '_' . $request->id;

            if ($videoData = Redis::get($cachedVarNameParts)) {
                Redis::expire($cachedVarNameParts, setting('site.redis_cache_ttl'));
                $videoData = json_decode($videoData, TRUE);
            } else {
                if ($request->video_type === 'video') {
                    ini_set('memory_limit', ini_get('upload_max_filesize'));

                    $video = Videos::select(['id', 'title', 'playlist', 'poster', 'description', 'preview', 'resolution'])
                        ->find($request->id);

                    $pathContainer = 'playlist';
                } elseif ($request->video_type === 'reel') {
                    $video = Reels::select(['id', 'title', 'reel_path', 'preview'])
                        ->find($request->id);

                    $pathContainer = 'reel_path';
                }

                if (!($video instanceof Videos) && !($video instanceof Reels)) {
                    return response()
                        ->json(['error' => strtoupper($request->video_type) . ' id is wrong.'])
                        ->header('X-Inertia', 'true');
                }

                $videoData = $video
                    ->toArray();

                $videoData['tags'] = $video
                    ->tags()
                    ->orderBy('tag', 'ASC')
                    ->get(['tags.id', 'tags.slug', 'tag'])
                    ->toArray();

                foreach($videoData['tags'] as $id => $tag) {
                    $videoData['tags'][$id]['tag'] = str_replace('-', ' ', ucfirst($tag['tag']));
                }

                $videoData['categories'] = $video
                    ->categories()
                    ->orderBy('category_name', 'ASC')
                    ->get(['categories.id', 'category_name', 'category_slug', 'seo_slug'])
                    ->toArray();

                foreach ($videoData['categories'] as $key => $value) {
                    if ($value['seo_slug']) {
                        $videoData['categories'][$key]['category_slug'] = $value['seo_slug'];
                    }

                    unset($videoData['categories'][$key]['seo_slug']);
                }

                $videoData['pornstars'] = $video
                    ->pornstars();

                if ($request->video_type === 'video') {
                    $videoData['pornstars'] = $videoData['pornstars']
                        ->leftJoin('users', 'users.id', '=', 'videos_users.user_id');
                } elseif ($request->video_type === 'reel') {
                    $videoData['pornstars'] = $videoData['pornstars']
                        ->leftJoin('users', 'users.id', '=', 'reels_users.user_id');
                }

                $videoData['pornstars'] = $videoData['pornstars']
                    ->orderBy('name', 'ASC')
                    ->get(['users.id', 'users.slug', 'name', 'avatar'])
                    ->toArray();

                preg_match_all('/^\d.+\./imu', Storage::disk('public')->get($videoData[$pathContainer]), $mp4base, PREG_PATTERN_ORDER);
                $mp4base = $mp4base[0];

                $path = pathinfo($videoData[$pathContainer], PATHINFO_DIRNAME);

                $framesPath = $path . DIRECTORY_SEPARATOR . 'frames';

                if (empty($mp4base)) {
                    $framesSource = $videoData[$pathContainer];
                } else {
                    preg_match_all('/(?<=x)\d+/siu', Storage::disk('public')->get($videoData['playlist']), $mp4baseKeys, PREG_PATTERN_ORDER);
                    $mp4baseKeys = $mp4baseKeys[0];

                    foreach ($mp4baseKeys as $baseKey => $mp4baseKey) {
                        if (!array_key_exists($baseKey, $mp4base))
                            unset($mp4baseKeys[$baseKey]);
                    }

                    $resolutionKey = array_search(max($mp4baseKeys), $mp4baseKeys);
                    $framesSource = $path . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                }

                if(!Storage::disk('public')->exists($framesPath)) {
                    Storage::disk('public')->makeDirectory($framesPath);

                    $durationInSeconds = round((float)ShellCommand::execute('ffprobe -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 ' . Storage::disk('public')->path($framesSource), TRUE));

                    if ($durationInSeconds >= 600) {
                        $interval = 10;
                    } else {
                        $interval = 5;
                    }

                    FFMpeg::fromDisk('public')
                        ->open($framesSource)
                        ->exportFramesByInterval($interval)
                        ->toDisk('public')
                        ->save($framesPath . DIRECTORY_SEPARATOR . '%05d.jpg');
                }

                if ($request->video_type === 'video') {
                    $videoData['poster'] = Storage::disk('public')->url($videoData['poster']);
                    $videoData['resolution'] = strtoupper($videoData['resolution']);

                    foreach ($mp4base as $key => $mp4) {
                        $mp4base[$key] = $path . DIRECTORY_SEPARATOR . $mp4 . 'mp4';
                    }

                    $videoData['mp4s'] = $mp4base;

                    $videoData['captions'] = [];

                    if (
                        Storage::disk('public')
                            ->exists($path . DIRECTORY_SEPARATOR . 'vtts' . DIRECTORY_SEPARATOR . 'captions.vtt')
                    ) {
                        $vttContent = Storage::disk('public')
                            ->get($path . DIRECTORY_SEPARATOR . 'vtts' . DIRECTORY_SEPARATOR . 'captions.vtt');
                        $vttContent = explode("\n", $vttContent);
                        $vttKeys = $vttValues = [];

                        foreach ($vttContent as $num => $line) {
                            if (strpos($line, 'WEBVTT') !== FALSE || empty(trim($line))) {
                                unset($vttContent[$num]);
                            } elseif (preg_match('/(?<=\s)[\d:.]{12}$/mu', trim($line), $vttKey)) {
                                $vttKeys[] = $vttKey[0];
                                unset($vttContent[$num]);
                            } else {
                                $vttValues[] = trim($line);
                                unset($vttContent[$num]);
                            }
                        }

                        $videoData['captions'] = array_combine($vttKeys, $vttValues);
                    }

                    ini_restore('memory_limit');
                } elseif ($request->video_type === 'reel') {
                    $previews = Storage::disk('public')->files($path);
                    $jpgs = preg_grep('#\d+\.jpg$#', $previews);
                    sort($jpgs, SORT_NATURAL);

                    if (count($jpgs) < 6) {
                        $dimensions = FFMpeg::fromDisk('public')
                            ->open($videoData[$pathContainer])
                            ->getVideoStream()
                            ->getDimensions();

                        $dimensions = [
                            'width' => $dimensions->getWidth(),
                            'height' => $dimensions->getHeight(),
                            'ratio' => $dimensions->getWidth() / $dimensions->getHeight()
                        ];

                        $frameDimensions = ['width' => $dimensions['width'], 'height' => $dimensions['height']];

                        $media = FFMpeg::fromDisk('public')
                            ->open($videoData[$pathContainer])
                            ->exportFramesByAmount(6, $frameDimensions['width'], $frameDimensions['height'])
                            ->toDisk('public')
                            ->save($path . DIRECTORY_SEPARATOR . '%d.jpg');

                        $previews = Storage::disk('public')->files($path);
                        $jpgs = preg_grep('#\d+\.jpg$#', $previews);
                        sort($jpgs, SORT_NATURAL);

                        list($realWidth, $realHeight) = getimagesize(Storage::disk('public')->path($path . DIRECTORY_SEPARATOR . '1.jpg'));

                        $sizeError = 0;

                        if ($realWidth < $frameDimensions['width'] && $realHeight < $frameDimensions['height'])
                            $sizeError = 1;

                        if (count($jpgs) < 6 || $sizeError) {
                            foreach ($jpgs as $file)
                                Storage::disk('public')->delete($file);

                            $durationInSeconds =  FFMpeg::fromDisk('public')
                                ->open($videoData[$pathContainer])
                                ->getDurationInSeconds();

                            ShellCommand::execute('ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -i ' . Storage::disk('public')->path($videoData[$pathContainer]) . ' -r 6/' . $durationInSeconds . ' ' . Storage::disk('public')->path($path) . '/%d.jpg');

                            $previews = Storage::disk('public')->files($path);
                            $jpgs = preg_grep('#\d+\.jpg$#', $previews);
                            sort($jpgs, SORT_NATURAL);
                        }

                        if (count($jpgs) > 6) {
                            foreach ($jpgs as $key => $jpg) {
                                if ($key > 5) {
                                    Storage::disk('public')->delete($jpg);
                                    unset($jpgs[$key]);
                                }
                            }
                        }
                    }

                    foreach ($jpgs as $key => $jpg) {
                        $jpgs[$key] = str_replace(env('APP_URL'), '', Storage::disk('public')
                            ->url($jpg));
                    }

                    $videoData['posters'] = $jpgs;
                }

                $videoData['playlist'] = Storage::disk('public')->url($videoData[$pathContainer]);
                $videoData['preview'] = Storage::disk('public')->url($videoData['preview']);

                $videoData['frames'] = Storage::disk('public')->files($framesPath);

                foreach ($videoData['frames'] as $num => $thumbnail) {
                    if (preg_match('%/\d+_\d+x\d+\.%su', $thumbnail) && strpos($thumbnail, '50x30') === FALSE)
                        unset($videoData['frames'][$num]);
                }

                $tempThumbnails = $videoData['frames'];

                foreach ($videoData['frames'] as $num => $thumbnail) {
                    if (!preg_match('%/\d+_\d+x\d+\.%su', $thumbnail))
                        unset($videoData['frames'][$num]);
                }

                if (empty($videoData['frames']))
                    $videoData['frames'] = $tempThumbnails;

                unset($tempThumbnails);

                foreach ($videoData['frames'] as $key => $frame)
                    $videoData['frames'][$key] = Storage::disk('public')->url('') . $frame;

                Redis::setex($cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($videoData));
            }

            return response()
                ->json($videoData)
                ->header('X-Inertia', 'true');
        }

        return response()
            ->json(['error' => strtoupper($request->video_type) . ' was not found.'])
            ->header('X-Inertia', 'true');
    }

    public function getCommentsHtml($id, Request $request, $comments = NULL) {
        //if ($request->has('comment') && is_null($comments))
        if (is_null($comments))
            $comments = $this->getComments($id, $request);

        $viewData = compact('comments');

        return view('video.comments', $viewData);
    }

    public function getComments($id, Request $request) {
        $page = $request->has('page') ? $request->page : 1;

        if ($request->has('comment')) {
            $comment = new Comments();
            $comment->user_id = (int)Auth::id();
            $comment->video_id = $id;
            $comment->comment = $request->comment;
            $comment->saveOrFail();
        }

        if(!$request->has('comment') && $comments = Redis::get('comments_video_' . $id . "_page_" . $page)) {
            Redis::expire('comments_video_' . $id . "_page_" . $page, setting('site.redis_cache_ttl'));
            $comments = json_decode($comments, TRUE);
        } else {
            $comments = Comments::where('video_id', $id)
                ->leftJoin('users', 'users.id', '=', 'comments.user_id')
                ->leftJoin('roles', 'roles.id', '=', 'users.role_id')
                ->select(['users.avatar', 'users.name', 'users.slug', 'comments.created_at', 'comments.user_id', 'comments.comment', DB::raw('if(`roles`.`name` = \'creator\', 1, 0) as `creator`'), DB::raw('if(`roles`.`name` = \'external_creator\', 1, 0) as `external_creator`')])
                ->orderBy('comments.id', 'DESC')
                ->orderBy('comments.created_at', 'DESC')
                ->paginate(setting('site.video_comments_per_scroll'))
                ->toArray();

            $now = date_create(date('Y-m-d'));

            foreach ($comments['data'] as $key => $comment) {
                $comments['data'][$key]['created_ago'] = createdAtFormat($comment['created_at'], $now);

                if ($comment['avatar'])
                    $comments['data'][$key]['avatar'] = Storage::disk('public')->url($comment['avatar']);
            }

            Redis::setex('comments_video_' . $id . "_page_" . $page, setting('site.redis_cache_ttl'), json_encode($comments));
        }

        return $comments;
    }

    public function getReelCommentsHtml($id, Request $request) {
        $comments = $this->getReelComments($id, $request);
        $output = [];

        $viewData = compact('comments');

        $output['html'] = view('video.reelComments', $viewData)->render();

        $comments['data'] = array_reverse($comments['data']);

        $viewData = compact('comments');

        $output['html_reversed'] = view('video.reelComments', $viewData)->render();

        return json_encode($output);
    }

    public function getReelComments($id, Request $request) {
        $page = $request->has('page') ? $request->page : 1;

        if ($request->has('comment')) {
            $comment = new ReelsComments();
            $comment->user_id = (int)Auth::id();
            $comment->reel_id = $id;
            $comment->comment = $request->comment;
            $comment->saveOrFail();
        }

        if(!$request->has('comment') && $comments = Redis::get('comments_reel_' . $id . "_page_" . $page)) {
            Redis::expire('comments_reel_' . $id . "_page_" . $page, setting('site.redis_cache_ttl'));
            $comments = json_decode($comments, TRUE);
        } else {
            $comments = ReelsComments::where('reel_id', $id)
                ->leftJoin('users', 'users.id', '=', 'reels_comments.user_id')
                ->orderBy('reels_comments.id', 'DESC')
                ->orderBy('reels_comments.created_at', 'DESC')
                ->paginate(setting('site.reel_comments_per_scroll'), ['users.avatar', 'users.name', 'users.slug', 'reels_comments.created_at', 'reels_comments.user_id', 'reels_comments.comment'], 'reelCommentsScrollPage')
                ->toArray();

            $comments['data'] = array_reverse($comments['data']);

            $now = date_create(date('Y-m-d'));

            foreach ($comments['data'] as $key => $comment) {
                $comments['data'][$key]['created_ago'] = createdAtFormat($comment['created_at'], $now);

                if ($comment['avatar'])
                    $comments['data'][$key]['avatar'] = Storage::disk('public')->url('') . $comment['avatar'];
            }

            Redis::setex('comments_reel_' . $id . "_page_" . $page, setting('site.redis_cache_ttl'), json_encode($comments));
         }

        return $comments;
    }

    public function createReel(Request $request) {
        $dimensions = [
            4320 => [
                'width' => 7680,
                'height' => 4320
            ],
            2160 => [
                'width' => 3840,
                'height' => 2160
            ],
            1440 => [
                'width' => 2560,
                'height' => 1440
            ],
            1080 => [
                'width' => 1920,
                'height' => 1080
            ],
            720 => [
                'width' => 1280,
                'height' => 720
            ],
            480 => [
                'width' => 854,
                'height' => 480
            ],
            360 => [
                'width' => 640,
                'height' => 360
            ],
            240 => [
                'width' => 426,
                'height' => 240
            ]
        ];
        $route = Route::current()->parametersWithoutNulls();

        if (array_key_exists('slugData', $route)) {
            $route = explode('/', $route['slugData']);

            if (!in_array($route[0], ['video', 'reel']) || (array_key_exists(1, $route) && !preg_match('/-[1-9]+[0-9]*$/siu', $route[1])))
                abort(404);

            if (in_array($route[0], ['video', 'reel'])) {
                if (!array_key_exists(1, $route) || (array_key_exists(1, $route) && !preg_match('/-[1-9]+[0-9]*$/siu', $route[1]))) {
                    abort(404);
                } else {
                    $slug = preg_split('/-(?=\d+$)/iu', $route[1], -1, PREG_SPLIT_NO_EMPTY);
                    $request->merge([
                        $route[0] . '_id' => $slug[1],
                    ]);

                    unset($route[1]);

                    if (array_key_exists(2, $route)) {
                        if (!preg_match('/-[1-9]+[0-9]*$/siu', $route[2])) {
                            abort(404);
                        } else {
                            $reelSlug = preg_split('/-(?=\d+$)/iu', $route[2], -1, PREG_SPLIT_NO_EMPTY);
                            $request->merge([
                                'created_id' => $reelSlug[1],
                            ]);

                            unset($route[2]);
                        }
                    }
                }
            } else {
                abort(404);
            }

            $preParam = $route[0];
            unset($route[0]);

            if (!empty($route))
                abort(404);
        }

        $pageTitle = 'Create reel - ' . setting('site.title');
        $pageDescription = setting('site.description');
        $pageKeywords = setting('site.keywords');

        $user = $request->user();
        $user_id = $user ? $user->id : NULL;

        $storageURLPath = Storage::disk('public')->url('');

        $video = app('\App\Models\\' . ucfirst($preParam) . 's')::where('id', '=', $request->{$preParam . '_id'});

        $videoCheck = $video
            ->first(['user_id'])
            ->toArray();

        if ($videoCheck['user_id'] === 0 || $videoCheck['user_id'] !== (int)$user_id) {
            $video = $video
                ->where('public', '=', 1);
        }

        switch ($preParam) {
            case 'video':
                $columns = ['id', 'title', 'slug', 'duration', 'resolution', 'playlist', 'preview'];
                break;
            case 'reel':
                $columns = ['id', 'title', 'slug', 'reel_path', 'preview'];
                break;
        }

        $video = $video
            ->first($columns);

        if (!($video instanceof ('\App\Models\\' . ucfirst($preParam) . 's')))
            abort(404);

        $videoData = $video
            ->toArray();

        if (array_key_exists('resolution', $videoData)) {
            $videoData['dimensions'] = $dimensions[(int)$videoData['resolution']];
            $path = pathinfo($videoData['playlist'], PATHINFO_DIRNAME);

            if (preg_match('/((\.mp4)|(\.mov))$/siUu', $videoData['playlist'])) {
                $videoData['src'] = $videoData['playlist'];
            } else {
                preg_match_all('/^\d.+\./imu', Storage::disk('public')->get($videoData['playlist']), $mp4base, PREG_PATTERN_ORDER);
                $mp4base = $mp4base[0];

                preg_match_all('/(?<=x)\d+/siu', Storage::disk('public')->get($videoData['playlist']), $mp4baseKeys, PREG_PATTERN_ORDER);
                $mp4baseKeys = $mp4baseKeys[0];

                foreach ($mp4baseKeys as $baseKey => $mp4baseKey) {
                    if (!array_key_exists($baseKey, $mp4base))
                        unset($mp4baseKeys[$baseKey]);
                }

                $resolutionKey = array_search(max($mp4baseKeys), $mp4baseKeys);
                $videoData['src'] = $path . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
            }
        } else {
            $path = pathinfo($videoData['reel_path'], PATHINFO_DIRNAME);

            $videoFile = FFMpeg::fromDisk('public')
                ->open($videoData['reel_path']);

            $reelDimensions = $videoFile
                ->getVideoStream()
                ->getDimensions();

            $videoData['dimensions'] = ['width' => $reelDimensions->getWidth(), 'height' => $reelDimensions->getHeight()];
            $videoData['src'] = $videoData['reel_path'];
        }

        $framesPath = $path . DIRECTORY_SEPARATOR . 'frames';

        if(!Storage::disk('public')->exists($framesPath)) {
            Storage::disk('public')->makeDirectory($framesPath);
        }

        $durationInSeconds =  FFMpeg::fromDisk('public')
            ->open($videoData['src'])
            ->getDurationInSeconds();

        if ($durationInSeconds >= 600) {
            $interval = 10;
        } else {
            $interval = 5;
        }


        if (count(Storage::disk('public')->files($framesPath)) < (($durationInSeconds / $interval) * 5)) {
            set_time_limit(0);

            foreach (Storage::disk('public')->files($framesPath) as $file)
                Storage::disk('public')->delete($file);

            FFMpeg::fromDisk('public')
                ->open($videoData['src'])
                ->exportFramesByInterval($interval)
                ->toDisk('public')
                ->save($framesPath . DIRECTORY_SEPARATOR . '%05d.jpg');
        }

        if (count(Storage::disk('public')->files($framesPath)) < ($durationInSeconds / $interval)) {
            set_time_limit(0);

            foreach (Storage::disk('public')->files($framesPath) as $file)
                Storage::disk('public')->delete($file);

            ShellCommand::execute('ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -i ' . Storage::path('public/' . $videoData['src']) . ' -r 1/' . $interval .  ' ' . Storage::path('public/') . $framesPath . '/%05d.jpg');
        }

        $framesArray = Storage::disk('public')->files($framesPath);
        $makeDimensions = 1;

        foreach ($framesArray as $frame) {
            if (preg_match('%/\d+_\d+x\d+\.%su', $frame))
                $makeDimensions = 0;
        }

        if ($makeDimensions) {
            foreach ($framesArray as $frame) {
                $frameExtension = pathinfo($frame, PATHINFO_EXTENSION);
                $frameRest = str_replace('.' . $frameExtension, '', $frame);

                $img = Image::make(Storage::disk('public')->path($frame));
                $img
                    ->resize(100, 55, function (Constraint $constraint) {
                        $constraint->aspectRatio();
                    })
                    ->stream();

                Storage::disk('public')->put($frameRest . '_100x56.' . $frameExtension, $img, 'public');

                $img = Image::make(Storage::disk('public')->path($frame));
                $img
                    ->resize(150, 85, function (Constraint $constraint) {
                        $constraint->aspectRatio();
                    })
                    ->stream();

                Storage::disk('public')->put($frameRest . '_150x85.' . $frameExtension, $img, 'public');

                $img = Image::make(Storage::disk('public')->path($frame));
                $img
                    ->resize(50, 30, function (Constraint $constraint) {
                        $constraint->aspectRatio();
                    })
                    ->stream();

                Storage::disk('public')->put($frameRest . '_50x30.' . $frameExtension, $img, 'public');

                $img = Image::make(Storage::disk('public')->path($frame));
                $img
                    ->resize(440, 246, function (Constraint $constraint) {
                        $constraint->aspectRatio();
                    })
                    ->stream();

                Storage::disk('public')->put($frameRest . '_440x246.' . $frameExtension, $img, 'public');
            }
        }

        $videoData['frames'] = Storage::disk('public')->files($framesPath);

        foreach ($videoData['frames'] as $num => $thumbnail) {
            if (preg_match('%/\d+_\d+x\d+\.%su', $thumbnail) && strpos($thumbnail, '100x56') === FALSE)
                unset($videoData['frames'][$num]);
        }

        $tempThumbnails = $videoData['frames'];

        foreach ($videoData['frames'] as $num => $thumbnail) {
            if (!preg_match('%/\d+_\d+x\d+\.%su', $thumbnail))
                unset($videoData['frames'][$num]);
        }

        if (empty($videoData['frames']))
            $videoData['frames'] = $tempThumbnails;

        unset($tempThumbnails);

        $videoData['src'] = Storage::disk('public')->url($videoData['src']);
        $videoData['preview'] = Storage::disk('public')->url('') . $videoData['preview'];
        if (array_key_exists('resolution', $videoData)) {
            $videoData['playlist'] = Storage::disk('public')->url('') . $videoData['playlist'];
        } else {
            $videoData['reel_path'] = Storage::disk('public')->url('') . $videoData['reel_path'];
        }

        $path = Storage::disk('public')->url($path . DIRECTORY_SEPARATOR);

        foreach ($videoData['frames'] as $key => $preview)
            $videoData['frames'][$key] = Storage::disk('public')->url($preview);

        $reelData = [];
        $reel = 0;

        if ($request->has('created_id') && $request->created_id) {
            $reel = $request->created_id;
            $reelData = Reels::where('id', '=', $request->created_id)
                ->get(['id', 'title', 'slug', 'preview', 'reel_path'])
                ->toArray();

            $reelData = $reelData[0];
            $reelData['preview'] = Storage::disk('public')->url($reelData['preview']);
            $reelData['reel_path'] = Storage::disk('public')->url($reelData['reel_path']);
        }

        $view = 'video.create_reel';

        $viewData = compact('pageTitle', 'pageDescription', 'pageKeywords', 'storageURLPath', 'videoData', 'path', 'reelData', 'reel', 'preParam', 'user', 'user_id');

        return view($view, $viewData);
    }

    public function makeReel(Request $request) {
        set_time_limit(0);

        $user = $request->user();
        $user_id = $user ? $user->id : NULL;

        if ($request->has(['start', 'duration', 'width', 'height', 'position'])) {
            $cameFrom = array_slice(explode(DIRECTORY_SEPARATOR, parse_url($request->server('HTTP_REFERER'), PHP_URL_PATH)), 2);

            if (!in_array($cameFrom[0], ['video', 'reel']) || (array_key_exists(1, $cameFrom) && !preg_match('/-[1-9]+[0-9]*$/siu', $cameFrom[1])))
                return redirect()->back()->withErrors(["Video is not valid!"]);

            if (in_array($cameFrom[0], ['video', 'reel'])) {
                if (!array_key_exists(1, $cameFrom) || (array_key_exists(1, $cameFrom) && !preg_match('/-[1-9]+[0-9]*$/siu', $cameFrom[1]))) {
                    return redirect()->back()->withErrors(["Video is not valid2!"]);
                } else {
                    $preParam = $cameFrom[0];
                    $cachedVarNameParts = 'make_reel_' . $preParam . '_' . $request->video_id;

                    if ($videoData = Redis::get($cachedVarNameParts)) {
                        Redis::expire($cachedVarNameParts, setting('site.redis_cache_ttl'));
                        $videoData = json_decode($videoData, TRUE);
                    } else {
                        $video = app('\App\Models\\' . ucfirst($preParam) . 's')::find($request->video_id);

                        if (!($video instanceof ('\App\Models\\' . ucfirst($preParam) . 's')))
                            return redirect()->back()->withErrors(["Video is not valid!"]);

                        $videoData = $video
                            ->toArray();

                        if (array_key_exists('resolution', $videoData)) {
                            if (preg_match('/((\.mp4)|(\.mov))$/siUu', $videoData['playlist'])) {
                                $videoData['live_preview'] = $videoData['playlist'];
                            } else {
                                preg_match_all('/^\d.+\./imu', Storage::disk('public')->get($videoData['playlist']), $mp4base, PREG_PATTERN_ORDER);
                                $mp4base = $mp4base[0];

                                preg_match_all('/(?<=x)\d+/siu', Storage::disk('public')->get($videoData['playlist']), $mp4baseKeys, PREG_PATTERN_ORDER);
                                $mp4baseKeys = $mp4baseKeys[0];

                                $videosPath = pathinfo($videoData['playlist'], PATHINFO_DIRNAME);

                                foreach ($mp4baseKeys as $baseKey => $mp4baseKey) {
                                    if ((int)$mp4baseKey <= 200)
                                        unset($mp4baseKeys[$baseKey]);
                                }

                                foreach ($mp4baseKeys as $baseKey => $mp4baseKey) {
                                    if (!array_key_exists($baseKey, $mp4base))
                                        unset($mp4baseKeys[$baseKey]);
                                }

                                $minResolution = max($mp4baseKeys);
                                $resolutionKey = array_search($minResolution, $mp4baseKeys);

                                $videoData['live_preview'] = $videosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                            }
                        } else {
                            $videoData['live_preview'] = $videoData['reel_path'];
                        }

                        $videoData['categories'] = $video
                            ->categories()
                            ->pluck('categories.id')
                            ->toArray();

                        $videoData['tags'] = $video
                            ->tags()
                            ->pluck('tags.id')
                            ->toArray();

                        Redis::setex($cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($videoData));
                    }

                    $media = FFMpeg::fromDisk('public')
                        ->open($videoData['live_preview']);

                    $path = 'reels/0/' . date('Y/m/d/H/i/s') . DIRECTORY_SEPARATOR . $request->{$preParam . '_id'} . DIRECTORY_SEPARATOR . (int)$user_id . DIRECTORY_SEPARATOR . uniqid() . '.mp4';
                    $previewPath = pathinfo($path, PATHINFO_DIRNAME) . DIRECTORY_SEPARATOR . uniqid() . '.jpg';

                    $media
                        ->addFilter(function($filters) use ($request) {
                            $filters->clip(TimeCode::fromSeconds($request->start), TimeCode::fromSeconds($request->duration));
                        })
                        ->addFilter(['-vf', 'crop=' . floor($request->width) . ':' . floor($request->height) . ':' . floor($request->position) . ':0'])
                        ->export()
                        ->inFormat(new \FFMpeg\Format\Video\X264)
                        ->toDisk('public')
                        ->save($path);

                    FFMpeg::fromDisk('public')
                        ->open($path)
                        ->getFrameFromSeconds(0)
                        ->export()
                        ->toDisk('public')
                        ->save($previewPath);

                    $reel = new Reels();

                    $reel->title = $request->title;
                    $reel->slug = mb_strtolower(preg_replace('#[^a-z0-9]#iuU', '-', $request->title));
                    $reel->preview = $previewPath;
                    $reel->reel_path = $path;

                    if ($preParam === 'video')
                        $reel->video_id = $request->{$preParam . '_id'};

                    $reel->user_id = (int)$user_id;
                    $reel->hidden = 0;
                    $reel->approved = 0;
                    $reel->public = 0;
                    $reel->saveOrFail();

                    $reel->slug .= '-' . $reel->id;
                    $reel->saveOrFail();

                    foreach ($videoData['categories'] as $category) {
                        $reelCategory = new CategoryReel();
                        $reelCategory->category_id = $category;
                        $reelCategory->reel_id = $reel->id;
                        $reelCategory->timestamps = false;
                        $reelCategory->save();
                    }

                    foreach ($videoData['tags'] as $tag) {
                        $reelTag = new TagReel();
                        $reelTag->tag_id = $tag;
                        $reelTag->reel_id = $reel->id;
                        $reelTag->timestamps = false;
                        $reelTag->save();
                    }

                    if (isset($video) && $video instanceof Videos && isset($video->slug) && $video->slug) {
                        $redirectVideoSlug = $video->slug;
                    } else {
                        $redirectVideoSlug = $videoData['slug'];
                    }

                    return redirect('/create-reel/' . $preParam . DIRECTORY_SEPARATOR . $redirectVideoSlug . DIRECTORY_SEPARATOR . $reel->slug)->with('success', "Reel was successfully created.");
                }
            } else {
                return redirect()->back()->withErrors(["Video is not valid!"]);
            }
        } else {
            return redirect()->back()->withErrors(["Not enough parameters to create a reel!"]);
        }
    }

    public function reel($slug, Request $request) {
        $slugArray = preg_split('/-(?=\d+$)/iu', $slug, -1, PREG_SPLIT_NO_EMPTY);

        if (!array_key_exists(1, $slugArray) || (array_key_exists(1, $slugArray) && !preg_match(Pattern::POSITIVE_NUMBER, $slugArray[1])))
            abort(404);

        $routeURI = Route::current()->uri();

        if ($currentReel = Redis::get('reel_' . $slugArray[1])) {
            Redis::expire('reel_' . $slugArray[1], setting('site.redis_cache_ttl'));
            $currentReel = json_decode($currentReel, TRUE);
        } else {
            $currentReel = new Reels();

            if (strpos($routeURI, 'account') === FALSE) {
                $currentReel = $currentReel
                    ->where(['public' => 1]);
            }

            $currentReel = $currentReel
                ->where([
                    'id' => $slugArray[1],
                    'slug' => trim($slug)
                ])
                ->firstOrFail();

            $currentReel = $currentReel
                ->toArray();

            Redis::setex('reel_' . $slugArray[1], setting('site.redis_cache_ttl'), json_encode($currentReel));
        }

        $title = $currentReel['title'];

        $route = Route::current()->parametersWithoutNulls();

        $routeURI = Route::current()->uri();
        $orderBy = 'created_at';

        if (array_key_exists('slugData', $route)) {
            $route = explode('/', $route['slugData']);

            if (in_array($route[0], ['newest', 'popular', 'top-rated'])) {
                switch ($route[0]) {
                    case 'newest':
                        $request->merge([
                            'orderby' => 'created_at',
                        ]);
                        break;
                    case 'top-rated':
                        $request->merge([
                            'orderby' => 'likes_percent',
                        ]);
                        break;
                    case 'popular':
                        $isPopular = 'Popular';
                        $request->merge([
                            'orderby' => 'views',
                        ]);
                        break;
                }
            } else {
                abort(404);
            }

            unset($route[0]);

            if (!empty($route))
                abort(404);
        }

        if ($request->has('page')) {
            $returnJSON = TRUE;
        } else {
            $returnJSON = FALSE;
        }

        $user = $request->user();
        $user_id = $user ? $user->id : NULL;

        SetRoles::SetRolesSessionRedis();

        $roles = Session::get('roles');

        $preferences = GetUserPreferences::CategoriesTagsSetInRedis($user_id, $request);

        if ($returnJSON === TRUE) {
            if ($user) {
                $user = $user
                    ->toArray();

                $user['avatar'] = Storage::disk('public')->url($user['avatar']);
                $user['banner'] = $user['banner'] ? Storage::disk('public')->url($user['banner']) : $user['banner'];
            }

            $reelData = [];
            $reelData['per_page'] = setting('site.videos_per_reel_page');

            $reels = Reels::orderByRaw('FIELD(`reels`.`id`, ' . $currentReel['id'] . ') DESC');

            $reelData['current_page'] = 1;

            if ($request->has('page'))
                $reelData['current_page'] = $request->page;

            $cachedVarNameParts = 'reels_' . trim($slug) . '_' . $slugArray[1] . '_' . $reelData['current_page'] . '_' . $orderBy;

            if (strpos($routeURI, 'account') !== FALSE || strpos($routeURI, 'author') !== FALSE) {
                $reels = $reels
                    ->where('reels.user_id', '=', $currentReel['user_id']);
                $cachedVarNameParts .= '_' . $currentReel['user_id'];
            }

            if (strpos($routeURI, 'account') === FALSE) {
                $reels = $reels
                    ->where('public', '=', 1);
            }

            $reelData['path'] = URL::current();

            if (!empty ($preferences['categories'])) {
                $reels = $reels
                    ->leftJoin('category_reels', 'category_reels.reel_id', '=', 'reels.id')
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
                        ->get(['reels.id', 'title', 'reels.slug', 'reel_path', 'preview', 'reels.user_id', 'reels.created_at', 'reels.views', 'likes_percent'])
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

                $idsForUpdate = [];

                foreach ($reelData['data'] as $key => $reel) {
                    $idsForUpdate[$key] = $reelData['data'][$key]['id'];
                }

                if (!empty($idsForUpdate)) {
                    $reelsCategories = Categories::whereIn('category_reels.reel_id', $idsForUpdate)
                        ->join('category_reels', 'category_reels.category_id', '=', 'categories.id')
                        ->select('reel_id', DB::raw('group_concat(concat(`category_name`, "|", `category_slug`, `seo_slug`)) as categories_data'))
                        ->groupBy('reel_id')
                        ->orderBy('reel_id')
                        ->orderBy('category_name', 'ASC')
                        ->get()
                        ->toArray();

                    foreach ($reelsCategories as $reelsCategory) {
                        $reelsCategory['categories_data'] = explode(',', $reelsCategory['categories_data']);
                        $reelsCategory['categories_data'] = array_slice($reelsCategory['categories_data'], 0, 10);

                        foreach ($reelsCategory['categories_data'] as $categories_datum) {
                            $categories_datum = explode('|', $categories_datum);

                            if (array_key_exists(1, $categories_datum)) {
                                $keyForAddCats = array_search($reelsCategory['reel_id'], $idsForUpdate);

                                $reelData['data'][$keyForAddCats]['categories'][] = [
                                    'category_name' => $categories_datum[0],
                                    'category_slug' => ((array_key_exists(2, $categories_datum) && $categories_datum[2]) ? $categories_datum[2] : $categories_datum[1]),
                                ];
                            }
                        }
                    }

                    $reelsTags = Tags::whereIn('tag_reels.reel_id', $idsForUpdate)
                        ->join('tag_reels', 'tag_reels.tag_id', '=', 'tags.id')
                        ->select('reel_id', DB::raw('group_concat(concat(`tag`, "|", `slug`)) as tags_data'))
                        ->groupBy('reel_id')
                        ->orderBy('reel_id')
                        ->orderBy('tag', 'ASC')
                        ->get()
                        ->toArray();

                    foreach ($reelsTags as $reelsTag) {
                        $reelsTag['tags_data'] = explode(',', $reelsTag['tags_data']);
                        $reelsTag['tags_data'] = array_slice($reelsTag['tags_data'], 0, 10);

                        foreach ($reelsTag['tags_data'] as $tags_datum) {
                            $tags_datum = explode('|', $tags_datum);

                            if (array_key_exists(1, $tags_datum)) {
                                $keyForAddTags = array_search($reelsTag['reel_id'], $idsForUpdate);

                                $reelData['data'][$keyForAddTags]['tags'][] = [
                                    'tag' => ucfirst(str_replace('_', ' ', $tags_datum[0])),
                                    'slug' => $tags_datum[1],
                                ];
                            }
                        }
                    }

                    $reelsPornstars = User::whereIn('reels_users.reel_id', $idsForUpdate)
                        ->join('reels_users', 'reels_users.user_id', '=', 'users.id')
                        ->select('reel_id', DB::raw('group_concat(concat(`name`, "|", `slug`, "|", `avatar`)) as pornstars_data'))
                        ->groupBy('reel_id')
                        ->orderBy('reel_id')
                        ->orderBy('name', 'ASC')
                        ->get()
                        ->toArray();

                    foreach ($reelsPornstars as $reelsPornstar) {
                        $reelsPornstar['pornstars_data'] = explode(',', $reelsPornstar['pornstars_data']);
                        $reelsPornstar['pornstars_data'] = array_slice($reelsPornstar['pornstars_data'], 0, 10);

                        foreach ($reelsPornstar['pornstars_data'] as $pornstars_datum) {
                            $pornstars_datum = explode('|', $pornstars_datum);

                            $keyForAddPornstars = array_search($reelsPornstar['reel_id'], $idsForUpdate);

                            $reelData['data'][$keyForAddPornstars]['pornstars'][] = [
                                'name' => ucfirst(str_replace('_', ' ', $pornstars_datum[0])),
                                'slug' => $pornstars_datum[1],
                                'avatar' => Storage::disk('public')
                                    ->url($pornstars_datum[2]),
                            ];
                        }
                    }
                }

                Redis::setex('reelData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($reelData));
            }

            $idsForUpdate = $extraTablesReelIds = $extraTablesUserIds = $reelUserDataRelated = $reelLikesDataRelated = $reelLikesTwoDataRelated = $reelFavoritesDataRelated = $reelFavoritesTwoDataRelated = $reelFollowersDataRelated = $reelFollowersTwoDataRelated = $reelCommentsDataRelated = [];

            foreach ($reelData['data'] as $reelDatum) {
                $extraTablesReelIds[] = $reelDatum['id'];

                if ($reelDatum['user_id'])
                    $extraTablesUserIds[] = $reelDatum['user_id'];
            }

            $extraTablesReelIds = array_unique($extraTablesReelIds);
            $extraTablesUserIds = array_unique($extraTablesUserIds);

            $reelUserData = User::whereIn('users.id', $extraTablesUserIds)
                ->get(['users.id as user_id', 'role_id', 'users.name as user_name', 'slug as user_slug', 'avatar', DB::raw('0 as `creator`'), DB::raw('0 as `external_creator`')])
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
                ->groupBy('reel_id')
                ->get(['reel_id', DB::raw('count(distinct `user_id`) as `likes`')])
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

            $reelsCommentsData = ReelsComments::whereIn('reel_id', $extraTablesReelIds)
                ->groupBy('reel_id')
                ->get(['reel_id', DB::raw('count(distinct `id`) as `num_comments`')])
                ->toArray();

            foreach ($reelsCommentsData as $reelCommentsDatum) {
                $key = $reelCommentsDatum['reel_id'];
                unset($reelCommentsDatum['reel_id']);
                $reelCommentsDataRelated[$key] = $reelCommentsDatum;
            }

            foreach ($reelData['data'] as $key => $reel) {
                if (array_key_exists($reelData['data'][$key]['user_id'], $reelUserDataRelated)) {
                    $reelData['data'][$key] = array_merge($reelData['data'][$key], $reelUserDataRelated[$reelData['data'][$key]['user_id']]);
                } else {
                    $reelData['data'][$key]['user_name'] = $reelData['data'][$key]['user_slug'] = $reelData['data'][$key]['avatar'] = NULL;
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

                if (array_key_exists($reelData['data'][$key]['id'], $reelCommentsDataRelated)) {
                    $reelData['data'][$key] = array_merge($reelData['data'][$key], $reelCommentsDataRelated[$reelData['data'][$key]['id']]);
                } else {
                    $reelData['data'][$key]['num_comments'] = 0;
                }

                $reelData['data'][$key]['categories'] = $reelData['data'][$key]['tags'] = $reelData['data'][$key]['pornstars'] = [];

                $idsForUpdate[$key] = $reelData['data'][$key]['id'];

                $reelData['data'][$key]['path'] = Storage::disk('public')->url($reelData['data'][$key]['reel_path']);
                $reelData['data'][$key]['preview'] = Storage::disk('public')->url($reelData['data'][$key]['preview']);

                $reelData['data'][$key]['comments']['data'] = [];

                $reelData['data'][$key]['likes'] = viewsFormat((int)$reelData['data'][$key]['likes']);
                $reelData['data'][$key]['views'] = viewsFormat((int)$reelData['data'][$key]['views']);

                $now = date_create(date('Y-m-d'));
                $reelData['data'][$key]['created_ago'] = createdAtFormat($reelData['data'][$key]['created_at'], $now);

                if ($reelData['data'][$key]['user_id']) {
                    $reelData['data'][$key]['author'] = [
                        'id' => $reelData['data'][$key]['user_id'],
                        'name' => $reelData['data'][$key]['user_name'],
                        'slug' => $reelData['data'][$key]['user_slug'],
                        'videos' => Videos::where([
                            'public' => 1,
                            'user_id' => $reelData['data'][$key]['user_id'],
                        ])
                            ->count('id'),
                        'reels' => Reels::where([
                            'public' => 1,
                            'user_id' => $reelData['data'][$key]['user_id'],
                        ])
                            ->count('id'),
                        'followers' => Followers::where([
                            'user_id' => $reelData['data'][$key]['user_id'],
                        ])
                            ->count('follower_id'),
                        'avatar' => $reelData['data'][$key]['avatar'] ? Storage::disk('public')
                            ->url($reelData['data'][$key]['avatar']) : $reelData['data'][$key]['avatar']
                    ];
                }
            }

            if (!empty($idsForUpdate)) {
                $reelsCommentSubquery = ReelsComments::select('id', 'reel_id', 'created_at', 'comment', 'user_id', DB::raw('row_number() over (partition by reel_id order by `' . $orderBy . '` desc, `id` desc) rn'));

                $reelsComments = Reels::whereIn('reels.id', $idsForUpdate)
                    ->where('rn', '<=', setting('site.reel_comments_per_scroll'))
                    ->leftJoinSub($reelsCommentSubquery, 'cr', function ($join) {
                        $join->on('cr.reel_id', '=', 'reels.id');
                    })
                    ->leftJoin('users', 'users.id', '=', 'cr.user_id')
                    ->orderBy('cr.reel_id', 'DESC')
                    ->orderBy('rn')
                    ->get(['cr.reel_id', 'users.avatar', 'users.name', 'users.slug', 'cr.created_at', 'cr.comment'])
                    ->toArray();

                foreach ($reelsComments as $reelsComment) {
                    $keyForAddCats = array_search($reelsComment['reel_id'], $idsForUpdate);

                    $reelData['data'][$keyForAddCats]['comments']['data'][] = $reelsComment;
                }

                $now = date_create(date('Y-m-d'));

                foreach ($reelData['data'] as $key => $reelDatum) {
                    if (array_key_exists('data', $reelDatum['comments'])) {
                        foreach ($reelDatum['comments']['data'] as $ckey => $comment) {
                            $reelData['data'][$key]['comments']['data'][$ckey]['created_ago'] = createdAtFormat($comment['created_at'], $now);

                            if ($comment['avatar'])
                                $reelData['data'][$key]['comments']['data'][$ckey]['avatar'] = Storage::disk('public')->url('') . $comment['avatar'];

                            $reelData['data'][$key]['comments']['data_reversed'] = array_reverse($reelData['data'][$key]['comments']['data']);
                        }
                    }
                }
            }

            $viewData = compact('reelData', 'user');

            return response()->json($viewData);
        } else {
            $filter = '';

            if (!is_null($request->filter))
                $filter = $request->filter;

            $pageTitle = $title . ' - ' . setting('site.title');
            $pageDescription = setting('site.description');
            $pageKeywords = setting('site.keywords');

            $viewData = compact('pageTitle', 'pageDescription', 'pageKeywords', 'filter', 'preferences', 'user', 'user_id');

            if (isset($isPopular))
                $viewData['isPopular'] = $isPopular;

            return view('video.reel', $viewData);
        }
    }

    public function authorPage($slug, Request $request) {
        $slugArray = preg_split('/-(?=\d+$)/iu', $slug, -1, PREG_SPLIT_NO_EMPTY);

        if (!array_key_exists(1, $slugArray) || (array_key_exists(1, $slugArray) && !preg_match(Pattern::POSITIVE_NUMBER, $slugArray[1])))
            abort(404);

        $route = Route::current()->parametersWithoutNulls();

        $orderBy = $rOrderBy = 'created_at';

        if (array_key_exists('slugData', $route)) {
            $route = explode('/', $route['slugData']);
            if (
                (
                    array_key_exists(0, $route)
                    &&
                    !in_array($route[0], ['newest-videos', 'longest-videos', 'popular-videos', 'top-rated-videos', 'newest-reels', 'popular-reels', 'top-rated-reels', 'page'])
                )
                ||
                (
                    array_key_exists(1, $route)
                    &&
                    !in_array($route[1], ['newest-reels', 'popular-reels', 'top-rated-reels', 'page'])
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[1])
                )
                ||
                (
                    array_key_exists(2, $route)
                    &&
                    $route[2] !='page'
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[2])
                )
                ||
                (
                    array_key_exists(3, $route)
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[3])
                )
            ) {
                abort(404);
            }

            if (in_array($route[0], ['newest-videos', 'longest-videos', 'popular-videos', 'top-rated-videos'])) {
                switch ($route[0]) {
                    case 'newest-videos':
                        $request->merge([
                            'orderby' => 'created_at',
                        ]);
                        break;
                    case 'longest-videos':
                        $request->merge([
                            'orderby' => 'duration',
                        ]);
                        break;
                    case 'top-rated-videos':
                        $request->merge([
                            'orderby' => 'likes_percent',
                        ]);
                        break;
                    case 'popular-videos':
                        $request->merge([
                            'orderby' => 'views',
                        ]);
                        break;
                }
            } elseif (in_array($route[0], ['newest-reels', 'popular-reels', 'top-rated-reels'])) {
                switch ($route[0]) {
                    case 'newest-reels':
                        $request->merge([
                            'rorderby' => 'created_at',
                        ]);
                        break;
                    case 'top-rated-reels':
                        $request->merge([
                            'rorderby' => 'likes_percent',
                        ]);
                        break;
                    case 'popular-reels':
                        $request->merge([
                            'rorderby' => 'views',
                        ]);
                        break;
                }
            } elseif ($route[0] == 'page') {
                if (!array_key_exists(1, $route) || (array_key_exists(1, $route) && !preg_match(Pattern::POSITIVE_NUMBER, $route[1]))) {
                    abort(404);
                } else {
                    if ($route[1] > 1) {
                        $request->merge([
                            'page' => $route[1],
                        ]);
                    }

                    unset($route[1]);
                }
            } else {
                abort(404);
            }

            unset($route[0]);

            if (array_key_exists(1, $route)) {
                if (in_array($route[1], ['newest-reels', 'popular-reels', 'top-rated-reels'])) {
                    switch ($route[1]) {
                        case 'newest-reels':
                            $request->merge([
                                'rorderby' => 'created_at',
                            ]);
                            break;
                        case 'top-rated-reels':
                            $request->merge([
                                'rorderby' => 'likes_percent',
                            ]);
                            break;
                        case 'popular-reels':
                            $request->merge([
                                'rorderby' => 'views',
                            ]);
                            break;
                    }
                } elseif ($route[1] == 'page') {
                    if (!array_key_exists(2, $route) || (array_key_exists(2, $route) && !preg_match(Pattern::POSITIVE_NUMBER, $route[2]))) {
                        abort(404);
                    } else {
                        if ($route[2] > 1) {
                            $request->merge([
                                'page' => $route[2],
                            ]);
                        }

                        unset($route[2]);
                    }
                } else {
                    abort(404);
                }

                unset($route[1]);
            }

            if (array_key_exists(2, $route)) {
                if ($route[2] == 'page') {
                    if (!array_key_exists(3, $route) || (array_key_exists(3, $route) && !preg_match(Pattern::POSITIVE_NUMBER, $route[3]))) {
                        abort(404);
                    } else {
                        if ($route[3] > 1) {
                            $request->merge([
                                'page' => $route[3],
                            ]);
                        }

                        unset($route[3]);
                    }
                } else {
                    abort(404);
                }

                unset($route[2]);
            }

            if (!empty($route))
                abort(404);
        }

        if ($request->has('orderby') && $request->orderby)
            $orderBy = $request->orderby;

        if ($request->has('rorderby') && $request->rorderby)
            $rOrderBy = $request->rorderby;

        $loggedUser = $request->user();
        $user_id = $loggedUser ? $loggedUser->id : NULL;

        SetRoles::SetRolesSessionRedis();

        $roles = Session::get('roles');

        $preferences = GetUserPreferences::CategoriesTagsSetInRedis($user_id, $request);

        if ($maxVideos = Redis::get('maxVideos_author')) {
            Redis::expire('maxVideos_author', setting('site.redis_cache_ttl'));
        } else {
            $maxVideos = User::whereIn('role_id', $roles)
                ->max('users.views');

            Redis::setex('maxVideos_author', setting('site.redis_cache_ttl'), $maxVideos);
        }

        $user = User::where([
            'id' => $slugArray[1],
            'slug' => trim($slug)
        ])
            ->first();

        if (!($user instanceof User))
            abort(404);

        $user->views++;
        $user->save();

        if($userData = Redis::get('userdata_' . $user->id)) {
            Redis::expire('userdata_' . $user_id, setting('site.redis_cache_ttl'));
            $userData = json_decode($userData, TRUE);
        } else {
            $userData = $user
                ->toArray();

            $maxThousands = floor($maxVideos / 1000);
            $userData['rank'] = $maxThousands - floor($userData['views'] / 1000) + 1;

            $userData['views'] = viewsFormat((int)$userData['views']);
            $userData['created_at'] = date('M d, Y', strtotime($userData['created_at']));
            $userData['followers'] = viewsFormat((int)$user
                ->followers()
                ->count());

            $userData['following'] = $user
                ->following()
                ->pluck('user_id')
                ->toArray();

            $userData['creator'] = (int)$user->hasRole('creator');
            $userData['external_creator'] = (int)$user->hasRole('external_creator');

            Redis::setex('userdata_' . $user->id, setting('site.redis_cache_ttl'), json_encode($userData));
        }

        $pageTitle = $userData['name'] . ' - ' . setting('site.title');
        $pageDescription = setting('site.description');
        $pageKeywords = setting('site.keywords');
        $pageCanonical = '/author/' . trim($slug);

        if (preg_match('%/(((video)|(reel)|(favorite))s)|(following)%s', URL::current(), $tab)) {
            $tab = ltrim($tab[0], DIRECTORY_SEPARATOR);
        } else {
            $tab = 'all';
        }

        $videos = $videoData = $reels = $reelData = $favoriteVideos = $favoriteVideoData = $favoriteReels = $favoriteReelData = $followingVideos = $followingVideoData = $followingReels = $followingReelData = [];

        if (strpos(URL::current(), '/videos') !== FALSE) {
            $videoData['per_page'] = $favoriteVideoData['per_page'] = $followingVideoData['per_page'] = setting('site.videos_per_videos_page');
        } else {
            $videoData['per_page'] = $favoriteVideoData['per_page'] = $followingVideoData['per_page'] = setting('site.videos_per_page');
            $reelData['per_page'] = $favoriteReelData['per_page'] = $followingReelData['per_page'] = setting('site.videos_per_reels_page');
        }

        $videoData['current_page'] = 1;

        if ($request->has('page'))
            $videoData['current_page'] = $request->page;

        $reelData['current_page'] = 1;

        if ($request->has('page'))
            $reelData['current_page'] = $request->page;

        $cachedVarNameParts = 'author_' . $slugArray[1] . '_' . $tab . '_' . $request->page ?? 1 . '_' . $orderBy . '_' . $rOrderBy;

        if ($tab === 'all' || $tab === 'videos') {
            $videos = Videos::where('videos.user_id', '=', $userData['id'])
                ->where('public', '=', 1);

            $videoData['path'] = URL::current();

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
                    preg_match_all('/^\d.+\./imu', Storage::disk('public')->get($videoData['data'][$key]['playlist']), $mp4base, PREG_PATTERN_ORDER);
                    $mp4base = $mp4base[0];

                    preg_match_all('/(?<=x)\d+/siu', Storage::disk('public')->get($videoData['data'][$key]['playlist']), $mp4baseKeys, PREG_PATTERN_ORDER);
                    $mp4baseKeys = $mp4baseKeys[0];

                    $videosPath = pathinfo($videoData['data'][$key]['playlist'], PATHINFO_DIRNAME);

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
        }

        if ($tab === 'all' || $tab === 'reels') {
            $reels = Reels::where('reels.user_id', '=', $userData['id'])
                ->where('public', '=', 1);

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

            if ($reelData['total'] = Redis::get('reelDataTotal' . $cachedVarNameParts)) {
                Redis::expire('reelDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
            } else {
                $reelData['total'] = $reels
                    ->count('reels.id');

                Redis::setex('reelDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'), $reelData['total']);
            }

            if ($rOrderBy == 'likes_percent') {
                $reels = $reels
                    ->orderBy($rOrderBy, 'DESC');
            } else {
                $reels = $reels
                    ->orderBy('reels.' . $rOrderBy, 'DESC');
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

            if ($reelData['data']) {
                foreach ($reelData['data'] as $key => $reel) {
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
                }
            }
        }

        if ($tab === 'favorites') {
            $favoriteVideoData['current_page'] = 1;

            if ($request->has('page'))
                $favoriteVideoData['current_page'] = $request->page;

            $favoriteVideoData['path'] = URL::current();

            if (!empty ($preferences['categories'])) {
                $favoriteVideos = $favoriteVideos
                    ->leftJoin('category_videos', 'category_videos.video_id', '=', 'videos.id')
                    ->orderByRaw('FIELD(`category_id`, ' . implode(', ', $preferences['categories']) . ') DESC');

                $cachedVarNameParts .= '_' . implode(', ', $preferences['categories']);
            }

            if (!empty ($preferences['tags'])) {
                $favoriteVideos = $favoriteVideos
                    ->leftJoin('tag_videos', 'tag_videos.video_id', '=', 'videos.id')
                    ->orderByRaw('FIELD(`tag_id`, ' . implode(', ', $preferences['tags']) . ') DESC');

                $cachedVarNameParts .= '_' . implode(', ', $preferences['tags']);
            }

            if (!empty ($preferences['categories']) || !empty ($preferences['tags'])) {
                $favoriteVideos = $favoriteVideos
                    ->distinct();

                $cachedVarNameParts .= '_distinct';
            }

            if ($favoriteVideoIds = Redis::get('favoriteVideoIds' . $cachedVarNameParts)) {
                Redis::expire('favoriteVideoIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $favoriteVideoIds = json_decode($favoriteVideoIds, TRUE);
            } else {
                $favoriteVideoIds = VideosFavorites::where('user_id', '=', $userData['id'])
                    ->pluck('video_id')
                    ->toArray();

                Redis::setex('favoriteVideoIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($favoriteVideoIds));
            }

            $favoriteVideos = Videos::whereIn('videos.id', $favoriteVideoIds)
                ->where('public', '=', 1);

            if ($favoriteVideoData['total'] = Redis::get('favoriteVideoDataTotal' . $cachedVarNameParts)) {
                Redis::expire('favoriteVideoDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
            } else {
                $favoriteVideoData['total'] = $favoriteVideos
                    ->count('videos.id');

                Redis::setex('favoriteVideoDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'), $favoriteVideoData['total']);
            }

            if ($orderBy == 'random') {
                $favoriteVideos = $favoriteVideos
                    ->inRandomOrder();
            } elseif ($orderBy == 'duration') {
                $favoriteVideos = $favoriteVideos
                    ->orderByRaw("time_to_sec(IF ((duration  REGEXP '[0-9]:[0-9]+:[0-9]+'), duration, CONCAT('0:0',duration))) DESC");
            } elseif ($orderBy == 'likes_percent') {
                $favoriteVideos = $favoriteVideos
                    ->orderBy($orderBy, 'DESC');
            } else {
                $favoriteVideos = $favoriteVideos
                    ->orderBy('videos.' . $orderBy, 'DESC');
            }

            $favoriteVideos = $favoriteVideos
                ->offset(($favoriteVideoData['current_page'] - 1) * $favoriteVideoData['per_page'])
                ->limit($favoriteVideoData['per_page']);

            if ($favoriteVideoIdsFinal = Redis::get('favoriteVideoIdsFinal' . $cachedVarNameParts)) {
                Redis::expire('favoriteVideoIdsFinal' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $favoriteVideoIdsFinal = json_decode($favoriteVideoIdsFinal, TRUE);
            } else {
                $favoriteVideoIdsFinal = $favoriteVideos
                    ->pluck('videos.id')
                    ->toArray();

                Redis::setex('favoriteVideoIdsFinal' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($favoriteVideoIdsFinal));
            }

            if (!empty($favoriteVideoIdsFinal)) {
                if ($favoriteVideoData['data'] = Redis::get('favoriteVideoData' . $cachedVarNameParts)) {
                    Redis::expire('favoriteVideoData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                    $favoriteVideoData['data'] = json_decode($favoriteVideoData['data'], TRUE);
                } else {
                    $favoriteVideoData['data'] = new Videos();

                    $favoriteVideoData['data'] = $favoriteVideoData['data']
                        ->whereIn('id', $favoriteVideoIdsFinal)
                        ->orderByRaw('FIELD(`id`, ' . implode(', ', $favoriteVideoIdsFinal) . ') ASC')
                        ->get(['videos.id', 'title', 'slug', 'views', 'filter_duration', 'duration', 'playlist', 'preview', 'user_id', 'likes_percent'])
                        ->toArray();

                    Redis::setex('favoriteVideoData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($favoriteVideoData['data']));
                }
            } else {
                $favoriteVideoData['data'] = $favoriteVideoIds;
            }

            $favoriteVideos = new LengthAwarePaginator($favoriteVideoData['data'], $favoriteVideoData['total'], $favoriteVideoData['per_page'], $favoriteVideoData['current_page'], ['path' => $favoriteVideoData['path']]);
            
            if ($favoriteVideoData['data'] = Redis::get('favoriteVideoData' . $cachedVarNameParts)) {
                Redis::expire('favoriteVideoData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $favoriteVideoData['data'] = json_decode($favoriteVideoData['data'], TRUE);
            } else {
                $favoriteVideoData = $favoriteVideos->toArray();

                foreach ($favoriteVideoData['data'] as $key => $value) {
                    preg_match_all('/^\d.+\./imu', Storage::disk('public')->get($favoriteVideoData['data'][$key]['playlist']), $mp4base, PREG_PATTERN_ORDER);
                    $mp4base = $mp4base[0];

                    preg_match_all('/(?<=x)\d+/siu', Storage::disk('public')->get($favoriteVideoData['data'][$key]['playlist']), $mp4baseKeys, PREG_PATTERN_ORDER);
                    $mp4baseKeys = $mp4baseKeys[0];

                    $favoriteVideosPath = pathinfo($favoriteVideoData['data'][$key]['playlist'], PATHINFO_DIRNAME);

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

                    if (Storage::disk('public')->exists($favoriteVideosPath . DIRECTORY_SEPARATOR . 'live_preview.mp4') && (($favoriteVideoData['data'][$key]['filter_duration'] == 1 && $favoriteVideoData['data'][$key]['duration'] > '0:20') || $favoriteVideoData['data'][$key]['filter_duration'] > 1)) {
                        $content = Storage::disk('public')->get($favoriteVideosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'm3u8');

                        preg_match_all('/(?<=#EXTINF:)\d+(\.\d+)?/i', $content, $times, PREG_PATTERN_ORDER);
                        $times = $times[0];

                        if (count($times) >= 11) {
                            $favoriteVideoData['data'][$key]['live_preview'] = $favoriteVideosPath . DIRECTORY_SEPARATOR . 'live_preview.mp4';
                        } else {
                            $favoriteVideoData['data'][$key]['live_preview'] = $favoriteVideosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                        }
                    } else {
                        $favoriteVideoData['data'][$key]['live_preview'] = $favoriteVideosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                    }

                    $favoriteVideoData['data'][$key]['thumbnails'] = [];

                    if (Storage::disk('public')->exists($favoriteVideosPath . DIRECTORY_SEPARATOR . 'thumbs')) {
                        $favoriteVideoData['data'][$key]['thumbnails'] = Storage::disk('public')->files($favoriteVideosPath . DIRECTORY_SEPARATOR . 'thumbs');

                        foreach ($favoriteVideoData['data'][$key]['thumbnails'] as $num => $thumbnail) {
                            if (preg_match('%/\d+_\d+x\d+\.%su', $thumbnail) && strpos($thumbnail, '440x246') === FALSE)
                                unset($favoriteVideoData['data'][$key]['thumbnails'][$num]);
                        }

                        $tempThumbnails = $favoriteVideoData['data'][$key]['thumbnails'];

                        foreach ($favoriteVideoData['data'][$key]['thumbnails'] as $num => $thumbnail) {
                            if (!preg_match('%/\d+_\d+x\d+\.%su', $thumbnail))
                                unset($favoriteVideoData['data'][$key]['thumbnails'][$num]);
                        }

                        if (empty($favoriteVideoData['data'][$key]['thumbnails']))
                            $favoriteVideoData['data'][$key]['thumbnails'] = $tempThumbnails;

                        unset($tempThumbnails);

                        if (!empty($favoriteVideoData['data'][$key]['thumbnails'])) {
                            sort($favoriteVideoData['data'][$key]['thumbnails'], SORT_NATURAL);
                            $favoriteVideoData['data'][$key]['preview'] = $favoriteVideoData['data'][$key]['thumbnails'][array_rand($favoriteVideoData['data'][$key]['thumbnails'])];
                        }
                    }
                }

                Redis::setex('favoriteVideoData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($favoriteVideoData['data']));
            }

            $extraTablesVideoIds = $extraTablesUserIds = $favoriteVideosUserDataRelated = $favoriteVideosLikesDataRelated = $favoriteVideosLikesTwoDataRelated = $favoriteVideosFavoritesDataRelated = $favoriteVideosFavoritesTwoDataRelated = $favoriteVideosFollowersDataRelated = $favoriteVideosFollowersTwoDataRelated = [];

            foreach ($favoriteVideoData['data'] as $favoriteVideoDatum) {
                $extraTablesVideoIds[] = $favoriteVideoDatum['id'];

                if ($favoriteVideoDatum['user_id'])
                    $extraTablesUserIds[] = $favoriteVideoDatum['user_id'];
            }

            $extraTablesVideoIds = array_unique($extraTablesVideoIds);
            $extraTablesUserIds = array_unique($extraTablesUserIds);

            $favoriteVideosUserData = User::whereIn('users.id', $extraTablesUserIds)
                ->get(['users.id as user_id', 'role_id', 'users.name as user_name', 'slug as user_slug', DB::raw('0 as `creator`'), DB::raw('0 as `external_creator`')])
                ->toArray();

            foreach ($favoriteVideosUserData as $favoriteVideosUserDatum) {
                foreach ($roles as $name => $role_id) {
                    if ($role_id === $favoriteVideosUserDatum['role_id'])
                        $favoriteVideosUserDatum[$name] = 1;
                }

                $key = $favoriteVideosUserDatum['user_id'];
                unset($favoriteVideosUserDatum['user_id'], $favoriteVideosUserDatum['role_id']);
                $favoriteVideosUserDataRelated[$key] = $favoriteVideosUserDatum;
            }

            $favoriteVideosLikesData = VideosLikes::whereIn('video_id', $extraTablesVideoIds)
                ->groupBy('video_id')
                ->get(['video_id', DB::raw('count(distinct `videos_likes`.`user_id`) as `likes`')])
                ->toArray();

            foreach ($favoriteVideosLikesData as $videoLikesDatum) {
                $key = $videoLikesDatum['video_id'];
                unset($videoLikesDatum['video_id']);
                $videoLikesDataRelated[$key] = $videoLikesDatum;
            }

            $favoriteVideosLikesTwoData = VideosLikes::whereIn('video_id', $extraTablesVideoIds)
                ->where('user_id', '=', (int)$user_id)
                ->groupBy('video_id')
                ->get(['video_id', DB::raw('count(distinct `video_id`) as `liked`')])
                ->toArray();

            foreach ($favoriteVideosLikesTwoData as $videoLikesDatum) {
                $key = $videoLikesDatum['video_id'];
                unset($videoLikesDatum['video_id']);
                $videoLikesTwoDataRelated[$key] = $videoLikesDatum;
            }

            $favoriteVideosFavoritesData = VideosFavorites::whereIn('video_id', $extraTablesVideoIds)
                ->groupBy('video_id')
                ->get(['video_id', DB::raw('count(distinct `user_id`) as `favorites`')])
                ->toArray();

            foreach ($favoriteVideosFavoritesData as $videoFavoritesDatum) {
                $key = $videoFavoritesDatum['video_id'];
                unset($videoFavoritesDatum['video_id']);
                $videoFavoritesDataRelated[$key] = $videoFavoritesDatum;
            }

            $favoriteVideosFavoritesTwoData = VideosFavorites::whereIn('video_id', $extraTablesVideoIds)
                ->where('user_id', '=', (int)$user_id)
                ->groupBy('video_id')
                ->get(['video_id', DB::raw('count(distinct `video_id`) as `favorite`')])
                ->toArray();

            foreach ($favoriteVideosFavoritesTwoData as $videoFavoritesDatum) {
                $key = $videoFavoritesDatum['video_id'];
                unset($videoFavoritesDatum['video_id']);
                $videoFavoritesTwoDataRelated[$key] = $videoFavoritesDatum;
            }

            $favoriteVideosFollowersData = Followers::whereIn('user_id', $extraTablesUserIds)
                ->groupBy('user_id')
                ->get(['user_id', DB::raw('count(distinct `follower_id`) as `followers`')])
                ->toArray();

            foreach ($favoriteVideosFollowersData as $videoFollowersDatum) {
                $key = $videoFollowersDatum['user_id'];
                unset($videoFollowersDatum['user_id']);
                $videoFollowersDataRelated[$key] = $videoFollowersDatum;
            }

            $favoriteVideosFollowersTwoData = Followers::whereIn('user_id', $extraTablesUserIds)
                ->where('follower_id', '=', (int)$user_id)
                ->groupBy('user_id')
                ->get(['user_id', DB::raw('count(distinct `follower_id`) as `following`')])
                ->toArray();

            foreach ($favoriteVideosFollowersTwoData as $videoFollowersDatum) {
                $key = $videoFollowersDatum['user_id'];
                unset($videoFollowersDatum['user_id']);
                $videoFollowersTwoDataRelated[$key] = $videoFollowersDatum;
            }

            foreach ($favoriteVideoData['data'] as $key => $value) {
                if (array_key_exists($favoriteVideoData['data'][$key]['user_id'], $favoriteVideosUserDataRelated)) {
                    $favoriteVideoData['data'][$key] = array_merge($favoriteVideoData['data'][$key], $favoriteVideosUserDataRelated[$favoriteVideoData['data'][$key]['user_id']]);
                } else {
                    $favoriteVideoData['data'][$key]['user_name'] = $favoriteVideoData['data'][$key]['user_slug'] = NULL;
                    $favoriteVideoData['data'][$key]['creator'] = $favoriteVideoData['data'][$key]['external_creator'] = 0;
                }

                if (array_key_exists($favoriteVideoData['data'][$key]['id'], $favoriteVideosLikesDataRelated)) {
                    $favoriteVideoData['data'][$key] = array_merge($favoriteVideoData['data'][$key], $favoriteVideosLikesDataRelated[$favoriteVideoData['data'][$key]['id']]);
                } else {
                    $favoriteVideoData['data'][$key]['likes'] = 0;
                }

                if (array_key_exists($favoriteVideoData['data'][$key]['id'], $favoriteVideosLikesTwoDataRelated)) {
                    $favoriteVideoData['data'][$key] = array_merge($favoriteVideoData['data'][$key], $favoriteVideosLikesTwoDataRelated[$favoriteVideoData['data'][$key]['id']]);
                } else {
                    $favoriteVideoData['data'][$key]['liked'] = 0;
                }

                if (array_key_exists($favoriteVideoData['data'][$key]['id'], $favoriteVideosFavoritesDataRelated)) {
                    $favoriteVideoData['data'][$key] = array_merge($favoriteVideoData['data'][$key], $favoriteVideosFavoritesDataRelated[$favoriteVideoData['data'][$key]['id']]);
                } else {
                    $favoriteVideoData['data'][$key]['favorites'] = 0;
                }

                if (array_key_exists($favoriteVideoData['data'][$key]['id'], $favoriteVideosFavoritesTwoDataRelated)) {
                    $favoriteVideoData['data'][$key] = array_merge($favoriteVideoData['data'][$key], $favoriteVideosFavoritesTwoDataRelated[$favoriteVideoData['data'][$key]['id']]);
                } else {
                    $favoriteVideoData['data'][$key]['favorite'] = 0;
                }

                if (array_key_exists($favoriteVideoData['data'][$key]['user_id'], $favoriteVideosFollowersDataRelated)) {
                    $favoriteVideoData['data'][$key] = array_merge($favoriteVideoData['data'][$key], $favoriteVideosFollowersDataRelated[$favoriteVideoData['data'][$key]['user_id']]);
                } else {
                    $favoriteVideoData['data'][$key]['followers'] = 0;
                }

                if (array_key_exists($favoriteVideoData['data'][$key]['user_id'], $favoriteVideosFollowersTwoDataRelated)) {
                    $favoriteVideoData['data'][$key] = array_merge($favoriteVideoData['data'][$key], $favoriteVideosFollowersTwoDataRelated[$favoriteVideoData['data'][$key]['user_id']]);
                } else {
                    $favoriteVideoData['data'][$key]['following'] = 0;
                }

                $favoriteVideoData['data'][$key]['likes'] = viewsFormat((int)$favoriteVideoData['data'][$key]['likes']);
                $favoriteVideoData['data'][$key]['views'] = viewsFormat((int)$favoriteVideoData['data'][$key]['views']);
                $favoriteVideoData['data'][$key]['favorites'] = viewsFormat((int)$favoriteVideoData['data'][$key]['favorites']);
                $favoriteVideoData['data'][$key]['followers'] = viewsFormat((int)$favoriteVideoData['data'][$key]['followers']);
            }

            if ($favoriteReelIds = Redis::get('favoriteReelIds' . $cachedVarNameParts)) {
                Redis::expire('favoriteReelIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $favoriteReelIds = json_decode($favoriteReelIds, TRUE);
            } else {
                $favoriteReelIds = ReelsFavorites::where('user_id', '=', $userData['id'])
                    ->pluck('reel_id')
                    ->toArray();

                Redis::setex('favoriteReelIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($favoriteReelIds));
            }

            $favoriteReels = Reels::whereIn('reels.id', $favoriteReelIds)
                ->where('public', '=', 1);

            if (!empty ($preferences['categories'])) {
                $favoriteReels = $favoriteReels
                    ->leftJoin('category_reels', 'category_reels.reel_id', '=', 'reels.id')
                    ->orderByRaw('FIELD(`category_id`, ' . implode(', ', $preferences['categories']) . ') DESC');

                $cachedVarNameParts .= '_' . implode(', ', $preferences['categories']);
            }

            if (!empty ($preferences['tags'])) {
                $favoriteReels = $favoriteReels
                    ->leftJoin('tag_reels', 'tag_reels.reel_id', '=', 'reels.id')
                    ->orderByRaw('FIELD(`tag_id`, ' . implode(', ', $preferences['tags']) . ') DESC');

                $cachedVarNameParts .= '_' . implode(', ', $preferences['tags']);
            }

            if (!empty ($preferences['categories']) || !empty ($preferences['tags'])) {
                $favoriteReels = $favoriteReels
                    ->distinct();

                $cachedVarNameParts .= '_distinct';
            }

            if ($favoriteReelData['total'] = Redis::get('favoriteReelDataTotal' . $cachedVarNameParts)) {
                Redis::expire('favoriteReelDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
            } else {
                $favoriteReelData['total'] = $favoriteReels
                    ->count('reels.id');

                Redis::setex('favoriteReelDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'), $favoriteReelData['total']);
            }

            $favoriteReelData['current_page'] = 1;

            if ($request->has('page'))
                $favoriteReelData['current_page'] = $request->page;

            $favoriteReelData['path'] = URL::current();

            if ($rOrderBy == 'likes_percent') {
                $favoriteReels = $favoriteReels
                    ->orderBy($rOrderBy, 'DESC');
            } else {
                $favoriteReels = $favoriteReels
                    ->orderBy('reels.' . $rOrderBy, 'DESC');
            }

            $favoriteReels = $favoriteReels
                ->offset(($favoriteReelData['current_page'] - 1) * $favoriteReelData['per_page'])
                ->limit($favoriteReelData['per_page']);

            if ($favoriteReelIdsFinal = Redis::get('favoriteReelIdsFinal' . $cachedVarNameParts)) {
                Redis::expire('favoriteReelIdsFinal' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $favoriteReelIdsFinal = json_decode($favoriteReelIdsFinal, TRUE);
            } else {
                $favoriteReelIdsFinal = $favoriteReels
                    ->pluck('reels.id')
                    ->toArray();

                Redis::setex('favoriteReelIdsFinal' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($favoriteReelIdsFinal));
            }

            if (!empty($favoriteReelIdsFinal)) {
                if ($favoriteVideoData['data'] = Redis::get('favoriteVideoData' . $cachedVarNameParts)) {
                    Redis::expire('favoriteVideoData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                    $favoriteVideoData['data'] = json_decode($favoriteVideoData['data'], TRUE);
                } else {
                    $favoriteReelData['data'] = new Reels();

                    $favoriteReelData['data'] = $favoriteReelData['data']
                        ->whereIn('id', $favoriteReelIdsFinal)
                        ->orderByRaw('FIELD(`id`, ' . implode(', ', $favoriteReelIdsFinal) . ') ASC')
                        ->get(['reels.id', 'title', 'reels.slug', 'reel_path', 'preview', 'reels.user_id', 'reels.views', 'likes_percent'])
                        ->toArray();

                    Redis::setex('favoriteVideoData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($favoriteVideoData['data']));
                }
            } else {
                $favoriteReelData['data'] = $favoriteReelIds;
            }

            $favoriteReels = new LengthAwarePaginator($favoriteReelData['data'], $favoriteReelData['total'], $favoriteReelData['per_page'], $favoriteReelData['current_page'], ['path' => $favoriteReelData['path']]);

            if ($favoriteReelData['data'] = Redis::get('favoriteReelData' . $cachedVarNameParts)) {
                Redis::expire('favoriteReelData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $favoriteReelData['data'] = json_decode($favoriteReelData['data'], TRUE);
            } else {
                $favoriteReelData = $favoriteReels->toArray();

                Redis::setex('favoriteReelData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($favoriteReelData['data']));
            }

            $extraTablesReelIds = $extraTablesUserIds = $favoriteReelsUserDataRelated = $favoriteReelsLikesDataRelated = $favoriteReelsLikesTwoDataRelated = $favoriteReelsFavoritesDataRelated = $favoriteReelsFavoritesTwoDataRelated = $favoriteReelsFollowersDataRelated = $favoriteReelsFollowersTwoDataRelated = [];

            foreach ($favoriteReelData['data'] as $favoriteReelDatum) {
                $extraTablesReelIds[] = $favoriteReelDatum['id'];

                if ($favoriteReelDatum['user_id'])
                    $extraTablesUserIds[] = $favoriteReelDatum['user_id'];
            }

            $extraTablesReelIds = array_unique($extraTablesReelIds);
            $extraTablesUserIds = array_unique($extraTablesUserIds);

            $favoriteReelsUserData = User::whereIn('users.id', $extraTablesUserIds)
                ->get(['users.id as user_id', 'role_id', 'users.name as user_name', 'slug as user_slug', DB::raw('0 as `creator`'), DB::raw('0 as `external_creator`')])
                ->toArray();

            foreach ($favoriteReelsUserData as $favoriteReelsUserDatum) {
                foreach ($roles as $name => $role_id) {
                    if ($role_id === $favoriteReelsUserDatum['role_id'])
                        $favoriteReelsUserDatum[$name] = 1;
                }

                $key = $favoriteReelsUserDatum['user_id'];
                unset($favoriteReelsUserDatum['user_id'], $favoriteReelsUserDatum['role_id']);
                $favoriteReelsUserDataRelated[$key] = $favoriteReelsUserDatum;
            }

            $favoriteReelsLikesData = ReelsLikes::whereIn('reel_id', $extraTablesReelIds)
                ->join('reels', 'reels.id', '=', 'reels_likes.reel_id')
                ->groupBy('reel_id')
                ->get(['reel_id', DB::raw('count(distinct `reels_likes`.`user_id`) as `likes`')])
                ->toArray();

            foreach ($favoriteReelsLikesData as $reelLikesDatum) {
                $key = $reelLikesDatum['reel_id'];
                unset($reelLikesDatum['reel_id']);
                $reelLikesDataRelated[$key] = $reelLikesDatum;
            }

            $favoriteReelsLikesTwoData = ReelsLikes::whereIn('reel_id', $extraTablesReelIds)
                ->where('user_id', '=', (int)$user_id)
                ->groupBy('reel_id')
                ->get(['reel_id', DB::raw('count(distinct `reel_id`) as `liked`')])
                ->toArray();

            foreach ($favoriteReelsLikesTwoData as $reelLikesDatum) {
                $key = $reelLikesDatum['reel_id'];
                unset($reelLikesDatum['reel_id']);
                $reelLikesTwoDataRelated[$key] = $reelLikesDatum;
            }

            $favoriteReelsFavoritesData = ReelsFavorites::whereIn('reel_id', $extraTablesReelIds)
                ->groupBy('reel_id')
                ->get(['reel_id', DB::raw('count(distinct `user_id`) as `favorites`')])
                ->toArray();

            foreach ($favoriteReelsFavoritesData as $reelFavoritesDatum) {
                $key = $reelFavoritesDatum['reel_id'];
                unset($reelFavoritesDatum['reel_id']);
                $reelFavoritesDataRelated[$key] = $reelFavoritesDatum;
            }

            $favoriteReelsFavoritesTwoData = ReelsFavorites::whereIn('reel_id', $extraTablesReelIds)
                ->where('user_id', '=', (int)$user_id)
                ->groupBy('reel_id')
                ->get(['reel_id', DB::raw('count(distinct `reel_id`) as `favorite`')])
                ->toArray();

            foreach ($favoriteReelsFavoritesTwoData as $reelFavoritesDatum) {
                $key = $reelFavoritesDatum['reel_id'];
                unset($reelFavoritesDatum['reel_id']);
                $reelFavoritesTwoDataRelated[$key] = $reelFavoritesDatum;
            }

            $favoriteReelsFollowersData = Followers::whereIn('user_id', $extraTablesUserIds)
                ->groupBy('user_id')
                ->get(['user_id', DB::raw('count(distinct `follower_id`) as `followers`')])
                ->toArray();

            foreach ($favoriteReelsFollowersData as $reelFollowersDatum) {
                $key = $reelFollowersDatum['user_id'];
                unset($reelFollowersDatum['user_id']);
                $reelFollowersDataRelated[$key] = $reelFollowersDatum;
            }

            $favoriteReelsFollowersTwoData = Followers::whereIn('user_id', $extraTablesUserIds)
                ->where('follower_id', '=', (int)$user_id)
                ->groupBy('user_id')
                ->get(['user_id', DB::raw('count(distinct `follower_id`) as `following`')])
                ->toArray();

            foreach ($favoriteReelsFollowersTwoData as $reelFollowersDatum) {
                $key = $reelFollowersDatum['user_id'];
                unset($reelFollowersDatum['user_id']);
                $reelFollowersTwoDataRelated[$key] = $reelFollowersDatum;
            }

            if ($favoriteReelData['data']) {
                foreach ($favoriteReelData['data'] as $key => $favoriteReel) {
                    if (array_key_exists($favoriteReelData['data'][$key]['user_id'], $favoriteReelsUserDataRelated)) {
                        $favoriteReelData['data'][$key] = array_merge($favoriteReelData['data'][$key], $favoriteReelsUserDataRelated[$favoriteReelData['data'][$key]['user_id']]);
                    } else {
                        $favoriteReelData['data'][$key]['user_name'] = $favoriteReelData['data'][$key]['user_slug'] = NULL;
                        $favoriteReelData['data'][$key]['creator'] = $favoriteReelData['data'][$key]['external_creator'] = 0;
                    }

                    if (array_key_exists($favoriteReelData['data'][$key]['id'], $favoriteReelsLikesDataRelated)) {
                        $favoriteReelData['data'][$key] = array_merge($favoriteReelData['data'][$key], $favoriteReelsLikesDataRelated[$favoriteReelData['data'][$key]['id']]);
                    } else {
                        $favoriteReelData['data'][$key]['likes'] = 0;
                    }

                    if (array_key_exists($favoriteReelData['data'][$key]['id'], $favoriteReelsLikesTwoDataRelated)) {
                        $favoriteReelData['data'][$key] = array_merge($favoriteReelData['data'][$key], $favoriteReelsLikesTwoDataRelated[$favoriteReelData['data'][$key]['id']]);
                    } else {
                        $favoriteReelData['data'][$key]['liked'] = 0;
                    }

                    if (array_key_exists($favoriteReelData['data'][$key]['id'], $favoriteReelsFavoritesDataRelated)) {
                        $favoriteReelData['data'][$key] = array_merge($favoriteReelData['data'][$key], $favoriteReelsFavoritesDataRelated[$favoriteReelData['data'][$key]['id']]);
                    } else {
                        $favoriteReelData['data'][$key]['favorites'] = 0;
                    }

                    if (array_key_exists($favoriteReelData['data'][$key]['id'], $favoriteReelsFavoritesTwoDataRelated)) {
                        $favoriteReelData['data'][$key] = array_merge($favoriteReelData['data'][$key], $favoriteReelsFavoritesTwoDataRelated[$favoriteReelData['data'][$key]['id']]);
                    } else {
                        $favoriteReelData['data'][$key]['favorite'] = 0;
                    }

                    if (array_key_exists($favoriteReelData['data'][$key]['user_id'], $favoriteReelsFollowersDataRelated)) {
                        $favoriteReelData['data'][$key] = array_merge($favoriteReelData['data'][$key], $favoriteReelsFollowersDataRelated[$favoriteReelData['data'][$key]['user_id']]);
                    } else {
                        $favoriteReelData['data'][$key]['followers'] = 0;
                    }

                    if (array_key_exists($favoriteReelData['data'][$key]['user_id'], $favoriteReelsFollowersTwoDataRelated)) {
                        $favoriteReelData['data'][$key] = array_merge($favoriteReelData['data'][$key], $favoriteReelsFollowersTwoDataRelated[$favoriteReelData['data'][$key]['user_id']]);
                    } else {
                        $favoriteReelData['data'][$key]['following'] = 0;
                    }

                    $favoriteReelData['data'][$key]['likes'] = viewsFormat((int)$favoriteReelData['data'][$key]['likes']);
                    $favoriteReelData['data'][$key]['views'] = viewsFormat((int)$favoriteReelData['data'][$key]['views']);
                    $favoriteReelData['data'][$key]['favorites'] = viewsFormat((int)$favoriteReelData['data'][$key]['favorites']);
                    $favoriteReelData['data'][$key]['followers'] = viewsFormat((int)$favoriteReelData['data'][$key]['followers']);
                }
            }
        }

        if ($tab === 'following') {
            $followingVideos = Videos::whereIn('videos.user_id', $userData['following'])
                ->where('public', '=', 1);

            $followingVideoData['current_page'] = 1;

            if ($request->has('page'))
                $followingVideoData['current_page'] = $request->page;

            $followingVideoData['path'] = URL::current();

            if (!empty ($preferences['categories'])) {
                $followingVideos = $followingVideos
                    ->leftJoin('category_videos', 'category_videos.video_id', '=', 'videos.id')
                    ->orderByRaw('FIELD(`category_id`, ' . implode(', ', $preferences['categories']) . ') DESC');

                $cachedVarNameParts .= '_' . implode(', ', $preferences['categories']);
            }

            if (!empty ($preferences['tags'])) {
                $followingVideos = $followingVideos
                    ->leftJoin('tag_videos', 'tag_videos.video_id', '=', 'videos.id')
                    ->orderByRaw('FIELD(`tag_id`, ' . implode(', ', $preferences['tags']) . ') DESC');

                $cachedVarNameParts .= '_' . implode(', ', $preferences['tags']);
            }

            if (!empty ($preferences['categories']) || !empty ($preferences['tags'])) {
                $followingVideos = $followingVideos
                    ->distinct();

                $cachedVarNameParts .= '_distinct';
            }

            if($followingVideoData['total'] = Redis::get('followingVideoDataTotal' . $cachedVarNameParts)) {
                Redis::expire('followingVideoDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
            } else {
                $followingVideoData['total'] = $followingVideos
                    ->count('videos.id');

                Redis::setex('followingVideoDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'), $followingVideoData['total']);
            }

            if ($orderBy == 'random') {
                $followingVideos = $followingVideos
                    ->inRandomOrder();
            } elseif ($orderBy == 'duration') {
                $followingVideos = $followingVideos
                    ->orderByRaw("time_to_sec(IF ((duration  REGEXP '[0-9]:[0-9]+:[0-9]+'), duration, CONCAT('0:0',duration))) DESC");
            } elseif ($orderBy == 'likes_percent') {
                $followingVideos = $followingVideos
                    ->orderBy($orderBy, 'DESC');
            } else {
                $followingVideos = $followingVideos
                    ->orderBy('videos.' . $orderBy, 'DESC');
            }

            $followingVideos = $followingVideos
                ->offset(($followingVideoData['current_page'] - 1) * $followingVideoData['per_page'])
                ->limit($followingVideoData['per_page']);

            if ($followingVideoIds = Redis::get('followingVideoIds' . $cachedVarNameParts)) {
                Redis::expire('followingVideoIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $followingVideoIds = json_decode($followingVideoIds, TRUE);
            } else {
                $followingVideoIds = $followingVideos
                    ->pluck('videos.id')
                    ->toArray();

                Redis::setex('followingVideoIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($followingVideoIds));
            }

            if (!empty($followingVideoIds)) {
                if ($followingVideoData['data'] = Redis::get('followingVideoDataData' . $cachedVarNameParts)) {
                    Redis::expire('followingVideoDataData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                    $followingVideoData['data'] = json_decode($followingVideoData['data'], TRUE);
                } else {
                    $followingVideoData['data'] = new Videos();

                    $followingVideoData['data'] = $followingVideoData['data']
                        ->whereIn('id', $followingVideoIds)
                        ->orderByRaw('FIELD(`id`, ' . implode(', ', $followingVideoIds) . ') ASC')
                        ->get(['videos.id', 'title', 'slug', 'views', 'filter_duration', 'duration', 'playlist', 'preview', 'user_id', 'likes_percent'])
                        ->toArray();

                    Redis::setex('followingVideoDataData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($followingVideoData['data']));
                }
            } else {
                $followingVideoData['data'] = $followingVideoIds;
            }

            $followingVideos = new LengthAwarePaginator($followingVideoData['data'], $followingVideoData['total'], $followingVideoData['per_page'], $followingVideoData['current_page'], ['path' => $followingVideoData['path']]);

            if ($followingVideoData['data'] = Redis::get('followingVideoData' . $cachedVarNameParts)) {
                Redis::expire('followingVideoData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $followingVideoData['data'] = json_decode($followingVideoData['data'], TRUE);
            } else {
                $followingVideoData = $followingVideos->toArray();

                foreach ($followingVideoData['data'] as $key => $value) {
                    preg_match_all('/^\d.+\./imu', Storage::disk('public')->get($followingVideoData['data'][$key]['playlist']), $mp4base, PREG_PATTERN_ORDER);
                    $mp4base = $mp4base[0];

                    preg_match_all('/(?<=x)\d+/siu', Storage::disk('public')->get($followingVideoData['data'][$key]['playlist']), $mp4baseKeys, PREG_PATTERN_ORDER);
                    $mp4baseKeys = $mp4baseKeys[0];

                    $videosPath = pathinfo($followingVideoData['data'][$key]['playlist'], PATHINFO_DIRNAME);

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

                    if (Storage::disk('public')->exists($videosPath . DIRECTORY_SEPARATOR . 'live_preview.mp4') && (($followingVideoData['data'][$key]['filter_duration'] == 1 && $followingVideoData['data'][$key]['duration'] > '0:20') || $followingVideoData['data'][$key]['filter_duration'] > 1)) {
                        $content = Storage::disk('public')->get($videosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'm3u8');

                        preg_match_all('/(?<=#EXTINF:)\d+(\.\d+)?/i', $content, $times, PREG_PATTERN_ORDER);
                        $times = $times[0];

                        if (count($times) >= 11) {
                            $followingVideoData['data'][$key]['live_preview'] = $videosPath . DIRECTORY_SEPARATOR . 'live_preview.mp4';
                        } else {
                            $followingVideoData['data'][$key]['live_preview'] = $videosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                        }
                    } else {
                        $followingVideoData['data'][$key]['live_preview'] = $videosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                    }

                    $followingVideoData['data'][$key]['thumbnails'] = [];

                    if (Storage::disk('public')->exists($videosPath . DIRECTORY_SEPARATOR . 'thumbs')) {
                        $followingVideoData['data'][$key]['thumbnails'] = Storage::disk('public')->files($videosPath . DIRECTORY_SEPARATOR . 'thumbs');

                        foreach ($followingVideoData['data'][$key]['thumbnails'] as $num => $thumbnail) {
                            if (preg_match('%/\d+_\d+x\d+\.%su', $thumbnail) && strpos($thumbnail, '440x246') === FALSE)
                                unset($followingVideoData['data'][$key]['thumbnails'][$num]);
                        }

                        $tempThumbnails = $followingVideoData['data'][$key]['thumbnails'];

                        foreach ($followingVideoData['data'][$key]['thumbnails'] as $num => $thumbnail) {
                            if (!preg_match('%/\d+_\d+x\d+\.%su', $thumbnail))
                                unset($followingVideoData['data'][$key]['thumbnails'][$num]);
                        }

                        if (empty($followingVideoData['data'][$key]['thumbnails']))
                            $followingVideoData['data'][$key]['thumbnails'] = $tempThumbnails;

                        unset($tempThumbnails);

                        if (!empty($followingVideoData['data'][$key]['thumbnails'])) {
                            sort($followingVideoData['data'][$key]['thumbnails'], SORT_NATURAL);
                            $followingVideoData['data'][$key]['preview'] = $followingVideoData['data'][$key]['thumbnails'][array_rand($followingVideoData['data'][$key]['thumbnails'])];
                        }
                    }
                }

                Redis::setex('followingVideoData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($followingVideoData['data']));
            }

            $extraTablesVideoIds = $extraTablesUserIds = $followingUserDataRelated = $followingVideosLikesDataRelated = $followingVideosLikesTwoDataRelated = $followingVideosFavoritesDataRelated = $followingVideosFavoritesTwoDataRelated = $followingFollowersDataRelated = $followingFollowersTwoDataRelated = [];

            foreach ($followingVideoData['data'] as $followingVideoDatum) {
                $extraTablesVideoIds[] = $followingVideoDatum['id'];

                if ($followingVideoDatum['user_id'])
                    $extraTablesUserIds[] = $followingVideoDatum['user_id'];
            }

            $extraTablesVideoIds = array_unique($extraTablesVideoIds);
            $extraTablesUserIds = array_unique($extraTablesUserIds);

            $followingUserData = User::whereIn('users.id', $extraTablesUserIds)
                ->get(['users.id as user_id', 'role_id', 'users.name as user_name', 'slug as user_slug', DB::raw('0 as `creator`'), DB::raw('0 as `external_creator`')])
                ->toArray();

            foreach ($followingUserData as $followingUserDatum) {
                foreach ($roles as $name => $role_id) {
                    if ($role_id === $followingUserDatum['role_id'])
                        $followingUserDatum[$name] = 1;
                }

                $key = $followingUserDatum['user_id'];
                unset($followingUserDatum['user_id'], $followingUserDatum['role_id']);
                $followingUserDataRelated[$key] = $followingUserDatum;
            }

            $followingVideosLikesData = VideosLikes::whereIn('video_id', $extraTablesVideoIds)
                ->groupBy('video_id')
                ->get(['video_id', DB::raw('count(distinct `videos_likes`.`user_id`) as `likes`')])
                ->toArray();

            foreach ($followingVideosLikesData as $videoLikesDatum) {
                $key = $videoLikesDatum['video_id'];
                unset($videoLikesDatum['video_id']);
                $videoLikesDataRelated[$key] = $videoLikesDatum;
            }

            $followingVideosLikesTwoData = VideosLikes::whereIn('video_id', $extraTablesVideoIds)
                ->where('user_id', '=', (int)$user_id)
                ->groupBy('video_id')
                ->get(['video_id', DB::raw('count(distinct `video_id`) as `liked`')])
                ->toArray();

            foreach ($followingVideosLikesTwoData as $videoLikesDatum) {
                $key = $videoLikesDatum['video_id'];
                unset($videoLikesDatum['video_id']);
                $videoLikesTwoDataRelated[$key] = $videoLikesDatum;
            }

            $followingVideosFavoritesData = VideosFavorites::whereIn('video_id', $extraTablesVideoIds)
                ->groupBy('video_id')
                ->get(['video_id', DB::raw('count(distinct `user_id`) as `favorites`')])
                ->toArray();

            foreach ($followingVideosFavoritesData as $videoFavoritesDatum) {
                $key = $videoFavoritesDatum['video_id'];
                unset($videoFavoritesDatum['video_id']);
                $videoFavoritesDataRelated[$key] = $videoFavoritesDatum;
            }

            $followingVideosFavoritesTwoData = VideosFavorites::whereIn('video_id', $extraTablesVideoIds)
                ->where('user_id', '=', (int)$user_id)
                ->groupBy('video_id')
                ->get(['video_id', DB::raw('count(distinct `video_id`) as `favorite`')])
                ->toArray();

            foreach ($followingVideosFavoritesTwoData as $videoFavoritesDatum) {
                $key = $videoFavoritesDatum['video_id'];
                unset($videoFavoritesDatum['video_id']);
                $videoFavoritesTwoDataRelated[$key] = $videoFavoritesDatum;
            }

            $followingFollowersData = Followers::whereIn('user_id', $extraTablesUserIds)
                ->groupBy('user_id')
                ->get(['user_id', DB::raw('count(distinct `follower_id`) as `followers`')])
                ->toArray();

            foreach ($followingFollowersData as $videoFollowersDatum) {
                $key = $videoFollowersDatum['user_id'];
                unset($videoFollowersDatum['user_id']);
                $followingFollowersDataRelated[$key] = $videoFollowersDatum;
            }

            $followingFollowersTwoData = Followers::whereIn('user_id', $extraTablesUserIds)
                ->where('follower_id', '=', (int)$user_id)
                ->groupBy('user_id')
                ->get(['user_id', DB::raw('count(distinct `follower_id`) as `following`')])
                ->toArray();

            foreach ($followingFollowersTwoData as $videoFollowersDatum) {
                $key = $videoFollowersDatum['user_id'];
                unset($videoFollowersDatum['user_id']);
                $followingFollowersTwoDataRelated[$key] = $videoFollowersDatum;
            }

            foreach ($followingVideoData['data'] as $key => $value) {
                if (array_key_exists($followingVideoData['data'][$key]['user_id'], $followingUserDataRelated)) {
                    $followingVideoData['data'][$key] = array_merge($followingVideoData['data'][$key], $followingUserDataRelated[$followingVideoData['data'][$key]['user_id']]);
                } else {
                    $followingVideoData['data'][$key]['user_name'] = $followingVideoData['data'][$key]['user_slug'] = NULL;
                    $followingVideoData['data'][$key]['creator'] = $followingVideoData['data'][$key]['external_creator'] = 0;
                }

                if (array_key_exists($followingVideoData['data'][$key]['id'], $followingVideosLikesDataRelated)) {
                    $followingVideoData['data'][$key] = array_merge($followingVideoData['data'][$key], $followingVideosLikesDataRelated[$followingVideoData['data'][$key]['id']]);
                } else {
                    $followingVideoData['data'][$key]['likes'] = 0;
                }

                if (array_key_exists($followingVideoData['data'][$key]['id'], $followingVideosLikesTwoDataRelated)) {
                    $followingVideoData['data'][$key] = array_merge($followingVideoData['data'][$key], $followingVideosLikesTwoDataRelated[$followingVideoData['data'][$key]['id']]);
                } else {
                    $followingVideoData['data'][$key]['liked'] = 0;
                }

                if (array_key_exists($followingVideoData['data'][$key]['id'], $followingVideosFavoritesDataRelated)) {
                    $followingVideoData['data'][$key] = array_merge($followingVideoData['data'][$key], $followingVideosFavoritesDataRelated[$followingVideoData['data'][$key]['id']]);
                } else {
                    $followingVideoData['data'][$key]['favorites'] = 0;
                }

                if (array_key_exists($followingVideoData['data'][$key]['id'], $followingVideosFavoritesTwoDataRelated)) {
                    $followingVideoData['data'][$key] = array_merge($followingVideoData['data'][$key], $followingVideosFavoritesTwoDataRelated[$followingVideoData['data'][$key]['id']]);
                } else {
                    $followingVideoData['data'][$key]['favorite'] = 0;
                }

                if (array_key_exists($followingVideoData['data'][$key]['user_id'], $followingFollowersDataRelated)) {
                    $followingVideoData['data'][$key] = array_merge($followingVideoData['data'][$key], $followingFollowersDataRelated[$followingVideoData['data'][$key]['user_id']]);
                } else {
                    $followingVideoData['data'][$key]['followers'] = 0;
                }

                if (array_key_exists($followingVideoData['data'][$key]['user_id'], $followingFollowersTwoDataRelated)) {
                    $followingVideoData['data'][$key] = array_merge($followingVideoData['data'][$key], $followingFollowersTwoDataRelated[$followingVideoData['data'][$key]['user_id']]);
                } else {
                    $followingVideoData['data'][$key]['following'] = 0;
                }

                $followingVideoData['data'][$key]['likes'] = viewsFormat((int)$followingVideoData['data'][$key]['likes']);
                $followingVideoData['data'][$key]['views'] = viewsFormat((int)$followingVideoData['data'][$key]['views']);
                $followingVideoData['data'][$key]['favorites'] = viewsFormat((int)$followingVideoData['data'][$key]['favorites']);
            }

            $followingReels = Reels::whereIn('reels.user_id', $userData['following'])
                ->where('public', '=', 1);

            if (!empty ($preferences['categories'])) {
                $followingReels = $followingReels
                    ->leftJoin('category_reels', 'category_reels.reel_id', '=', 'reels.id')
                    ->orderByRaw('FIELD(`category_id`, ' . implode(', ', $preferences['categories']) . ') DESC');

                $cachedVarNameParts .= '_' . implode(', ', $preferences['categories']);
            }

            if (!empty ($preferences['tags'])) {
                $followingReels = $followingReels
                    ->leftJoin('tag_reels', 'tag_reels.reel_id', '=', 'reels.id')
                    ->orderByRaw('FIELD(`tag_id`, ' . implode(', ', $preferences['tags']) . ') DESC');

                $cachedVarNameParts .= '_' . implode(', ', $preferences['tags']);
            }

            if (!empty ($preferences['categories']) || !empty ($preferences['tags'])) {
                $followingReels = $followingReels
                    ->distinct();

                $cachedVarNameParts .= '_distinct';
            }

            if ($followingReelData['total'] = Redis::get('followingReelDataTotal' . $cachedVarNameParts)) {
                Redis::expire('followingReelDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
            } else {
                $followingReelData['total'] = $followingReels
                    ->count('reels.id');

                Redis::setex('followingReelDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'), $followingReelData['total']);
            }

            $followingReelData['current_page'] = 1;

            if ($request->has('page'))
                $followingReelData['current_page'] = $request->page;

            $followingReelData['path'] = URL::current();

            if ($rOrderBy == 'likes_percent') {
                $followingReels = $followingReels
                    ->orderBy($rOrderBy, 'DESC');
            } else {
                $followingReels = $followingReels
                    ->orderBy('reels.' . $rOrderBy, 'DESC');
            }

            $followingReels = $followingReels
                ->offset(($followingReelData['current_page'] - 1) * $followingReelData['per_page'])
                ->limit($followingReelData['per_page']);

            if ($followingReelIds = Redis::get('followingReelIds' . $cachedVarNameParts)) {
                Redis::expire('followingReelIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $followingReelIds = json_decode($followingReelIds, TRUE);
            } else {
                $followingReelIds = $followingReels
                    ->pluck('reels.id')
                    ->toArray();

                Redis::setex('followingReelIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($followingReelIds));
            }

            if (!empty($followingReelIds)) {
                if ($followingReelData['data'] = Redis::get('followingReelDataData' . $cachedVarNameParts)) {
                    Redis::expire('followingReelDataData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                    $followingReelData['data'] = json_decode($followingReelData['data'], TRUE);
                } else {
                    $followingReelData['data'] = new Reels();

                    $followingReelData['data'] = $followingReelData['data']
                        ->whereIn('id', $followingReelIds)
                        ->orderByRaw('FIELD(`id`, ' . implode(', ', $followingReelIds) . ') ASC')
                        ->get(['reels.id', 'title', 'reels.slug', 'reel_path', 'preview', 'reels.user_id', 'reels.views', 'likes_percent'])
                        ->toArray();

                    Redis::setex('followingReelDataData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($followingReelData['data']));
                }
            } else {
                $followingReelData['data'] = $followingReelIds;
            }

            $followingReels = new LengthAwarePaginator($followingReelData['data'], $followingReelData['total'], $followingReelData['per_page'], $followingReelData['current_page'], ['path' => $followingReelData['path']]);

            if ($followingReelData['data'] = Redis::get('followingReelData' . $cachedVarNameParts)) {
                Redis::expire('followingReelData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $followingReelData['data'] = json_decode($followingReelData['data'], TRUE);
            } else {
                $followingReelData = $followingReels->toArray();

                Redis::setex('followingReelData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($followingReelData['data']));
            }

            $extraTablesReelIds = $extraTablesUserIds = $followingReelsUserDataRelated = $followingReelsLikesDataRelated = $followingReelsLikesTwoDataRelated = $followingReelsFavoritesDataRelated = $followingReelsFavoritesTwoDataRelated = [];

            foreach ($followingReelData['data'] as $followingReelDatum) {
                $extraTablesReelIds[] = $followingReelDatum['id'];

                if ($followingReelDatum['user_id'])
                    $extraTablesUserIds[] = $followingReelDatum['user_id'];
            }

            $extraTablesReelIds = array_unique($extraTablesReelIds);
            $extraTablesUserIds = array_unique($extraTablesUserIds);

            $followingReelsUserData = User::whereIn('users.id', $extraTablesUserIds)
                ->get(['users.id as user_id', 'role_id', 'users.name as user_name', 'slug as user_slug', DB::raw('0 as `creator`'), DB::raw('0 as `external_creator`')])
                ->toArray();

            foreach ($followingReelsUserData as $followingReelsUserDatum) {
                foreach ($roles as $name => $role_id) {
                    if ($role_id === $followingReelsUserDatum['role_id'])
                        $followingReelsUserDatum[$name] = 1;
                }

                $key = $followingReelsUserDatum['user_id'];
                unset($followingReelsUserDatum['user_id'], $followingReelsUserDatum['role_id']);
                $followingReelsUserDataRelated[$key] = $followingReelsUserDatum;
            }

            $followingReelsLikesData = ReelsLikes::whereIn('reel_id', $extraTablesReelIds)
                ->join('reels', 'reels.id', '=', 'reels_likes.reel_id')
                ->groupBy('reel_id')
                ->get(['reel_id', DB::raw('count(distinct `reels_likes`.`user_id`) as `likes`')])
                ->toArray();

            foreach ($followingReelsLikesData as $reelLikesDatum) {
                $key = $reelLikesDatum['reel_id'];
                unset($reelLikesDatum['reel_id']);
                $reelLikesDataRelated[$key] = $reelLikesDatum;
            }

            $followingReelsLikesTwoData = ReelsLikes::whereIn('reel_id', $extraTablesReelIds)
                ->where('user_id', '=', (int)$user_id)
                ->groupBy('reel_id')
                ->get(['reel_id', DB::raw('count(distinct `reel_id`) as `liked`')])
                ->toArray();

            foreach ($followingReelsLikesTwoData as $reelLikesDatum) {
                $key = $reelLikesDatum['reel_id'];
                unset($reelLikesDatum['reel_id']);
                $reelLikesTwoDataRelated[$key] = $reelLikesDatum;
            }

            $followingReelsFavoritesData = ReelsFavorites::whereIn('reel_id', $extraTablesReelIds)
                ->groupBy('reel_id')
                ->get(['reel_id', DB::raw('count(distinct `user_id`) as `favorites`')])
                ->toArray();

            foreach ($followingReelsFavoritesData as $reelFavoritesDatum) {
                $key = $reelFavoritesDatum['reel_id'];
                unset($reelFavoritesDatum['reel_id']);
                $reelFavoritesDataRelated[$key] = $reelFavoritesDatum;
            }

            $followingReelsFavoritesTwoData = ReelsFavorites::whereIn('reel_id', $extraTablesReelIds)
                ->where('user_id', '=', (int)$user_id)
                ->groupBy('reel_id')
                ->get(['reel_id', DB::raw('count(distinct `reel_id`) as `favorite`')])
                ->toArray();

            foreach ($followingReelsFavoritesTwoData as $reelFavoritesDatum) {
                $key = $reelFavoritesDatum['reel_id'];
                unset($reelFavoritesDatum['reel_id']);
                $reelFavoritesTwoDataRelated[$key] = $reelFavoritesDatum;
            }

            if ($followingReelData['data']) {
                foreach ($followingReelData['data'] as $key => $followingReel) {
                    if (array_key_exists($followingReelData['data'][$key]['user_id'], $followingReelsUserDataRelated)) {
                        $followingReelData['data'][$key] = array_merge($followingReelData['data'][$key], $followingReelsUserDataRelated[$followingReelData['data'][$key]['user_id']]);
                    } else {
                        $followingReelData['data'][$key]['user_name'] = $followingReelData['data'][$key]['user_slug'] = NULL;
                        $followingReelData['data'][$key]['creator'] = $followingReelData['data'][$key]['external_creator'] = 0;
                    }

                    if (array_key_exists($followingReelData['data'][$key]['id'], $followingReelsLikesDataRelated)) {
                        $followingReelData['data'][$key] = array_merge($followingReelData['data'][$key], $followingReelsLikesDataRelated[$followingReelData['data'][$key]['id']]);
                    } else {
                        $followingReelData['data'][$key]['likes'] = 0;
                    }

                    if (array_key_exists($followingReelData['data'][$key]['id'], $followingReelsLikesTwoDataRelated)) {
                        $followingReelData['data'][$key] = array_merge($followingReelData['data'][$key], $followingReelsLikesTwoDataRelated[$followingReelData['data'][$key]['id']]);
                    } else {
                        $followingReelData['data'][$key]['liked'] = 0;
                    }

                    if (array_key_exists($followingReelData['data'][$key]['id'], $followingReelsFavoritesDataRelated)) {
                        $followingReelData['data'][$key] = array_merge($followingReelData['data'][$key], $followingReelsFavoritesDataRelated[$followingReelData['data'][$key]['id']]);
                    } else {
                        $followingReelData['data'][$key]['favorites'] = 0;
                    }

                    if (array_key_exists($followingReelData['data'][$key]['id'], $followingReelsFavoritesTwoDataRelated)) {
                        $followingReelData['data'][$key] = array_merge($followingReelData['data'][$key], $followingReelsFavoritesTwoDataRelated[$followingReelData['data'][$key]['id']]);
                    } else {
                        $followingReelData['data'][$key]['favorite'] = 0;
                    }

                    if (array_key_exists($followingReelData['data'][$key]['user_id'], $followingFollowersDataRelated)) {
                        $followingReelData['data'][$key] = array_merge($followingReelData['data'][$key], $followingFollowersDataRelated[$followingReelData['data'][$key]['user_id']]);
                    } else {
                        $followingReelData['data'][$key]['followers'] = 0;
                    }

                    if (array_key_exists($followingReelData['data'][$key]['user_id'], $followingFollowersTwoDataRelated)) {
                        $followingReelData['data'][$key] = array_merge($followingReelData['data'][$key], $followingFollowersTwoDataRelated[$followingReelData['data'][$key]['user_id']]);
                    } else {
                        $followingReelData['data'][$key]['following'] = 0;
                    }

                    $followingReelData['data'][$key]['likes'] = viewsFormat((int)$followingReelData['data'][$key]['likes']);
                    $followingReelData['data'][$key]['views'] = viewsFormat((int)$followingReelData['data'][$key]['views']);
                    $followingReelData['data'][$key]['favorites'] = viewsFormat((int)$followingReelData['data'][$key]['favorites']);
                }
            }
        }

        $storageURLPath = Storage::disk('public')->url('');

        $followingAuthor = Followers::where([
            'follower_id' => $user_id,
            'user_id' => $userData['id'],
        ])
            ->count();

        Redis::setex('followingAuthor_' . $user_id . '_' . $userData['id'], setting('site.redis_cache_ttl'), $followingAuthor);

        $viewData = compact('pageTitle', 'pageDescription', 'pageKeywords', 'pageCanonical', 'videoData', 'videos', 'favoriteVideoData', 'favoriteVideos', 'followingVideoData', 'followingVideos', 'reelData', 'reels', 'favoriteReelData', 'favoriteReels', 'followingReelData', 'followingReels', 'userData', 'storageURLPath', 'followingAuthor', 'preferences', 'maxVideos');

        return response()
            ->view('author_page.' . $tab, $viewData)
            ->withHeaders([
                'Expires' => 'Mon, 26 Jul 1997 05:00:00 GMT',
                'Last-Modified' => gmdate('D, d M Y H:i:s') . 'GMT',
                'Cache-Control' => 'no-store, must-revalidate',
                'Pragma' => 'no-cache'
            ]);
    }

    public function processCaptionClick(Request $request) {
        $video_id = $request->has('video_id') ? $request->video_id : NULL;
        $caption = $request->has('caption') ? $request->caption : NULL;
        $second = $request->has('second') ? $request->second : NULL;

        if (!is_null($video_id) && !is_null($caption) && !is_null($second)) {
            $newClick = VideosCaptionsClicks::firstOrCreate(
                [
                    'video_id' => $video_id,
                    'caption' => $caption,
                    'second' => $second
                ]
            );

            $newClick->clicks++;
            $newClick->save();
        }
    }

    public function processTimelineClick(Request $request) {
        $video_id = $request->has('video_id') ? $request->video_id : NULL;
        $thumb_id = $request->has('thumb_id') ? ltrim($request->thumb_id, '0') : NULL;

        if (!is_null($video_id) && !is_null($thumb_id) && $thumb_id == (int)$thumb_id) {
            $newClick = VideosTimelineClicks::firstOrCreate(
                [
                    'video_id' => $video_id,
                    'thumb_id' => $thumb_id
                ]
            );

            $newClick->clicks++;
            $newClick->save();
        }
    }

    public function processEnhancedThumbnailClick(Request $request) {
        $video_id = $request->has('video_id') ? $request->video_id : NULL;
        $thumb_id = $request->has('thumb_id') ? ltrim($request->thumb_id, '0') : NULL;

        if (!is_null($video_id) && !is_null($thumb_id) && $thumb_id == (int)$thumb_id) {
            Session::put([
                'etClickVideoId' => $video_id,
                'etClickThumbId' => $thumb_id
            ]);
            Session::save();
        }
    }

    public function likeVideo(Request $request) {
        if ($request->has('user_id') && $request->user_id) {
            $return = [];

            $likeExists = VideosLikes::where([
                'video_id' => $request->video_id,
                'user_id' => $request->user_id,
            ])
                ->count();

            if ($likeExists) {
                VideosLikes::where([
                    'video_id' => $request->video_id,
                    'user_id' => $request->user_id,
                ])
                    ->delete();

                $return['result'] = 0;
            } else {
                $like = new VideosLikes();

                $like->video_id = $request->video_id;
                $like->user_id = $request->user_id;
                $like->save();

                $return['result'] = 1;
            }

            $totalLikes = VideosLikes::where([
                'video_id' => $request->video_id,
            ])
                ->count();

            $views = Videos::whereId($request->video_id)
                ->pluck('views')
                ->toArray();

            $return['count'] = viewsFormat((int)$totalLikes);
            $return['percent'] = round(($totalLikes / $views[0]) * 100);

            return json_encode($return);
        }
    }

    public function likeReel(Request $request) {
        if ($request->has('user_id') && $request->user_id) {
            $return = [];

            $likeExists = ReelsLikes::where([
                'reel_id' => $request->reel_id,
                'user_id' => $request->user_id,
            ])
                ->count();

            if ($likeExists) {
                ReelsLikes::where([
                    'reel_id' => $request->reel_id,
                    'user_id' => $request->user_id,
                ])
                    ->delete();

                $return['result'] = 0;
            } else {
                $like = new ReelsLikes();

                $like->reel_id = $request->reel_id;
                $like->user_id = $request->user_id;
                $like->save();

                $return['result'] = 1;
            }

            $totalLikes = ReelsLikes::where([
                'reel_id' => $request->reel_id,
            ])
                ->count();

            $views = Reels::whereId($request->reel_id)
                ->pluck('views')
                ->toArray();

            $return['count'] = viewsFormat((int)$totalLikes);
            $return['percent'] = $views[0] === 0 ? 0 : round(($totalLikes / $views[0]) * 100);

            return json_encode($return);
        }
    }

    public function favoriteVideo(Request $request) {
        if ($request->has('user_id') && $request->user_id) {
            $return = [];

            $favoriteExists = VideosFavorites::where([
                'video_id' => $request->video_id,
                'user_id' => $request->user_id,
            ])
                ->count();

            if ($favoriteExists) {
                VideosFavorites::where([
                    'video_id' => $request->video_id,
                    'user_id' => $request->user_id,
                ])
                    ->delete();

                $return['result'] = 0;
            } else {
                $favorite = new VideosFavorites();

                $favorite->video_id = $request->video_id;
                $favorite->user_id = $request->user_id;
                $favorite->save();

                $return['result'] = 1;
            }

            $totalFavorites = VideosFavorites::where([
                'video_id' => $request->video_id,
            ])
                ->count();

            $return['count'] = viewsFormat((int)$totalFavorites);

            return json_encode($return);
        }
    }

    public function favoriteReel(Request $request) {
        if ($request->has('user_id') && $request->user_id) {
            $return = [];

            $favoriteExists = ReelsFavorites::where([
                'reel_id' => $request->reel_id,
                'user_id' => $request->user_id,
            ])
                ->count();

            if ($favoriteExists) {
                ReelsFavorites::where([
                    'reel_id' => $request->reel_id,
                    'user_id' => $request->user_id,
                ])
                    ->delete();

                $return['result'] = 0;
            } else {
                $favorite = new ReelsFavorites();

                $favorite->reel_id = $request->reel_id;
                $favorite->user_id = $request->user_id;
                $favorite->save();

                $return['result'] = 1;
            }

            $totalFavorites = ReelsFavorites::where([
                'reel_id' => $request->reel_id,
            ])
                ->count();

            $return['count'] = viewsFormat((int)$totalFavorites);

            return json_encode($return);
        }
    }

    public function follow(Request $request) {
        if ($request->has('author_id') && $request->author_id) {
            $return = [];

            $user = $request->user();
            $user_id = $user ? $user->id : NULL;

            if ((int)$user_id != (int)$request->author_id) {
                $isFollower = Followers::where([
                    'follower_id' => $user_id,
                    'user_id' => $request->author_id,
                ])
                    ->count();

                if ($isFollower) {
                    Followers::where([
                        'follower_id' => $user_id,
                        'user_id' => $request->author_id,
                    ])
                        ->delete();

                    $return['result'] = 0;
                } else {
                    $follower = new Followers();

                    $follower->follower_id = $user_id;
                    $follower->user_id = $request->author_id;
                    $follower->save();

                    $return['result'] = 1;
                }
            } else {
                $return['result'] = -1;
            }

            $totalFollowers = Followers::where([
                'user_id' => $request->author_id,
            ])
                ->count();

            $return['count'] = viewsFormat((int)$totalFollowers);

            return json_encode($return);
        }
    }

    public function toggleFollower(Request $request) {
        if ($request->has('follower_id') && $request->follower_id) {
            $return = [];

            $user = $request->user();
            $user_id = $user ? $user->id : NULL;

            if ((int)$user_id != (int)$request->follower_id) {
                $isFollower = Followers::where([
                    'follower_id' => $request->follower_id,
                    'user_id' => $user_id,
                ])
                    ->count();

                if ($isFollower) {
                    Followers::where([
                        'follower_id' => $request->follower_id,
                        'user_id' => $user_id,
                    ])
                        ->delete();

                    $return['result'] = 0;
                } else {
                    $follower = new Followers();

                    $follower->follower_id = $request->follower_id;
                    $follower->user_id = $user_id;
                    $follower->save();

                    $return['result'] = 1;
                }
            } else {
                $return['result'] = -1;
            }

            $totalFollowers = Followers::where([
                'user_id' => $user_id,
            ])
                ->count();

            $return['count'] = viewsFormat((int)$totalFollowers);

            return json_encode($return);
        }
    }

    public function toggleFollowing(Request $request) {
        if ($request->has('user_id') && $request->user_id) {
            $return = [];

            $user = $request->user();
            $user_id = $user ? $user->id : NULL;

            if ((int)$user_id != (int)$request->user_id) {
                $isUser = Followers::where([
                    'follower_id' => $user_id,
                    'user_id' => $request->user_id,
                ])
                    ->count();

                if ($isUser) {
                    Followers::where([
                        'follower_id' => $user_id,
                        'user_id' => $request->user_id,
                    ])
                        ->delete();

                    $return['result'] = 0;
                } else {
                    $follower = new Followers();

                    $follower->follower_id = $user_id;
                    $follower->user_id = $request->user_id;
                    $follower->save();

                    $return['result'] = 1;
                }
            } else {
                $return['result'] = -1;
            }

            $totalFollowers = Followers::where([
                'user_id' => $user_id,
            ])
                ->count();

            $return['count'] = viewsFormat((int)$totalFollowers);

            return json_encode($return);
        }
    }

    public function updateReelViews (Request $request) {
        if ($request->has('reel_id') && $request->reel_id) {
            Reels::where('id', $request->reel_id)
                ->increment('views', 1);
        }
    }
}
