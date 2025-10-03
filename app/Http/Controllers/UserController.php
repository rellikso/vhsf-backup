<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Categories;
use App\Models\CategoryUser;
use App\Models\Comments;
use App\Models\Followers;
use App\Models\Reels;
use App\Models\ReelsComments;
use App\Models\ReelsFavorites;
use App\Models\ReelsLikes;
use App\Models\Tags;
use App\Models\TagUser;
use App\Models\User;
use App\Models\Videos;
use App\Models\VideosFavorites;
use App\Models\VideosLikes;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Intervention\Image\Constraint;
use Intervention\Image\Facades\Image;
use Illuminate\Validation\Rules;
use TCG\Voyager\Models\Role;
use App\Constants\RegExpPattern as Pattern;
use App\Actions\Users\SetRoles;
use App\Actions\Users\GetUserPreferences;

class UserController extends Controller
{
    public function updateInfo (Request $request) {
        $user = User::find(Auth::id());

        $request->validate([
            'token' => 'required',
            'name' => 'required|string|max:255',
            'username' => ['required', 'string', 'max:255', 'unique:users,username,' . $user->id, 'regex:/^[^\s]+$/'],
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'link' => 'nullable|url|max:2048',
        ]);

        $user->name = $request->name;
        $user->username = $request->username;
        $user->email = $request->email;
        $user->bio = $request->bio;
        $user->link = $request->link;
        $user->favorite = $request->favorite;

        if ($request->hasFile('avatar') && $request->file('avatar')->isValid()) {
            $file = $request->avatar;
            $path = 'users' . DIRECTORY_SEPARATOR . date('FY') . DIRECTORY_SEPARATOR;
            $filename = $path . $this->generateFileName($file, $path) . '.' . $file->getClientOriginalExtension();

            $img = Image::make($file->getRealPath());
            $img
                ->resize(256, 256, function (Constraint $constraint) {
                    $constraint->aspectRatio();
                })
                ->stream();

            Storage::disk('public')->put($filename, $img, 'public');

            if ($user->avatar !== 'users/default.png')
                Storage::disk('public')->delete($user->avatar);

            $user->avatar = $filename;
        }

        if ($request->hasFile('banner') && $request->file('banner')->isValid()) {
            $file = $request->banner;
            $path = 'users' . DIRECTORY_SEPARATOR . 'banners' . DIRECTORY_SEPARATOR . date('FY') . DIRECTORY_SEPARATOR;
            $filename = $path . $this->generateFileName($file, $path) . '.' . $file->getClientOriginalExtension();

            $img = Image::make($file->getRealPath());
            $img
                ->resize(2048, 1152, function (Constraint $constraint) {
                    $constraint->aspectRatio();
                })
                ->stream();

            Storage::disk('public')->put($filename, $img, 'public');
            Storage::disk('public')->delete($user->banner);

            $user->banner = $filename;
        }

        $user->save();

        $user->slug = Str::slug($user->username) . '-' . $user->id;
        $user->save();

        return redirect()->route('dashboard')->with('success', "Your info changed successfully.");
    }

    public function resetPassword (Request $request) {
        $auth = Auth::user();

        $request->validate([
            'token' => 'required',
            'old_password' => [
                'required',
                function ($attribute, $value, $fail) use ($auth) {
                    if (!Hash::check($value, $auth->password)) {
                        $fail('The current password is wrong.');
                    }
                },
            ],
            'password' => [
                'required',
                'confirmed',
                Rules\Password::min(8)
                    ->letters()
                    ->numbers()
                    ->mixedCase()
                    ->symbols(),
                'regex:/^[^\s]+$/'
            ],
        ]);

        $user =  User::find($auth->id);
        $user->password = Hash::make($request->password);
        $user->save();

        event(new PasswordReset($user));

        return redirect()->route('dashboard')->with('success', "Password changed successfully.");
    }

    public function deleteUser (Request $request) {
        $user = User::find(Auth::id());

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $filesToDelete = Videos::where('user_id', '=', $user->id)
            ->pluck('playlist')
            ->toArray();

        foreach ($filesToDelete as $set) {
            $parts = pathinfo( $set);
            $pathParts = explode(DIRECTORY_SEPARATOR, $parts['dirname']);

            if (Storage::disk('public')->exists($parts['dirname']))
                Storage::disk('public')->deleteDirectory($parts['dirname']);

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
            } while ($remainingPath !== 'videos');
        }

        Videos::where('user_id', '=', $user->id)
            ->delete();

        $user
            ->delete();

        //return Inertia::location(DIRECTORY_SEPARATOR);
        return redirect()->route('home');
    }

    /**
     * @param \Illuminate\Http\UploadedFile $file
     * @param $path
     *
     * @return string
     */
    protected function generateFileName($file, $path)
    {
        $filename = Str::random(20);

        // Make sure the filename does not exist, if it does, just regenerate
        while (Storage::disk('public')->exists($path.$filename.'.'.$file->getClientOriginalExtension())) {
            $filename = Str::random(20);
        }

        return $filename;
    }

    public function getUserVideos(Request $request) {
        $data = [];
        $orderBy = $rOrderBy = 'created_at';
        $videoWidth = 440;
        $videoHeight = 246;

        if ($request->has('videoWidth') && $request->videoWidth)
            $videoWidth = $request->videoWidth;

        if ($request->has('videoHeight') && $request->videoHeight)
            $videoHeight = $request->videoHeight;

        if ($request->has('orderby') && $request->orderby)
            $orderBy = $request->orderby;

        if ($request->has('rorderby') && $request->rorderby)
            $rOrderBy = $request->rorderby;

        SetRoles::SetRolesSessionRedis();

        $roles = Session::get('roles');

        $user = $request->user();
        $user_id = $user ? $user->id : NULL;

        $preferences = GetUserPreferences::CategoriesTagsSetInRedis($user_id, $request);

        $videos = $videoData = $reels = $reelData = $favoriteVideos = $favoriteVideoData = $favoriteReels = $favoriteReelData = $followingVideos = $followingVideoData = $followingReels = $followingReelData = [];

        $videoData['per_page'] = $favoriteVideoData['per_page'] = $followingVideoData['per_page'] = setting('site.videos_per_videos_page');

        $reelData['per_page'] = $favoriteReelData['per_page'] = $followingReelData['per_page'] = setting('site.videos_per_reels_page');

        $videos = Videos::where('videos.user_id', '=', $user_id);

        $videoData['current_page'] = 1;

        if ($request->has('page'))
            $videoData['current_page'] = $request->page;

        $cachedVarNameParts = 'user_videos_' . ($user_id ? $user_id . '_' : '') . $request->page ?? 1 . '_' . $orderBy . '_' . $rOrderBy;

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

        if ($orderBy == 'duration') {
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
                    ->get(['videos.id', 'title', 'videos.slug', 'videos.views', 'filter_duration', 'duration', 'playlist', 'preview', 'videos.user_id', 'hidden', 'approved', 'videos.created_at', 'videos.updated_at', 'likes_percent'])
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
                if ($videoData['data'][$key]['playlist']) {
                    $videoData['data'][$key]['created_at'] = date('d-m-Y', strtotime( $videoData['data'][$key]['created_at']));
                    $videoData['data'][$key]['updated_at'] = date('d-m-Y', strtotime( $videoData['data'][$key]['updated_at']));
                    $videoData['data'][$key]['reel'] = FALSE;
                    $videoData['data'][$key]['processing'] = FALSE;

                    if (preg_match('/\.mp4$/i',  $videoData['data'][$key]['playlist']) && count(Storage::disk('public')->files(pathinfo( $videoData['data'][$key]['playlist'], PATHINFO_DIRNAME))) > 3)
                        $videoData['data'][$key]['processing'] = TRUE;

                    $videoData['data'][$key]['moderation'] = preg_match('/\.mp4$/',  $videoData['data'][$key]['playlist']) && !(bool) $videoData['data'][$key]['approved'];

                    $videosPath = pathinfo($videoData['data'][$key]['playlist'], PATHINFO_DIRNAME);

                    if (preg_match('/\.((mp4)|(mov))$/i',  $videoData['data'][$key]['playlist'])) {
                        $videoData['data'][$key]['live_preview'] =  $videoData['data'][$key]['playlist'];
                    } else {
                        preg_match_all('/^\d.+\./imu', Storage::disk('public')->get($videoData['data'][$key]['playlist']), $mp4base, PREG_PATTERN_ORDER);
                        $mp4base = $mp4base[0];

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
                    }

                    $videoData['data'][$key]['thumbnails'] = [];

                    if (Storage::disk('public')->exists($videosPath . DIRECTORY_SEPARATOR . 'thumbs')) {
                        $videoData['data'][$key]['thumbnails'] = Storage::disk('public')->files($videosPath . DIRECTORY_SEPARATOR . 'thumbs');

                        foreach ($videoData['data'][$key]['thumbnails'] as $num => $thumbnail) {
                            if (preg_match('%/\d+_\d+x\d+\.%su', $thumbnail) && strpos($thumbnail, $videoWidth . 'x' . $videoHeight) === FALSE)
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
                    DB::table('videos')
                        ->delete($videoData['data'][$key]['id']);

                    unset($videoData['data'][$key]);
                }
            }

            Redis::setex('videoData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($videoData));
        }

        $extraTablesVideoIds = $extraTablesUserIds = $videoUserDataRelated = $videoLikesDataRelated = $videoLikesTwoDataRelated = $videoFavoritesDataRelated = $videosCommentsDataRelated = [];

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

        $videosCommentsData = Comments::whereIn('video_id', $extraTablesVideoIds)
            ->groupBy('video_id')
            ->get(['video_id', DB::raw('count(distinct `id`) as `comments`')])
            ->toArray();

        foreach ($videosCommentsData as $videoComentsDatum) {
            $key = $videoComentsDatum['video_id'];
            unset($videoComentsDatum['video_id']);
            $videosCommentsDataRelated[$key] = $videoComentsDatum;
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

            if (array_key_exists($videoData['data'][$key]['id'], $videosCommentsDataRelated)) {
                $videoData['data'][$key] = array_merge($videoData['data'][$key], $videosCommentsDataRelated[$videoData['data'][$key]['id']]);
            } else {
                $videoData['data'][$key]['comments'] = 0;
            }

            if (array_key_exists($videoData['data'][$key]['id'], $videoFavoritesDataRelated)) {
                $videoData['data'][$key] = array_merge($videoData['data'][$key], $videoFavoritesDataRelated[$videoData['data'][$key]['id']]);
            } else {
                $videoData['data'][$key]['favorites'] = 0;
            }

            $videoData['data'][$key]['comments'] = viewsFormat((int)$videoData['data'][$key]['comments']);
            $videoData['data'][$key]['likes'] = viewsFormat((int)$videoData['data'][$key]['likes']);
            $videoData['data'][$key]['views'] = viewsFormat((int)$videoData['data'][$key]['views']);
        }

        if ($favoriteVideoIds = Redis::get('favoriteVideoIds' . $cachedVarNameParts)) {
            Redis::expire('favoriteVideoIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
            $favoriteVideoIds = json_decode($favoriteVideoIds, TRUE);
        } else {
            $favoriteVideoIds = VideosFavorites::where('user_id', '=', $user_id)
                ->pluck('video_id')
                ->toArray();

            Redis::setex('favoriteVideoIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($favoriteVideoIds));
        }

        $favoriteVideos = Videos::whereIn('videos.id', $favoriteVideoIds);

        $favoriteVideoData['current_page'] = 1;

        if ($request->has('page'))
            $favoriteVideoData['current_page'] = $request->page;

        $favoriteVideoData['path'] = URL::current();

        if (!empty ($preferences['categories'])) {
            $favoriteVideos = $favoriteVideos
                ->leftJoin('category_videos', 'category_videos.video_id', '=', 'videos.id')
                ->orderByRaw('FIELD(`category_id`, ' . implode(', ', $preferences['categories']) . ') DESC');
        }

        if (!empty ($preferences['tags'])) {
            $favoriteVideos = $favoriteVideos
                ->leftJoin('tag_videos', 'tag_videos.video_id', '=', 'videos.id')
                ->orderByRaw('FIELD(`tag_id`, ' . implode(', ', $preferences['tags']) . ') DESC');
        }

        if (!empty ($preferences['categories']) || !empty ($preferences['tags'])) {
            $favoriteVideos = $favoriteVideos
                ->distinct();
        }

        if ($favoriteVideoData['total'] = Redis::get('favoriteVideoDataTotal' . $cachedVarNameParts)) {
            Redis::expire('favoriteVideoDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
        } else {
            $favoriteVideoData['total'] = $favoriteVideos
                ->count('videos.id');

            Redis::setex('favoriteVideoDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'), $favoriteVideoData['total']);
        }

        if ($orderBy == 'duration') {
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
            if ($favoriteVideoData['data'] = Redis::get('favoriteVideoDataData' . $cachedVarNameParts)) {
                Redis::expire('favoriteVideoDataData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $favoriteVideoData['data'] = json_decode($favoriteVideoData['data'], TRUE);
            } else {
                $favoriteVideoData['data'] = new Videos();

                $favoriteVideoData['data'] = $favoriteVideoData['data']
                    ->whereIn('id', $favoriteVideoIdsFinal)
                    ->orderByRaw('FIELD(`id`, ' . implode(', ', $favoriteVideoIdsFinal) . ') ASC')
                    ->get(['videos.id', 'title', 'videos.slug', 'videos.views', 'filter_duration', 'duration', 'playlist', 'preview', 'videos.user_id', 'hidden', 'approved', 'videos.created_at', 'videos.updated_at', 'likes_percent'])
                    ->toArray();

                Redis::setex('favoriteVideoDataData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($favoriteVideoData['data']));
            }
        } else {
            $favoriteVideoData['data'] = $favoriteVideoIds;
        }

        $favoriteVideos = new LengthAwarePaginator($favoriteVideoData['data'], $favoriteVideoData['total'], $favoriteVideoData['per_page'], $favoriteVideoData['current_page'], ['path' => $favoriteVideoData['path']]);

        if ($favoriteVideoData = Redis::get('favoriteVideoData' . $cachedVarNameParts)) {
            Redis::expire('favoriteVideoData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
            $favoriteVideoData = json_decode($favoriteVideoData, TRUE);
        } else {
            $favoriteVideoData = $favoriteVideos->toArray();

            foreach ($favoriteVideoData['data'] as $key => $value) {
                if ($favoriteVideoData['data'][$key]['playlist']) {
                    $favoriteVideoData['data'][$key]['created_at'] = date('d-m-Y', strtotime( $favoriteVideoData['data'][$key]['created_at']));
                    $favoriteVideoData['data'][$key]['updated_at'] = date('d-m-Y', strtotime( $favoriteVideoData['data'][$key]['updated_at']));
                    $favoriteVideoData['data'][$key]['reel'] = FALSE;
                    $favoriteVideoData['data'][$key]['processing'] = FALSE;

                    if (preg_match('/\.mp4$/i',  $favoriteVideoData['data'][$key]['playlist']) && count(Storage::disk('public')->files(pathinfo( $favoriteVideoData['data'][$key]['playlist'], PATHINFO_DIRNAME))) > 3)
                        $favoriteVideoData['data'][$key]['processing'] = TRUE;

                    $favoriteVideoData['data'][$key]['moderation'] = preg_match('/\.mp4$/',  $favoriteVideoData['data'][$key]['playlist']) && !(bool) $favoriteVideoData['data'][$key]['approved'];

                    $favoriteVideosPath = pathinfo($favoriteVideoData['data'][$key]['playlist'], PATHINFO_DIRNAME);

                    if (preg_match('/\.mp4$/i',  $favoriteVideoData['data'][$key]['playlist'])) {
                        $favoriteVideoData['data'][$key]['live_preview'] =  $favoriteVideoData['data'][$key]['playlist'];
                    } else {
                        preg_match_all('/^\d.+\./imu', Storage::disk('public')->get($favoriteVideoData['data'][$key]['playlist']), $mp4base, PREG_PATTERN_ORDER);
                        $mp4base = $mp4base[0];

                        preg_match_all('/(?<=x)\d+/siu', Storage::disk('public')->get($favoriteVideoData['data'][$key]['playlist']), $mp4baseKeys, PREG_PATTERN_ORDER);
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
                } else {
                    DB::table('videos')
                        ->delete($favoriteVideoData['data'][$key]['id']);

                    unset($favoriteVideoData['data'][$key]);
                }
            }

            Redis::setex('favoriteVideoData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($favoriteVideoData));
        }

        $extraTablesVideoIds = $extraTablesUserIds = $favoriteVideosUserDataRelated = $favoriteVideosLikesDataRelated = $favoriteVideosLikesTwoDataRelated = $favoriteVideosFavoritesDataRelated = $favoriteVideosCommentsDataRelated = $favoriteVideosFollowersTwoDataRelated = [];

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
            $favoriteVideosLikesDataRelated[$key] = $videoLikesDatum;
        }

        $favoriteVideosLikesTwoData = VideosLikes::whereIn('video_id', $extraTablesVideoIds)
            ->where('user_id', '=', (int)$user_id)
            ->groupBy('video_id')
            ->get(['video_id', DB::raw('count(distinct `video_id`) as `liked`')])
            ->toArray();

        foreach ($favoriteVideosLikesTwoData as $videoLikesDatum) {
            $key = $videoLikesDatum['video_id'];
            unset($videoLikesDatum['video_id']);
            $favoriteVideosLikesTwoDataRelated[$key] = $videoLikesDatum;
        }

        $favoriteVideosFavoritesData = VideosFavorites::whereIn('video_id', $extraTablesVideoIds)
            ->groupBy('video_id')
            ->get(['video_id', DB::raw('count(distinct `user_id`) as `favorites`')])
            ->toArray();

        foreach ($favoriteVideosFavoritesData as $videoFavoritesDatum) {
            $key = $videoFavoritesDatum['video_id'];
            unset($videoFavoritesDatum['video_id']);
            $favoriteVideosFavoritesDataRelated[$key] = $videoFavoritesDatum;
        }

        $favoriteVideosCommentsData = Comments::whereIn('video_id', $extraTablesVideoIds)
            ->groupBy('video_id')
            ->get(['video_id', DB::raw('count(distinct `id`) as `comments`')])
            ->toArray();

        foreach ($favoriteVideosCommentsData as $videoComentsDatum) {
            $key = $videoComentsDatum['video_id'];
            unset($videoComentsDatum['video_id']);
            $favoriteVideosCommentsDataRelated[$key] = $videoComentsDatum;
        }

        $favoriteVideosFollowersTwoData = Followers::whereIn('user_id', $extraTablesUserIds)
            ->where('follower_id', '=', (int)$user_id)
            ->groupBy('user_id')
            ->get(['user_id', DB::raw('count(distinct `follower_id`) as `following`')])
            ->toArray();

        foreach ($favoriteVideosFollowersTwoData as $videoFollowersDatum) {
            $key = $videoFollowersDatum['user_id'];
            unset($videoFollowersDatum['user_id']);
            $favoriteVideosFollowersTwoDataRelated[$key] = $videoFollowersDatum;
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

            if (array_key_exists($favoriteVideoData['data'][$key]['id'], $favoriteVideosCommentsDataRelated)) {
                $favoriteVideoData['data'][$key] = array_merge($favoriteVideoData['data'][$key], $favoriteVideosCommentsDataRelated[$favoriteVideoData['data'][$key]['id']]);
            } else {
                $favoriteVideoData['data'][$key]['comments'] = 0;
            }

            if (array_key_exists($favoriteVideoData['data'][$key]['user_id'], $favoriteVideosFollowersTwoDataRelated)) {
                $favoriteVideoData['data'][$key] = array_merge($favoriteVideoData['data'][$key], $favoriteVideosFollowersTwoDataRelated[$favoriteVideoData['data'][$key]['user_id']]);
            } else {
                $favoriteVideoData['data'][$key]['following'] = 0;
            }

            $favoriteVideoData['data'][$key]['comments'] = viewsFormat((int)$favoriteVideoData['data'][$key]['comments']);
            $favoriteVideoData['data'][$key]['likes'] = viewsFormat((int)$favoriteVideoData['data'][$key]['likes']);
            $favoriteVideoData['data'][$key]['views'] = viewsFormat((int)$favoriteVideoData['data'][$key]['views']);
        }

        if ($following = Redis::get('following' . $cachedVarNameParts)) {
            Redis::expire('following' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
            $following = json_decode($following, TRUE);
        } else {
            $following = $user
                ->following()
                ->pluck('user_id', 'user_id')
                ->toArray();

            Redis::setex('following' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($following));
        }

        $followingVideos = Videos::whereIn('videos.user_id', $following);

        $followingVideoData['current_page'] = 1;

        if ($request->has('page'))
            $followingVideoData['current_page'] = $request->page;

        $followingVideoData['path'] = URL::current();

        if (!empty ($preferences['categories'])) {
            $followingVideos = $followingVideos
                ->leftJoin('category_videos', 'category_videos.video_id', '=', 'videos.id')
                ->orderByRaw('FIELD(`category_id`, ' . implode(', ', $preferences['categories']) . ') DESC');
        }

        if (!empty ($preferences['tags'])) {
            $followingVideos = $followingVideos
                ->leftJoin('tag_videos', 'tag_videos.video_id', '=', 'videos.id')
                ->orderByRaw('FIELD(`tag_id`, ' . implode(', ', $preferences['tags']) . ') DESC');
        }

        if (!empty ($preferences['categories']) || !empty ($preferences['tags'])) {
            $followingVideos = $followingVideos
                ->distinct();
        }

        if($followingVideoData['total'] = Redis::get('followingVideoDataTotal' . $cachedVarNameParts)) {
            Redis::expire('followingVideoDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
        } else {
            $followingVideoData['total'] = $followingVideos
                ->count('videos.id');

            Redis::setex('followingVideoDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'), $followingVideoData['total']);
        }

        if ($orderBy == 'duration') {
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
                    ->get(['videos.id', 'title', 'videos.slug', 'videos.views', 'filter_duration', 'duration', 'playlist', 'preview', 'videos.user_id', 'hidden', 'approved', 'videos.created_at', 'videos.updated_at', 'likes_percent'])
                    ->toArray();

                Redis::setex('followingVideoDataData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($followingVideoData['data']));
            }
        } else {
            $followingVideoData['data'] = $followingVideoIds;
        }

        $followingVideos = new LengthAwarePaginator($followingVideoData['data'], $followingVideoData['total'], $followingVideoData['per_page'], $followingVideoData['current_page'], ['path' => $followingVideoData['path']]);

        if ($followingVideoData = Redis::get('followingVideoData' . $cachedVarNameParts)) {
            Redis::expire('followingVideoData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
            $followingVideoData = json_decode($followingVideoData, TRUE);
        } else {
            $followingVideoData = $followingVideos->toArray();

            foreach ($followingVideoData['data'] as $key => $value) {
                if ($followingVideoData['data'][$key]['playlist']) {
                    $followingVideoData['data'][$key]['created_at'] = date('d-m-Y', strtotime( $followingVideoData['data'][$key]['created_at']));
                    $followingVideoData['data'][$key]['updated_at'] = date('d-m-Y', strtotime( $followingVideoData['data'][$key]['updated_at']));
                    $followingVideoData['data'][$key]['reel'] = FALSE;
                    $followingVideoData['data'][$key]['processing'] = FALSE;

                    if (preg_match('/\.mp4$/i',  $followingVideoData['data'][$key]['playlist']) && count(Storage::disk('public')->files(pathinfo( $followingVideoData['data'][$key]['playlist'], PATHINFO_DIRNAME))) > 3)
                        $followingVideoData['data'][$key]['processing'] = TRUE;

                    $followingVideoData['data'][$key]['moderation'] = preg_match('/\.mp4$/',  $followingVideoData['data'][$key]['playlist']) && !(bool) $followingVideoData['data'][$key]['approved'];

                    $followingVideosPath = pathinfo($followingVideoData['data'][$key]['playlist'], PATHINFO_DIRNAME);

                    if (preg_match('/\.mp4$/i',  $followingVideoData['data'][$key]['playlist'])) {
                        $followingVideoData['data'][$key]['live_preview'] =  $followingVideoData['data'][$key]['playlist'];
                    } else {
                        preg_match_all('/^\d.+\./imu', Storage::disk('public')->get($followingVideoData['data'][$key]['playlist']), $mp4base, PREG_PATTERN_ORDER);
                        $mp4base = $mp4base[0];

                        preg_match_all('/(?<=x)\d+/siu', Storage::disk('public')->get($followingVideoData['data'][$key]['playlist']), $mp4baseKeys, PREG_PATTERN_ORDER);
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

                        if (Storage::disk('public')->exists($followingVideosPath . DIRECTORY_SEPARATOR . 'live_preview.mp4') && (($followingVideoData['data'][$key]['filter_duration'] == 1 && $followingVideoData['data'][$key]['duration'] > '0:20') || $followingVideoData['data'][$key]['filter_duration'] > 1)) {
                            $content = Storage::disk('public')->get($followingVideosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'm3u8');

                            preg_match_all('/(?<=#EXTINF:)\d+(\.\d+)?/i', $content, $times, PREG_PATTERN_ORDER);
                            $times = $times[0];

                            if (count($times) >= 11) {
                                $followingVideoData['data'][$key]['live_preview'] = $followingVideosPath . DIRECTORY_SEPARATOR . 'live_preview.mp4';
                            } else {
                                $followingVideoData['data'][$key]['live_preview'] = $followingVideosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                            }
                        } else {
                            $followingVideoData['data'][$key]['live_preview'] = $followingVideosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                        }
                    }

                    $followingVideoData['data'][$key]['thumbnails'] = [];

                    if (Storage::disk('public')->exists($followingVideosPath . DIRECTORY_SEPARATOR . 'thumbs')) {
                        $followingVideoData['data'][$key]['thumbnails'] = Storage::disk('public')->files($followingVideosPath . DIRECTORY_SEPARATOR . 'thumbs');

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
                } else {
                    DB::table('videos')
                        ->delete($followingVideoData['data'][$key]['id']);

                    unset($followingVideoData['data'][$key]);
                }
            }

            Redis::setex('followingVideoData' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($followingVideoData));
        }

        $extraTablesVideoIds = $extraTablesUserIds = $followingVideosUserDataRelated =  $followingVideosLikesDataRelated =  $followingVideosLikesTwoDataRelated =  $followingVideosFavoritesDataRelated =  $followingVideosCommentsDataRelated =  $followingVideosFollowersTwoDataRelated = [];

        foreach ($followingVideoData['data'] as  $followingVideoDatum) {
            $extraTablesVideoIds[] =  $followingVideoDatum['id'];

            if ( $followingVideoDatum['user_id'])
                $extraTablesUserIds[] =  $followingVideoDatum['user_id'];
        }

        $extraTablesVideoIds = array_unique($extraTablesVideoIds);
        $extraTablesUserIds = array_unique($extraTablesUserIds);

        $followingVideosUserData = User::whereIn('users.id', $extraTablesUserIds)
            ->get(['users.id as user_id', 'role_id', 'users.name as user_name', 'slug as user_slug', DB::raw('0 as `creator`'), DB::raw('0 as `external_creator`')])
            ->toArray();

        foreach ($followingVideosUserData as $followingVideosUserDatum) {
            foreach ($roles as $name => $role_id) {
                if ($role_id === $followingVideosUserDatum['role_id'])
                    $followingVideosUserDatum[$name] = 1;
            }

            $key = $followingVideosUserDatum['user_id'];
            unset($followingVideosUserDatum['user_id'], $followingVideosUserDatum['role_id']);
            $followingVideosUserDataRelated[$key] = $followingVideosUserDatum;
        }

        $followingVideosLikesData = VideosLikes::whereIn('video_id', $extraTablesVideoIds)
            ->groupBy('video_id')
            ->get(['video_id', DB::raw('count(distinct `videos_likes`.`user_id`) as `likes`')])
            ->toArray();

        foreach ($followingVideosLikesData as $videoLikesDatum) {
            $key = $videoLikesDatum['video_id'];
            unset($videoLikesDatum['video_id']);
            $followingVideosLikesDataRelated[$key] = $videoLikesDatum;
        }

        $followingVideosLikesTwoData = VideosLikes::whereIn('video_id', $extraTablesVideoIds)
            ->where('user_id', '=', (int)$user_id)
            ->groupBy('video_id')
            ->get(['video_id', DB::raw('count(distinct `video_id`) as `liked`')])
            ->toArray();

        foreach ($followingVideosLikesTwoData as $videoLikesDatum) {
            $key = $videoLikesDatum['video_id'];
            unset($videoLikesDatum['video_id']);
            $followingVideosLikesTwoDataRelated[$key] = $videoLikesDatum;
        }

        $followingVideosFavoritesData = VideosFavorites::whereIn('video_id', $extraTablesVideoIds)
            ->groupBy('video_id')
            ->get(['video_id', DB::raw('count(distinct `user_id`) as `favorites`')])
            ->toArray();

        foreach ($followingVideosFavoritesData as $videoFavoritesDatum) {
            $key = $videoFavoritesDatum['video_id'];
            unset($videoFavoritesDatum['video_id']);
            $followingVideosFavoritesDataRelated[$key] = $videoFavoritesDatum;
        }

        $followingVideosCommentsData = Comments::whereIn('video_id', $extraTablesVideoIds)
            ->groupBy('video_id')
            ->get(['video_id', DB::raw('count(distinct `id`) as `comments`')])
            ->toArray();

        foreach ($followingVideosCommentsData as $videoComentsDatum) {
            $key = $videoComentsDatum['video_id'];
            unset($videoComentsDatum['video_id']);
            $followingVideosCommentsDataRelated[$key] = $videoComentsDatum;
        }

        $followingVideosFollowersTwoData = Followers::whereIn('user_id', $extraTablesUserIds)
            ->where('follower_id', '=', (int)$user_id)
            ->groupBy('user_id')
            ->get(['user_id', DB::raw('count(distinct `follower_id`) as `following`')])
            ->toArray();

        foreach ($followingVideosFollowersTwoData as $videoFollowersDatum) {
            $key = $videoFollowersDatum['user_id'];
            unset($videoFollowersDatum['user_id']);
            $followingVideosFollowersTwoDataRelated[$key] = $videoFollowersDatum;
        }

        foreach ($followingVideoData['data'] as $key => $value) {
            if (array_key_exists($followingVideoData['data'][$key]['user_id'],  $followingVideosUserDataRelated)) {
                $followingVideoData['data'][$key] = array_merge( $followingVideoData['data'][$key],  $followingVideosUserDataRelated[ $followingVideoData['data'][$key]['user_id']]);
            } else {
                $followingVideoData['data'][$key]['user_name'] =  $followingVideoData['data'][$key]['user_slug'] = NULL;
                $followingVideoData['data'][$key]['creator'] =  $followingVideoData['data'][$key]['external_creator'] = 0;
            }

            if (array_key_exists($followingVideoData['data'][$key]['id'],  $followingVideosLikesDataRelated)) {
                $followingVideoData['data'][$key] = array_merge( $followingVideoData['data'][$key],  $followingVideosLikesDataRelated[ $followingVideoData['data'][$key]['id']]);
            } else {
                $followingVideoData['data'][$key]['likes'] = 0;
            }

            if (array_key_exists($followingVideoData['data'][$key]['id'],  $followingVideosLikesTwoDataRelated)) {
                $followingVideoData['data'][$key] = array_merge( $followingVideoData['data'][$key],  $followingVideosLikesTwoDataRelated[ $followingVideoData['data'][$key]['id']]);
            } else {
                $followingVideoData['data'][$key]['liked'] = 0;
            }

            if (array_key_exists($followingVideoData['data'][$key]['id'],  $followingVideosFavoritesDataRelated)) {
                $followingVideoData['data'][$key] = array_merge( $followingVideoData['data'][$key],  $followingVideosFavoritesDataRelated[ $followingVideoData['data'][$key]['id']]);
            } else {
                $followingVideoData['data'][$key]['favorites'] = 0;
            }

            if (array_key_exists($followingVideoData['data'][$key]['id'],  $followingVideosCommentsDataRelated)) {
                $followingVideoData['data'][$key] = array_merge( $followingVideoData['data'][$key],  $followingVideosCommentsDataRelated[ $followingVideoData['data'][$key]['id']]);
            } else {
                $followingVideoData['data'][$key]['comments'] = 0;
            }

            if (array_key_exists($followingVideoData['data'][$key]['user_id'],  $followingVideosFollowersTwoDataRelated)) {
                $followingVideoData['data'][$key] = array_merge( $followingVideoData['data'][$key],  $followingVideosFollowersTwoDataRelated[ $followingVideoData['data'][$key]['user_id']]);
            } else {
                $followingVideoData['data'][$key]['following'] = 0;
            }

            $followingVideoData['data'][$key]['comments'] = viewsFormat((int)$followingVideoData['data'][$key]['comments']);
            $followingVideoData['data'][$key]['likes'] = viewsFormat((int)$followingVideoData['data'][$key]['likes']);
            $followingVideoData['data'][$key]['views'] = viewsFormat((int)$followingVideoData['data'][$key]['views']);
        }

        $reels = Reels::where('reels.user_id', '=', $user_id);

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
                    ->get(['reels.id', 'title', 'reels.slug', 'reels.views', 'reel_path', 'preview', 'reels.user_id', 'hidden', 'approved', 'reels.created_at', 'reels.updated_at', 'likes_percent'])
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

        $extraTablesReelIds = $extraTablesUserIds = $reelUserDataRelated = $reelLikesDataRelated = $reelLikesTwoDataRelated = $reelFavoritesDataRelated = $reelCommentsDataRelated = [];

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

        $reelsCommentsData = ReelsComments::whereIn('reel_id', $extraTablesReelIds)
            ->groupBy('reel_id')
            ->get(['reel_id', DB::raw('count(distinct `id`) as `comments`')])
            ->toArray();

        foreach ($reelsCommentsData as $reelComentsDatum) {
            $key = $reelComentsDatum['reel_id'];
            unset($reelComentsDatum['reel_id']);
            $reelCommentsDataRelated[$key] = $reelComentsDatum;
        }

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

            if (array_key_exists($reelData['data'][$key]['id'], $reelCommentsDataRelated)) {
                $reelData['data'][$key] = array_merge($reelData['data'][$key], $reelCommentsDataRelated[$reelData['data'][$key]['id']]);
            } else {
                $reelData['data'][$key]['comments'] = 0;
            }

            $reelData['data'][$key]['created_at'] = date('d-m-Y', strtotime($reelData['data'][$key]['created_at']));
            $reelData['data'][$key]['updated_at'] = date('d-m-Y', strtotime($reelData['data'][$key]['updated_at']));
            $reelData['data'][$key]['reel'] = TRUE;
            $reelData['data'][$key]['processing'] = FALSE;
            $reelData['data'][$key]['moderation'] = !(bool)$reelData['data'][$key]['approved'];
            $reelData['data'][$key]['comments'] = viewsFormat((int)$reelData['data'][$key]['comments']);
            $reelData['data'][$key]['likes'] = viewsFormat((int)$reelData['data'][$key]['likes']);
            $reelData['data'][$key]['views'] = viewsFormat((int)$reelData['data'][$key]['views']);
        }

        if ($favoriteReelIds = Redis::get('favoriteReelIds' . $cachedVarNameParts)) {
            Redis::expire('favoriteReelIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
            $favoriteReelIds = json_decode($favoriteReelIds, TRUE);
        } else {
            $favoriteReelIds = ReelsFavorites::where('user_id', '=', $user_id)
                ->pluck('reel_id')
                ->toArray();

            Redis::setex('favoriteReelIds' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($favoriteReelIds));
        }

        $favoriteReels = Reels::whereIn('reels.id', $favoriteReelIds);

        if (!empty ($preferences['categories']) || !empty ($preferences['tags'])) {
            $favoriteReels = $favoriteReels
                ->distinct();
        }

        if ($favoriteReelData['total'] = Redis::get('favoriteReelDataTotal' . $cachedVarNameParts)) {
            Redis::expire('favoriteReelDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
        } else {
            $favoriteReelData['total'] = $favoriteReels
                ->count('reels.id');

            Redis::setex('favoriteReelDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'), $favoriteReelData['total']);
        }

        if (!empty ($preferences['categories'])) {
            $favoriteReels = $favoriteReels
                ->leftJoin('category_reels', 'category_reels.reel_id', '=', 'reels.id')
                ->orderByRaw('FIELD(`category_id`, ' . implode(', ', $preferences['categories']) . ') DESC');
        }

        if (!empty ($preferences['tags'])) {
            $favoriteReels = $favoriteReels
                ->leftJoin('tag_reels', 'tag_reels.reel_id', '=', 'reels.id')
                ->orderByRaw('FIELD(`tag_id`, ' . implode(', ', $preferences['tags']) . ') DESC');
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

        $favoriteReelData['data'] = new Reels();

        if (!empty($favoriteReelIdsFinal)) {
            if ($favoriteVideoData['data'] = Redis::get('favoriteVideoData' . $cachedVarNameParts)) {
                Redis::expire('favoriteVideoData' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                $favoriteVideoData['data'] = json_decode($favoriteVideoData['data'], TRUE);
            } else {
                $favoriteReelData['data'] = new Reels();

                $favoriteReelData['data'] = $favoriteReelData['data']
                    ->whereIn('id', $favoriteReelIdsFinal)
                    ->orderByRaw('FIELD(`id`, ' . implode(', ', $favoriteReelIdsFinal) . ') ASC')
                    ->get(['reels.id', 'title', 'reels.slug', 'reels.views', 'reel_path', 'preview', 'reels.user_id', 'hidden', 'approved', 'reels.created_at', 'reels.updated_at', 'likes_percent'])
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

        $extraTablesReelIds = $extraTablesUserIds = $favoriteReelUserDataRelated = $favoriteReelLikesDataRelated = $favoriteReelLikesTwoDataRelated = $favoriteReelFavoritesDataRelated = $favoriteReelCommentsDataRelated = $favoriteReelsFollowersTwoDataRelated = [];

        foreach ($favoriteReelData['data'] as $favoriteReelDatum) {
            $extraTablesReelIds[] = $favoriteReelDatum['id'];

            if ($favoriteReelDatum['user_id'])
                $extraTablesUserIds[] = $favoriteReelDatum['user_id'];
        }

        $extraTablesReelIds = array_unique($extraTablesReelIds);
        $extraTablesUserIds = array_unique($extraTablesUserIds);

        $favoriteReelUserData = User::whereIn('users.id', $extraTablesUserIds)
            ->get(['users.id as user_id', 'role_id', 'users.name as user_name', 'slug as user_slug', DB::raw('0 as `creator`'), DB::raw('0 as `external_creator`')])
            ->toArray();

        foreach ($favoriteReelUserData as $favoriteReelUserDatum) {
            foreach ($roles as $name => $role_id) {
                if ($role_id === $favoriteReelUserDatum['role_id'])
                    $favoriteReelUserDatum[$name] = 1;
            }

            $key = $favoriteReelUserDatum['user_id'];
            unset($favoriteReelUserDatum['user_id'], $favoriteReelUserDatum['role_id']);
            $favoriteReelUserDataRelated[$key] = $favoriteReelUserDatum;
        }

        $favoriteReelsLikesData = ReelsLikes::whereIn('reel_id', $extraTablesReelIds)
            ->groupBy('reel_id')
            ->get(['reel_id', DB::raw('count(distinct `reels_likes`.`user_id`) as `likes`')])
            ->toArray();

        foreach ($favoriteReelsLikesData as $favoriteReelLikesDatum) {
            $key = $favoriteReelLikesDatum['reel_id'];
            unset($favoriteReelLikesDatum['reel_id']);
            $favoriteReelLikesDataRelated[$key] = $favoriteReelLikesDatum;
        }

        $favoriteReelsLikesTwoData = ReelsLikes::whereIn('reel_id', $extraTablesReelIds)
            ->where('user_id', '=', (int)$user_id)
            ->groupBy('reel_id')
            ->get(['reel_id', DB::raw('count(distinct `reel_id`) as `liked`')])
            ->toArray();

        foreach ($favoriteReelsLikesTwoData as $favoriteReelLikesDatum) {
            $key = $favoriteReelLikesDatum['reel_id'];
            unset($favoriteReelLikesDatum['reel_id']);
            $favoriteReelLikesTwoDataRelated[$key] = $favoriteReelLikesDatum;
        }

        $favoriteReelsFavoritesData = ReelsFavorites::whereIn('reel_id', $extraTablesReelIds)
            ->groupBy('reel_id')
            ->get(['reel_id', DB::raw('count(distinct `user_id`) as `favorites`')])
            ->toArray();

        foreach ($favoriteReelsFavoritesData as $favoriteReelFavoritesDatum) {
            $key = $favoriteReelFavoritesDatum['reel_id'];
            unset($favoriteReelFavoritesDatum['reel_id']);
            $favoriteReelFavoritesDataRelated[$key] = $favoriteReelFavoritesDatum;
        }

        $favoriteReelsCommentsData = ReelsComments::whereIn('reel_id', $extraTablesReelIds)
            ->groupBy('reel_id')
            ->get(['reel_id', DB::raw('count(distinct `id`) as `comments`')])
            ->toArray();

        foreach ($favoriteReelsCommentsData as $favoriteReelComentsDatum) {
            $key = $favoriteReelComentsDatum['reel_id'];
            unset($favoriteReelComentsDatum['reel_id']);
            $favoriteReelCommentsDataRelated[$key] = $favoriteReelComentsDatum;
        }

        $favoriteReelsFollowersTwoData = Followers::whereIn('user_id', $extraTablesUserIds)
            ->where('follower_id', '=', (int)$user_id)
            ->groupBy('user_id')
            ->get(['user_id', DB::raw('count(distinct `follower_id`) as `following`')])
            ->toArray();

        foreach ($favoriteReelsFollowersTwoData as $reelFollowersDatum) {
            $key = $reelFollowersDatum['user_id'];
            unset($reelFollowersDatum['user_id']);
            $favoriteReelsFollowersTwoDataRelated[$key] = $reelFollowersDatum;
        }

        foreach ($favoriteReelData['data'] as $key => $favoriteReel) {
            if (array_key_exists($favoriteReelData['data'][$key]['user_id'], $favoriteReelUserDataRelated)) {
                $favoriteReelData['data'][$key] = array_merge($favoriteReelData['data'][$key], $favoriteReelUserDataRelated[$favoriteReelData['data'][$key]['user_id']]);
            } else {
                $favoriteReelData['data'][$key]['user_name'] = $favoriteReelData['data'][$key]['user_slug'] = NULL;
                $favoriteReelData['data'][$key]['creator'] = $favoriteReelData['data'][$key]['external_creator'] = 0;
            }

            if (array_key_exists($favoriteReelData['data'][$key]['id'], $favoriteReelLikesDataRelated)) {
                $favoriteReelData['data'][$key] = array_merge($favoriteReelData['data'][$key], $favoriteReelLikesDataRelated[$favoriteReelData['data'][$key]['id']]);
            } else {
                $favoriteReelData['data'][$key]['likes'] = 0;
            }

            if (array_key_exists($favoriteReelData['data'][$key]['id'], $favoriteReelLikesTwoDataRelated)) {
                $favoriteReelData['data'][$key] = array_merge($favoriteReelData['data'][$key], $favoriteReelLikesTwoDataRelated[$favoriteReelData['data'][$key]['id']]);
            } else {
                $favoriteReelData['data'][$key]['liked'] = 0;
            }

            if (array_key_exists($favoriteReelData['data'][$key]['id'], $favoriteReelFavoritesDataRelated)) {
                $favoriteReelData['data'][$key] = array_merge($favoriteReelData['data'][$key], $favoriteReelFavoritesDataRelated[$favoriteReelData['data'][$key]['id']]);
            } else {
                $favoriteReelData['data'][$key]['favorites'] = 0;
            }

            if (array_key_exists($favoriteReelData['data'][$key]['id'], $favoriteReelCommentsDataRelated)) {
                $favoriteReelData['data'][$key] = array_merge($favoriteReelData['data'][$key], $favoriteReelCommentsDataRelated[$favoriteReelData['data'][$key]['id']]);
            } else {
                $favoriteReelData['data'][$key]['comments'] = 0;
            }

            if (array_key_exists($favoriteReelData['data'][$key]['user_id'], $favoriteReelsFollowersTwoDataRelated)) {
                $favoriteReelData['data'][$key] = array_merge($favoriteReelData['data'][$key], $favoriteReelsFollowersTwoDataRelated[$favoriteReelData['data'][$key]['user_id']]);
            } else {
                $favoriteReelData['data'][$key]['following'] = 0;
            }

            $favoriteReelData['data'][$key]['created_at'] = date('d-m-Y', strtotime($favoriteReelData['data'][$key]['created_at']));
            $favoriteReelData['data'][$key]['updated_at'] = date('d-m-Y', strtotime($favoriteReelData['data'][$key]['updated_at']));
            $favoriteReelData['data'][$key]['reel'] = TRUE;
            $favoriteReelData['data'][$key]['processing'] = FALSE;
            $favoriteReelData['data'][$key]['moderation'] = !(bool)$favoriteReelData['data'][$key]['approved'];
            $favoriteReelData['data'][$key]['comments'] = viewsFormat((int)$favoriteReelData['data'][$key]['comments']);
            $favoriteReelData['data'][$key]['likes'] = viewsFormat((int)$favoriteReelData['data'][$key]['likes']);
            $favoriteReelData['data'][$key]['views'] = viewsFormat((int)$favoriteReelData['data'][$key]['views']);
        }

        $followingReels = Reels::whereIn('reels.user_id', $following);

        if (!empty ($preferences['categories']) || !empty ($preferences['tags'])) {
            $followingReels = $followingReels
                ->distinct();
        }

        if ($followingReelData['total'] = Redis::get('followingReelDataTotal' . $cachedVarNameParts)) {
            Redis::expire('followingReelDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
        } else {
            $followingReelData['total'] = $followingReels
                ->count('reels.id');

            Redis::setex('followingReelDataTotal' . $cachedVarNameParts, setting('site.redis_cache_ttl'), $followingReelData['total']);
        }

        if (!empty ($preferences['categories'])) {
            $followingReels = $followingReels
                ->leftJoin('category_reels', 'category_reels.reel_id', '=', 'reels.id')
                ->orderByRaw('FIELD(`category_id`, ' . implode(', ', $preferences['categories']) . ') DESC');
        }

        if (!empty ($preferences['tags'])) {
            $followingReels = $followingReels
                ->leftJoin('tag_reels', 'tag_reels.reel_id', '=', 'reels.id')
                ->orderByRaw('FIELD(`tag_id`, ' . implode(', ', $preferences['tags']) . ') DESC');
        }

        $followingReelData['current_page'] = 1;

        if ($request->has('page'))
            $followingReelData['current_page'] = $request->page;

        $followingReelData['path'] = URL::current();

        $followingReels = $followingReels
            ->orderBy('reels.' . $rOrderBy, 'DESC');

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
                    ->get(['reels.id', 'title', 'reels.slug', 'reels.views', 'reel_path', 'preview', 'reels.user_id', 'hidden', 'approved', 'reels.created_at', 'reels.updated_at', 'likes_percent'])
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

        $extraTablesReelIds = $extraTablesUserIds = $followingReelsUserDataRelated = $followingReelsLikesDataRelated = $followingReelsLikesTwoDataRelated = $followingReelsFavoritesDataRelated = $followingReelsFavoritesTwoDataRelated = $followingReelCommentsDataRelated = [];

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
            $followingReelsLikesDataRelated[$key] = $reelLikesDatum;
        }

        $followingReelsLikesTwoData = ReelsLikes::whereIn('reel_id', $extraTablesReelIds)
            ->where('user_id', '=', (int)$user_id)
            ->groupBy('reel_id')
            ->get(['reel_id', DB::raw('count(distinct `reel_id`) as `liked`')])
            ->toArray();

        foreach ($followingReelsLikesTwoData as $reelLikesDatum) {
            $key = $reelLikesDatum['reel_id'];
            unset($reelLikesDatum['reel_id']);
            $followingReelsLikesTwoDataRelated[$key] = $reelLikesDatum;
        }

        $followingReelsFavoritesData = ReelsFavorites::whereIn('reel_id', $extraTablesReelIds)
            ->groupBy('reel_id')
            ->get(['reel_id', DB::raw('count(distinct `user_id`) as `favorites`')])
            ->toArray();

        foreach ($followingReelsFavoritesData as $reelFavoritesDatum) {
            $key = $reelFavoritesDatum['reel_id'];
            unset($reelFavoritesDatum['reel_id']);
            $followingReelsFavoritesDataRelated[$key] = $reelFavoritesDatum;
        }

        $followingReelsFavoritesTwoData = ReelsFavorites::whereIn('reel_id', $extraTablesReelIds)
            ->where('user_id', '=', (int)$user_id)
            ->groupBy('reel_id')
            ->get(['reel_id', DB::raw('count(distinct `reel_id`) as `favorite`')])
            ->toArray();

        foreach ($followingReelsFavoritesTwoData as $reelFavoritesDatum) {
            $key = $reelFavoritesDatum['reel_id'];
            unset($reelFavoritesDatum['reel_id']);
            $followingReelsFavoritesTwoDataRelated[$key] = $reelFavoritesDatum;
        }

        $followingReelsCommentsData = ReelsComments::whereIn('reel_id', $extraTablesReelIds)
            ->groupBy('reel_id')
            ->get(['reel_id', DB::raw('count(distinct `id`) as `comments`')])
            ->toArray();

        foreach ($followingReelsCommentsData as $followingReelComentsDatum) {
            $key = $followingReelComentsDatum['reel_id'];
            unset($followingReelComentsDatum['reel_id']);
            $followingReelCommentsDataRelated[$key] = $followingReelComentsDatum;
        }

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

            if (array_key_exists($followingReelData['data'][$key]['id'], $followingReelCommentsDataRelated)) {
                $followingReelData['data'][$key] = array_merge($followingReelData['data'][$key], $followingReelCommentsDataRelated[$followingReelData['data'][$key]['id']]);
            } else {
                $followingReelData['data'][$key]['comments'] = 0;
            }

            $followingReelData['data'][$key]['created_at'] = date('d-m-Y', strtotime($followingReelData['data'][$key]['created_at']));
            $followingReelData['data'][$key]['updated_at'] = date('d-m-Y', strtotime($followingReelData['data'][$key]['updated_at']));
            $followingReelData['data'][$key]['reel'] = TRUE;
            $followingReelData['data'][$key]['processing'] = FALSE;
            $followingReelData['data'][$key]['moderation'] = !(bool)$followingReelData['data'][$key]['approved'];
            $followingReelData['data'][$key]['comments'] = viewsFormat((int)$followingReelData['data'][$key]['comments']);
            $followingReelData['data'][$key]['likes'] = viewsFormat((int)$followingReelData['data'][$key]['likes']);
            $followingReelData['data'][$key]['views'] = viewsFormat((int)$followingReelData['data'][$key]['views']);
        }

        $data['videoData'] = $videoData;
        $data['reelData'] = $reelData;
        $data['favoriteVideoData'] = $favoriteVideoData;
        $data['favoriteReelData'] = $favoriteReelData;
        $data['followingVideoData'] = $followingVideoData;
        $data['followingReelData'] = $followingReelData;

        return response()->json($data)->header('X-Inertia', 'true');
    }

    public function getVerified (Request $request) {
        if ($request->hasFile('file') && $request->file('file')->isValid()) {
            $file = $request->file;
            $user = User::find(Auth::id());
            $path = 'users' . DIRECTORY_SEPARATOR . date('FY') . DIRECTORY_SEPARATOR;
            $filename = $this->generateFileName($file, $path);

            $file->storeAs($path, $filename.'.'.$file->getClientOriginalExtension(), 'public');

            $oldFiles = json_decode($user->creator_file, TRUE);

            $user->creator_file = json_encode([
                [
                    'download_link' => $path . $filename . '.' . $file->getClientOriginalExtension(),
                    'original_name' => $file->getClientOriginalName()
                ]
            ]);

            $user->saveOrFail();

            if (!is_null($oldFiles) && !empty($oldFiles)) {
                foreach ($oldFiles as $oldFile) {
                    Storage::disk('public')
                        ->delete($oldFile['download_link']);
                }
            }

            $templateData['id'] = $user->id;

            Mail::send('email.account.verificationRequest', ['data' => $templateData], function($message) {
                $message->to(setting('site.creator_request_email'));
                $message->subject('Account Verification Request notification');
            });

            return redirect()->route('dashboard')->with('success', 'Your account verification document has been successfully sent.');
        } else {
            return back()
              ->with('error', 'There is an issue with your account verification document. Please try again later.');
        }
    }

    public function getPreferencesData (Request $request) {
        if ($request->has('dataType')) {
            $dataType = $request->dataType;
        } else {
            $dataType = 'categories';
        }

        switch ($dataType) {
            case 'categories':
                $model = new Categories();
                $table = 'categories';
                $joinedField = 'category_id';
                $joinedTable = 'category_users';
                $orderField = 'category_name';
                $whereCondition = "lower(" . $orderField .  ") like '%" . mb_strtolower(str_replace(" ", "-", trim($request->filter)), "UTF-8") . "%'";

                $select = [
                    'categories.id',
                    DB::raw('category_name AS name'),
                    DB::raw('\'categories\' AS type'),
                    DB::raw('if(`category_users`.`category_id` is not null, TRUE, FALSE) as `checked`')
                ];
                break;
            case 'tags':
                $model = new Tags();
                $table = 'tags';
                $joinedField = 'tag_id';
                $joinedTable = 'tag_users';
                $orderField = 'tag';
                $whereCondition = $orderField .  " like '%" . mb_strtolower(str_replace(" ", "-", trim($request->filter)), "UTF-8") . "%'";

                $select = [
                    'tags.id',
                    DB::raw("CONCAT(UPPER(SUBSTRING(REPLACE(tag, '-', ' '), 1, 1)), LOWER(SUBSTRING(REPLACE(tag, '-', ' '), 2))) AS name"),
                    DB::raw('\'tags\' AS type'),
                    DB::raw('if(`tag_users`.`tag_id` is not null, TRUE, FALSE) as `checked`')
                ];
                break;
        }

        $preferencesData = $model::where($table . '.hidden', '=', 0);

        if ($request->has('filter') && strlen($request->filter) > 2) {
            $preferencesData = $preferencesData
                ->whereRaw($whereCondition);
        }

        $preferencesData = $preferencesData
            ->leftJoin($joinedTable, function (JoinClause $join) use ($table, $joinedTable, $joinedField) {
                $join->on(function ($join) use ($table, $joinedTable, $joinedField) {
                    $join
                        ->on($table . '.id', '=', $joinedTable . '.' . $joinedField)
                        ->where($joinedTable . '.user_id', '=', (int)Auth::id());
                });
            })
            ->select($select)
            ->orderBy($orderField, 'ASC')
            ->paginate(setting('site.cattags_per_scroll'), ['*'], 'discoverScrollPage')
            ->appends($request->except(['discoverScrollPage','_token']))
            ->toArray();

        if (Auth::id() && (!$request->has('discoverScrollPage') || ($request->has('discoverScrollPage') && $request->discoverScrollPage == 1))) {
            $preferencesData['checked']['categories'] = CategoryUser::where('user_id', '=', Auth::id())
                ->join('categories', 'categories.id', '=', 'category_users.category_id')
                ->get(['category_id', 'category_name AS name', DB::raw('\'categories\' AS type')])
                ->toArray();
            $preferencesData['checked']['tags'] = TagUser::where('user_id', '=', Auth::id())
                ->join('tags', 'tags.id', '=', 'tag_users.tag_id')
                ->get(['tag_id', DB::raw("CONCAT(UPPER(SUBSTRING(REPLACE(tag, '-', ' '), 1, 1)), LOWER(SUBSTRING(REPLACE(tag, '-', ' '), 2))) AS name"), DB::raw('\'tags\' AS type')])
                ->toArray();
        }

        return $preferencesData;
    }

    public function setPreferencesData (Request $request) {
        if ($request->has('preferences') && $request->preferences) {
            $preferences = $request->preferences;
            $user = $request->user();
            $user_id = $user ? $user->id : NULL;

            if ($user_id) {
                CategoryUser::where('user_id', '=', $user_id)
                    ->delete();

                TagUser::where('user_id', '=', $user_id)
                    ->delete();

                if (!empty ($preferences['categories'])) {
                    foreach ($preferences['categories'] as $category) {
                        $categoryUser = new CategoryUser();
                        $categoryUser->category_id = $category;
                        $categoryUser->user_id = Auth::id();
                        $categoryUser->timestamps = false;
                        $categoryUser->saveOrFail();
                    }
                }

                if (!empty ($preferences['tags'])) {
                    foreach ($preferences['tags'] as $tag) {
                        $tagUser = new TagUser();
                        $tagUser->tag_id = $tag;
                        $tagUser->user_id = Auth::id();
                        $tagUser->timestamps = false;
                        $tagUser->saveOrFail();
                    }
                }
            } else {
                if ($request->hasCookie('preferences') !== FALSE) {
                    Cookie::forget('preferences');
                }

                $minutes = 525600;

                if (date('L') &&  date('Y-m-d') <= date('Y') . '-02-29')
                    $minutes = 527040;

                $cookie = Cookie::make('preferences', json_encode($preferences), $minutes, DIRECTORY_SEPARATOR, parse_url(env('APP_URL'), PHP_URL_HOST), TRUE, FALSE);

                return response('')
                    ->withCookie($cookie);
            }
        }
    }

    public function index(Request $request) {
        $route = Route::current()->parametersWithoutNulls();

        $pOrderBy = 'views';
        $pSortOrder = 'desc';

        if (array_key_exists('slugData', $route)) {
            $route = explode('/', $route['slugData']);

            if (
                (
                    array_key_exists(0, $route)
                    &&
                    !in_array($route[0], ['popular', 'top-trending', 'videos-number', 'alphabetical', 'page'])
                )
                ||
                (
                    array_key_exists(1, $route)
                    &&
                    $route[1] !='page'
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[1])
                )
                ||
                (
                    array_key_exists(2, $route)
                    &&
                    !preg_match(Pattern::POSITIVE_NUMBER, $route[2])
                )
            ) {
                abort(404);
            }

            if (in_array($route[0], ['popular', 'top-trending', 'videos-number', 'alphabetical'])) {
                switch ($route[0]) {
                    case 'popular':
                        $request->merge([
                            'porderby' => 'views',
                        ]);
                        break;
                    case 'top-trending':
                        $request->merge([
                            'porderby' => 'videos_views',
                        ]);
                        break;
                     case 'videos-number':
                        $request->merge([
                            'porderby' => 'videos_number',
                        ]);
                        break;
                    case 'alphabetical':
                        $request->merge([
                            'porderby' => 'name',
                            'psortorder' => 'asc',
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
                if ($route[1] == 'page') {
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

            if (!empty($route))
                abort(404);
        }

        if ($request->has('porderby') && $request->porderby)
            $pOrderBy = $request->porderby;

        if ($request->has('psortorder') && $request->psortorder)
            $pSortOrder = $request->psortorder;

        SetRoles::SetRolesSessionRedis();

        $roles = Session::get('roles');

        $pornstars = User::whereIn('role_id', $roles)
            ->where('videos_number', '>', 0)
            ->select(['id', 'role_id', 'users.name', 'slug', 'avatar', 'views', 'videos_number', 'videos_views', DB::raw('0 as `creator`'), DB::raw('0 as `external_creator`')]);

        if ($maxVideos = Redis::get('maxVideos_pornstars')) {
            Redis::expire('maxVideos_pornstars', setting('site.redis_cache_ttl'));
        } else {
            $maxVideos = $pornstars
                ->max('users.views');

            Redis::setex('maxVideos_pornstars', setting('site.redis_cache_ttl'), $maxVideos);
        }
        
        $maxThousands = floor($maxVideos / 1000);

        $pornstars = $pornstars
            ->groupBy('users.id')
            ->orderBy('users.' . $pOrderBy, $pSortOrder);

        $pageNumber = $request->page ?? 1;

        $strPornstarsLinks_Number = 'pornstarsLinks_' . $pageNumber;
        if($pornstarsLinks = Redis::get($strPornstarsLinks_Number)) {
            Redis::expire($strPornstarsLinks_Number, setting('site.redis_cache_ttl'));
        } else {
            $pornstarsLinks = $pornstars
                ->paginate(setting('site.pornstars_per_page'))
                ->onEachSide(2)
                ->links('vendor.pagination.tailwind')
                ->render();

            Redis::setex($strPornstarsLinks_Number, setting('site.redis_cache_ttl'), $pornstarsLinks);
        }

        $strPornstarsData_pageNumber = 'pornstarsData_page' . $pageNumber;
        if($pornstarsData = Redis::get($strPornstarsData_pageNumber)) {
            Redis::expire($strPornstarsData_pageNumber, setting('site.redis_cache_ttl'));
            $pornstarsData = json_decode($pornstarsData, TRUE);
        } else {
            $pornstarsData = $pornstars
                ->paginate(setting('site.pornstars_per_page'))
                ->toArray();

            foreach ($pornstarsData['data'] as $key => $value) {
                foreach ($roles as $name => $role_id) {
                    if ($role_id === $value['role_id'])
                        $pornstarsData['data'][$key][$name] = 1;
                }

                unset($pornstarsData['data'][$key]['role_id']);

                $pornstarsData['data'][$key]['rank'] = $maxThousands - floor($pornstarsData['data'][$key]['views'] / 1000) + 1;
                $pornstarsData['data'][$key]['views'] = viewsFormat((int)$value['views']);
                $pornstarsData['data'][$key]['videos_number'] = viewsFormat((int)$value['videos_number']);
                $pornstarsData['data'][$key]['videos_views'] = viewsFormat((int)$value['videos_views']);
            }
            
            Redis::setex($strPornstarsData_pageNumber, setting('site.redis_cache_ttl'), json_encode($pornstarsData));
        }
        
        $pageTitle = 'Pornstars - ' . setting('site.title');
        $pageDescription = setting('site.description');
        $pageKeywords = setting('site.keywords');
        $pageCanonical = '/pornstars';

        $view = 'pornstars.index';

        $viewData = compact('pageTitle', 'pageDescription', 'pageKeywords', 'pageCanonical', 'pornstarsLinks', 'pornstarsData', 'maxVideos');

        return view($view, $viewData);
    }

    public function followersPage (Request $request) {
        $followers = Auth::user()
            ->followers()
            ->paginate(100, ['*'], 'followersPage')
            ->toJson();

        return $followers;
    }

    public function followingPage (Request $request) {
        $followings = Auth::user()
            ->following()
            ->paginate(100, ['*'], 'followingPage')
            ->toJson();

        return $followings;
    }

    public function authorFollowersPage (Request $request) {
        $followers = '';

        if ($request->has('id') && $request->id && preg_match('#^\d+$#', $request->id)) {
            $followers = User::find($request->id)
                ->followers()
                ->leftJoin('roles', 'roles.id', '=', 'users.role_id')
                ->paginate(100, ['users.*', 'roles.name as role_name'], 'followersPage')
                ->toJson();
        }

        return $followers;
    }

    public function authorFollowingPage (Request $request) {
        $followings = [];

        if ($request->has('id') && $request->id && preg_match('#^\d+$#', $request->id)) {
            $followings = Auth::user()
                ->following()
                ->leftJoin('roles', 'roles.id', '=', 'users.role_id')
                ->paginate(100, ['users.*', 'roles.name as role_name'], 'followingPage')
                ->toJson();
        }

        return $followings;
    }

    public function JSONPornstarsList (Request $request) {
        $roleId = Role::where('name', 'LIKE', '%creator%')
            ->pluck('id')
            ->toArray();

        $pornstars = User::whereIn('role_id', $roleId);

        if ($request->has('pornstar') && strlen($request->pornstar) > 2) {
            $pornstars = $pornstars
                ->where('name', 'LIKE', "{$request->pornstar}%");
        }

        $pornstars = $pornstars
            ->orderBy('name', 'ASC')
            ->paginate(setting('site.upload_form_items_per_scroll'), ['name'])
            ->toJson();

        return $pornstars;
    }
}
