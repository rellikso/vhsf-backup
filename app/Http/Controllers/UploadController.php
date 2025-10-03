<?php

namespace App\Http\Controllers;

use App\Classes\ShellCommand;
use App\Http\Controllers\Controller;
use App\Models\Categories;
use App\Models\CategoryReel;
use App\Models\CategoryVideo;
use App\Models\Durations;
use App\Models\Reels;
use App\Models\ReelsUsers;
use App\Models\TagReel;
use App\Models\Tags;
use App\Models\TagVideo;
use App\Models\User;
use App\Models\Videos;
use App\Models\VideosUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Constraint;
use Intervention\Image\Facades\Image;
use ProtoneMedia\LaravelFFMpeg\Support\FFMpeg;
use TCG\Voyager\Models\Role;

class UploadController extends Controller
{
    private $dimensions = [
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

    public function uploadFile(Request $request) {
        $delPathAttrs = FALSE;

        if ($request->hasFile('video_file') && $request->file('video_file')->isValid()) {
            ini_set('memory_limit', ini_get('upload_max_filesize'));

            $video_file = FFMpeg::open($request->file('video_file'));
            $ratio = $video_file
                ->getVideoStream()
                ->getDimensions()
                ->getRatio()
                ->getValue();

            $duration = $video_file
                ->getDurationInSeconds();

            if ($ratio <= 1 && $duration <= 71) {
                $formData['video_type'] = 'reel';

                if ($request->has('video_id')) {
                    $video = Videos::where('id', '=', $request->video_id)
                        ->where('title', '=', '')
                        ->get()
                        ->count();

                    if ($video > 0) {
                        Videos::destroy($request->video_id);

                        $request->request->remove('video_id');
                    }

                    $delPathAttrs = TRUE;
                }
            } else {
                 $formData['video_type'] = 'video';

                if ($request->has('video_id')) {
                    $video = Reels::where('id', '=', $request->video_id)
                        ->where('title', '=', '')
                        ->get()
                        ->count();

                    if ($video > 0) {
                        Reels::destroy($request->video_id);

                        $request->request->remove('video_id');
                    }

                    $delPathAttrs = TRUE;
                }
            }

            $request->merge([
              'video_type' => $formData['video_type'],
            ]);
        }

        if ($delPathAttrs === TRUE) {
            Storage::delete($request->path);
            $request->request->remove('path');
            $request->request->remove('playlist');
            $request->request->remove('custom_poster');
            $request->request->remove('custom_preview');
            $request->request->remove('default_poster');
            $request->request->remove('default_preview');
        }


      if ($request->has('video_id')) {
            if ($request->video_type === 'video') {
                $video = Videos::find($request->video_id);
            } elseif ($request->video_type === 'reel') {
                $video = Reels::find($request->video_id);
            }
        } else {
            if ($request->video_type === 'video') {
                $video = new Videos();
                $video->title = $video->slug = $video->parsed_from = '';
                $video->hidden = 0;
                $video->approved = 0;
                $video->public = 0;
            } elseif ($request->video_type === 'reel') {
                $video = new Reels();
                $video->title = $video->slug = '';
                $video->hidden = 0;
                $video->approved = 0;
                $video->public = 0;
            }

            $video->user_id = (is_null(Auth::id()) ? 0 : Auth::id());
            $video->saveOrFail();
        }

        $video_id = $video->id;

        $formData['video_id'] = $video_id;

        if (!$request->has('path')) {
            if ($request->video_type === 'video') {
                $path = 'videos' . DIRECTORY_SEPARATOR . '0' . DIRECTORY_SEPARATOR . date('Y/m/d/H/i/s') . DIRECTORY_SEPARATOR . (is_null(Auth::id()) ? '0' : Auth::id()) . DIRECTORY_SEPARATOR . $video->id . DIRECTORY_SEPARATOR;
            } elseif ($request->video_type === 'reel') {
                $path = 'reels' . DIRECTORY_SEPARATOR . '0' . DIRECTORY_SEPARATOR . date('Y/m/d/H/i/s') . DIRECTORY_SEPARATOR . $video->id . DIRECTORY_SEPARATOR . (is_null(Auth::id()) ? '0' : Auth::id()) . DIRECTORY_SEPARATOR;
            }
        } else {
            $path = $request->path;
        }

        $formData['path'] = $path;

        if ($request->hasFile('thumb_file') && $request->file('thumb_file')->isValid()) {
            $file = $request->thumb_file;

            if ($request->has('custom_poster') && !empty($request->custom_poster)) {
                $customPoster = $request->custom_poster;
            } else {
                $customPoster = $path . uniqid() . '.' . $file->getClientOriginalExtension();
            }

            Storage::disk('public')->put($customPoster, $file->get(), 'public');

            $formData['custom_poster'] = $customPoster;

            $img = Image::make(Storage::disk('public')->path('') . $customPoster);
            $img
              ->resize(426, 240, function (Constraint $constraint) {
                $constraint->aspectRatio();
              })
              ->stream();

            if ($request->has('custom_preview') && !empty($request->custom_preview)) {
              $customPreview = $request->custom_preview;
            } else {
              $customPreview = $path . uniqid() . '.' . $file->getClientOriginalExtension();
            }

            Storage::disk('public')->put($customPreview, $img, 'public');

            $formData['custom_preview'] = $customPreview;
        }

        if ($request->hasFile('video_file') && $request->file('video_file')->isValid()) {
            $file = $request->video_file;

            if ($request->has('playlist')) {
                Storage::disk('public')->delete($request->playlist);

                if ($request->default_thumb == 0 && $request->has(['default_poster', 'default_preview'])) {
                    Storage::disk('public')->delete($request->default_poster);
                    Storage::disk('public')->delete($request->default_preview);
                }
            }

            $playlist = $path . str_replace($file->getClientOriginalExtension(), strtolower($file->getClientOriginalExtension()), $file->getClientOriginalName());

            Storage::disk('public')->put($playlist, $file->get(), 'public');
            ini_restore('memory_limit');

            $dimensions = FFMpeg::fromDisk('public')
                ->open($playlist)
                ->getVideoStream()
                ->getDimensions();

            $dimensions = [
                'width' => $dimensions->getWidth(),
                'height' => $dimensions->getHeight(),
                'ratio' => $dimensions->getWidth() / $dimensions->getHeight()
            ];

            $frameDimensions = ['width' => $dimensions['width'], 'height' => $dimensions['height']];

            $durationInSeconds =  FFMpeg::fromDisk('public')
                ->open($playlist)
                ->getDurationInSeconds();

            if (strpos($playlist, $dimensions['height'] . '.' . strtolower($file->getClientOriginalExtension())) === FALSE) {
                Storage::disk('public')->move($playlist, $path . $dimensions['height'] . '.' . strtolower($file->getClientOriginalExtension()));
                $playlist = $path . $dimensions['height'] . '.' . strtolower($file->getClientOriginalExtension());
            }

            if ($request->video_type === 'video') {
                $duration = getDuration('public/' . $playlist);

                if ($duration !== '0:00') {
                    $video->duration = $duration;

                    $dur4Filter = explode(':', $duration);
                    unset($dur4Filter[(count($dur4Filter) -1)]);

                    if (count($dur4Filter) === 2)
                      $dur4Filter[0] *= 60;

                    $dur4Filter = array_sum($dur4Filter);

                    $filterDuration = Durations::where('minimal', '<=', $dur4Filter)
                      ->where('maximal', '>', $dur4Filter)
                      ->pluck('id')
                      ->toArray();

                    $video->filter_duration = $filterDuration[0];
                    $video->saveOrFail();

                    /* To check iw will slow down the process
                    $framesPath = pathinfo($playlist, PATHINFO_DIRNAME) . DIRECTORY_SEPARATOR . 'frames';
                    $thumbPath = pathinfo($playlist, PATHINFO_DIRNAME) . DIRECTORY_SEPARATOR . 'thumbs';

                    if(!Storage::disk('public')->exists($framesPath)) {
                        Storage::disk('public')->makeDirectory($framesPath);
                    }

                    if(!Storage::disk('public')->exists($thumbPath)) {
                        Storage::disk('public')->makeDirectory($thumbPath);
                    }

                    if ($durationInSeconds >= 600) {
                        $interval = 10;
                    } else {
                        $interval = 5;
                    }

                    if (count(Storage::disk('public')->files($framesPath)) < ($durationInSeconds / $interval)) {
                        FFMpeg::fromDisk('public')
                            ->open($playlist)
                            ->exportFramesByInterval($interval, $frameDimensions['width'], $frameDimensions['height'])
                            ->toDisk('public')
                            ->save($framesPath . DIRECTORY_SEPARATOR . '%05d.jpg');
                    }

                    list($realWidth, $realHeight) = getimagesize(Storage::disk('public')->path($framesPath . DIRECTORY_SEPARATOR . '00001.jpg'));

                    $sizeError = 0;

                    if ($realWidth < $frameDimensions['width'] && $realHeight < $frameDimensions['height'])
                        $sizeError = 1;

                    if (count(Storage::disk('public')->files($framesPath)) < ($durationInSeconds / $interval) || $sizeError) {
                        foreach (Storage::disk('public')->files($framesPath) as $file)
                            Storage::disk('public')->delete($file);

                        ShellCommand::execute('ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -i ' . Storage::disk('public')->path($playlist) . ' -r 1/' . $interval . ' ' . Storage::disk('public')->path($framesPath . DIRECTORY_SEPARATOR . '%05d.jpg'));
                    }

                    $filterSeconds = [];

                    foreach (range(0.1, 0.9, 0.1) as $multiplier)
                        $filterSeconds[] = floor($durationInSeconds * $multiplier);

                    FFMpeg::fromDisk('public')
                        ->open($playlist)
                        ->each($filterSeconds, function ($ffmpeg, $second, $key) use ($thumbPath) {
                            $ffmpeg
                                ->getFrameFromSeconds($second)
                                ->export()
                                ->toDisk('public')
                                ->save($thumbPath . DIRECTORY_SEPARATOR . ($key + 1) . '.jpg');
                        });

                    list($realWidth, $realHeight) = getimagesize(Storage::disk('public')->path($thumbPath . DIRECTORY_SEPARATOR . '1.jpg'));

                    $sizeError = 0;

                    if ($realWidth < $frameDimensions['width'] && $realHeight < $frameDimensions['height'])
                        $sizeError = 1;

                    if (count(Storage::disk('public')->files($thumbPath)) < 10 || $sizeError) {
                        foreach (Storage::disk('public')->files($thumbPath) as $file)
                            Storage::disk('public')->delete($file);

                        foreach ($filterSeconds as $key => $second)
                            ShellCommand::execute('ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -i ' . Storage::disk('public')->path($playlist) . ' -ss ' . date('H:i:s', $second) . ' -frames:v 1 ' . Storage::disk('public')->path($thumbPath . DIRECTORY_SEPARATOR . ($key + 1) . '.jpg'));
                    }

                    $thumbArray = Storage::disk('public')->files($framesPath);

                    sort($thumbArray, SORT_NATURAL);

                    $startMonent = '00:00:00.000';
                    $currentSecond = $interval;
                    $VTTText = "WEBVTT";

                    foreach ($thumbArray as $frame) {
                        $currentMoment = date('H:i:s.v', $currentSecond);
                        $VTTText .= "\n\n" . $startMonent . " --> " . $currentMoment . "\n" . Storage::disk('public')->url($frame) . '#xywh=0,0,' . $frameDimensions['width'] . ',' . $frameDimensions['height'];
                        $startMonent = $currentMoment;
                        $currentSecond += $interval;
                    }

                    Storage::disk('public')->put($path . '/vtts/metadata.vtt', $VTTText, 'public');
                    Check End.*/
                }
            }

            $formData['playlist'] = $playlist;

            if ($request->has('default_poster') && !empty($request->default_poster)) {
                $defaultPoster = $request->default_poster;
            } else {
                $defaultPoster = $path . uniqid() . '.jpg';
            }

            $media = FFMpeg::fromDisk('public')
              ->open($playlist);

            if ($request->video_type === 'video') {
                $media
                  ->getFrameFromSeconds(0)
                  ->export()
                  ->toDisk('public')
                  ->save($defaultPoster);

                $formData['default_poster'] = $defaultPoster;

                $img = Image::make(Storage::disk('public')->path($defaultPoster));
                $img
                    ->resize(426, 240, function (Constraint $constraint) {
                        $constraint->aspectRatio();
                    })
                    ->stream();

                if ($request->has('default_preview') && !empty($request->default_preview)) {
                    $defaultPreview = $request->default_preview;
                } else {
                    $defaultPreview = $path . uniqid() . '.jpg';
                }

                Storage::disk('public')->put($defaultPreview, $img, 'public');

                $formData['default_preview'] = $defaultPreview;
            } elseif ($request->video_type === 'reel') {
                $media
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

                    ShellCommand::execute('ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -i ' . Storage::disk('public')->path($playlist) . ' -r 6/' . $durationInSeconds . ' ' . Storage::disk('public')->path($path) . '/%d.jpg');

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

                $formData['posters'] = $jpgs;
            }
        }

        return json_encode($formData);
    }

    public function libraryAdd (Request $request) {
        if ($request->has('video_id')) {
            if ($request->video_type === 'video') {
                $video = Videos::find($request->video_id);
            } elseif ($request->video_type === 'reel') {
                $video = Reels::find($request->video_id);
            }

            $title = html_entity_decode(preg_replace('#\s+#iu', ' ', trim(strip_tags($request->title))));

            $video->title = $title;
            $video->slug = mb_strtolower(preg_replace('#[^a-z0-9]#iuU', '-', $title));

            if ($request->video_type === 'video') {
                $video->meta_title = $title;
                $video->meta_description = $title;
                $video->meta_keywords = str_replace(' ', ', ', $title);
                $video->description = $request->description;
                $video->playlist = $request->playlist;
            } elseif ($request->video_type === 'reel') {
                $video->reel_path = $request->playlist;
            }

            if ($request->has('custom_thumb') && $request->custom_thumb == 0) {
                $posterToPut = $request->default_poster;
                $previewToPut = $request->default_preview;

                if ($request->has('custom_poster') && !empty($request->custom_poster))
                    Storage::disk('public')
                      ->delete([$request->custom_poster, $request->custom_preview]);
            } elseif ($request->has('custom_thumb') && $request->custom_thumb == 1) {
                if ($request->video_type === 'video') {
                    $posterToPut = $request->custom_poster;
                    $previewToPut = $request->custom_preview;

                    Storage::disk('public')
                        ->delete([$request->default_poster, $request->default_preview]);
                } elseif ($request->video_type === 'reel') {
                    $posterToPut = $request->custom_preview;
                }
            }

            $dimensions = FFMpeg::fromDisk('public')
              ->open($request->playlist)
              ->getVideoStream()
              ->getDimensions();

            $dimensions = [
              'width' => $dimensions->getWidth(),
              'height' => $dimensions->getHeight(),
              'ratio' => $dimensions->getWidth() / $dimensions->getHeight()
            ];

            if ($request->video_type === 'video') {
                $video->poster = $posterToPut;
                $video->preview = $previewToPut;
                $video->resolution = $dimensions['height'] . 'p';

                if ($request->has('sections_time') && $request->sections_time && $request->has('sections_title') && $request->sections_title) {
                    $directory = pathinfo($video->playlist, PATHINFO_DIRNAME);
                    $videoLabels = array_combine($request->sections_time, $request->sections_title);
                    $startMonent = '00:00:00.000';
                    $VTTText = "WEBVTT";

                    foreach ($videoLabels as $time => $videoLabel) {
                        $realTimeArray = explode(':', $time);

                        if (count($realTimeArray) === 2) {
                            $realTime = '00:' . implode(':', $realTimeArray) . '.000';
                        } else {
                            $realTime = implode(':', $realTimeArray) . '.000';
                        }
                        $currentMoment = $realTime;
                        $VTTText .= "\n\n" . $startMonent . " --> " . $currentMoment . "\n" . $videoLabel;
                        $startMonent = $currentMoment;
                    }

                    Storage::disk('public')->put($directory . '/vtts/captions.vtt', $VTTText, 'public');
                }
            } elseif ($request->video_type === 'reel') {
                $video->preview = $posterToPut;
            }

            $video->saveOrFail();

            $video->slug .= '-' . $video->id;
            $video->saveOrFail();

            $categories = $request->categories;

            if (!$categories)
                $categories = [];

            foreach ($categories as $category) {
                $category = trim($category);
                $category_id = Categories::whereRaw('LOWER(category_name) = ?', [$category])
                    ->pluck('id')
                    ->toArray();

                if (empty($category_id)) {
                    $new_category = new Categories();
                    $new_category->category_name = $new_category->category_slug = $category;
                    $new_category->category_slug = mb_strtolower(preg_replace('#[^a-z0-9]+#iu', '-', $category), 'UTF-8');
                    $new_category->saveOrFail();
                    $new_category->category_slug .= '-' . $new_category->id;
                    $new_category->saveOrFail();
                    $category_id = $new_category->id;
                } else {
                    $category_id = $category_id[0];
                    $category = Categories::find($category_id);

                    if ($category->hidden === 1) {
                        $category->hidden = 0;
                        $category->saveOrFail();
                    }
                }

                if ($request->video_type === 'video') {
                    $category_video = new CategoryVideo();
                    $category_video->video_id = $request->video_id;
                } elseif ($request->video_type === 'reel') {
                    $category_video = new CategoryReel();
                    $category_video->reel_id = $request->video_id;
                }

                $category_video->category_id = $category_id;
                $category_video->timestamps = false;
                $category_video->saveOrFail();
            }

            $tags = $request->tags;

            if (!$tags)
                $tags = [];

            foreach ($tags as $tag) {
                $tag = preg_replace('/[^a-z0-9-]+/siu', '-', mb_strtolower(trim($tag)));
                $tag_id = Tags::whereTag($tag)
                    ->pluck('id')
                    ->toArray();

                if (empty($tag_id)) {
                    $new_tag = new Tags();
                    $new_tag->tag = $new_tag->slug = $tag;
                    $new_tag->saveOrFail();
                    $new_tag->slug .= '-' . $new_tag->id;
                    $new_tag->saveOrFail();
                    $tag_id = $new_tag->id;
                } else {
                    $tag_id = $tag_id[0];
                    $tag = Tags::find($tag_id);

                    if ($tag->hidden === 1) {
                        $tag->hidden = 0;
                        $tag->saveOrFail();
                    }
                }

                if ($request->video_type === 'video') {
                    $tag_video = new TagVideo();
                    $tag_video->video_id = $request->video_id;
                } elseif ($request->video_type === 'reel') {
                    $tag_video = new TagReel();
                    $tag_video->reel_id = $request->video_id;
                }

                $tag_video->tag_id = $tag_id;
                $tag_video->timestamps = false;
                $tag_video->saveOrFail();
            }

            $pornstars = $request->pornstars;

            if (!$pornstars)
                $pornstars = [];

            foreach ($pornstars as $pornstar) {
                $pornstar_id = User::whereRaw('LOWER(name) = ?', [$pornstar])
                    ->pluck('id')
                    ->toArray();

                if (empty($pornstar_id)) {

                    $emailDomain = 'transferred.' . preg_replace('#https?://#u', '', env('APP_URL'));

                    $role_id = Role::where('name', '=', 'external_creator')
                        ->pluck('id')
                        ->toArray();

                    $new_pornstar = new User();
                    $new_pornstar->name = $pornstar;
                    $new_pornstar->username = str_replace(' ', '_', $pornstar);
                    $new_pornstar->role_id = $role_id[0];
                    $new_pornstar->email = preg_replace('#[^a-z0-9]+#iu', '-', mb_strtolower($pornstar)) . '@' . $emailDomain;
                    $new_pornstar->password = Hash::make(preg_replace('#[^a-z0-9]+#iu', '-', mb_strtolower($pornstar)) . '@' . $emailDomain);
                    $new_pornstar->avatar = 'users/default.png';
                    $new_pornstar->saveOrFail();
                    $new_pornstar->slug =  preg_replace('#[^a-zA-Z0-9]+#', '-', $new_pornstar->username);
                    $new_pornstar->saveOrFail();
                    $pornstar_id = $new_pornstar->id;
                } else {
                    $pornstar_id = $pornstar_id[0];
                    $pornstar = User::find($pornstar_id);

                    if ($pornstar->hidden === 1) {
                        $pornstar->hidden = 0;
                        $pornstar->saveOrFail();
                    }
                }

                if ($request->video_type === 'video') {
                    $pornstar_video = new VideosUsers();
                    $pornstar_video->video_id = $request->video_id;
                } elseif ($request->video_type === 'reel') {
                    $pornstar_video = new ReelsUsers();
                    $pornstar_video->reel_id = $request->video_id;
                }

                $pornstar_video->user_id = $pornstar_id;
                $pornstar_video->saveOrFail();
            }

            return back()
                ->with('success', 'Your ' . $request->video_type . '  has been successfully uploaded.');
        }

        return back()
            ->withErrors(['video_not_found' => 'Nothing to upload. The ' . $request->video_type . ' is missing.']);
    }

    public function libraryEdit (Request $request) {
        if ($request->has('video_id')) {
          if ($request->video_type === 'video') {
                $video = Videos::find($request->video_id);

                $pathContainer = 'playlist';
                $posterContainer = 'poster';
            } elseif ($request->video_type === 'reel') {
                $video = Reels::find($request->video_id);

                $pathContainer = 'reel_path';
                $posterContainer = 'preview';
            }

            $path = pathinfo($video->{$pathContainer}, PATHINFO_DIRNAME) . DIRECTORY_SEPARATOR;
            $title = html_entity_decode(preg_replace('#\s+#iu', ' ', trim(strip_tags($request->title))));

            $video->title = $title;
            $video->slug = mb_strtolower(preg_replace('#[^a-z0-9]#iuU', '-', $title)) .  '-' . $video->id;

            if ($request->video_type === 'video') {
                $video->meta_title = $title;
                $video->meta_description = $title;
                $video->meta_keywords = str_replace(' ', ', ', $title);
                $video->description = $request->description;

                if ($request->hasFile('custom_thumb') && $request->file('custom_thumb')->isValid()) {
                    $file = $request->custom_thumb;
                    $customPoster = $path . uniqid() . '.' . $file->getClientOriginalExtension();

                    Storage::disk('public')
                        ->put($customPoster, $file->get(), 'public');

                    if ($request->video_type === 'video') {
                        $img = Image::make(Storage::disk('public')->path('') . $customPoster);
                        $img
                            ->resize(426, 240, function (Constraint $constraint) {
                                $constraint->aspectRatio();
                            })
                            ->stream();
                        $customPreview = $path . uniqid() . '.' . $file->getClientOriginalExtension();

                        Storage::disk('public')
                            ->put($customPreview, $img, 'public');
                    }

                    Storage::disk('public')
                        ->delete([$video->poster, $video->preview]);

                    if ($request->video_type === 'video') {
                        $video->poster = $customPoster;
                        $video->preview = $customPreview;
                    } elseif ($request->video_type === 'reel') {
                        $video->preview = $customPoster;
                    }
                } else if (!is_null($request->initial_poster)) {
                    $newPoster = explode(DIRECTORY_SEPARATOR, $request->initial_poster);
                    $newPoster = array_slice($newPoster,3);

                    if ($newPoster[array_key_first($newPoster)] !== 'videos')
                        $newPoster = array_slice($newPoster,1);

                    $newPoster = implode(DIRECTORY_SEPARATOR, $newPoster);
                    $newPoster = preg_replace('%_\d+x\d+%su','', $newPoster);

                    $contents = Storage::disk('public')
                        ->get($newPoster);

                    $ext = pathinfo($video->{$posterContainer}, PATHINFO_EXTENSION);
                    $newPoster = $path . uniqid() . '.' . $ext;

                    Storage::disk('public')
                        ->put($newPoster, $contents, 'public');

                    if ($request->video_type === 'video') {
                        $img = Image::make(Storage::disk('public')->path('') . $newPoster);
                        $img
                            ->resize(426, 240, function (Constraint $constraint) {
                                $constraint->aspectRatio();
                            })
                            ->stream();
                        $newPreview = $path . uniqid() . '.' . $ext;

                        Storage::disk('public')
                            ->put($newPreview, $img, 'public');
                    }

                    Storage::disk('public')
                        ->delete([$video->poster, $video->preview]);

                    $video->poster = $newPoster;
                    $video->preview = $newPreview;
                }
            } elseif ($request->video_type === 'reel') {
                $video->preview = preg_replace('%^.+(?=' . $path . ')%', '', $request->custom_preview);
            }

            $video->saveOrFail();

            if ($request->video_type === 'video') {
                CategoryVideo::where('video_id', '=', $video->id)
                    ->delete();

                TagVideo::where('video_id', '=', $video->id)
                    ->delete();

                VideosUsers::where('video_id', '=', $video->id)
                    ->delete();

                if ($request->has('sections_time') && $request->sections_time && $request->has('sections_title') && $request->sections_title) {
                    $videoLabels = array_combine($request->sections_time, $request->sections_title);
                    $startMonent = '00:00:00.000';
                    $VTTText = "WEBVTT";

                    foreach ($videoLabels as $time => $videoLabel) {
                        $realTimeArray = explode(':', $time);

                        if (count($realTimeArray) === 2) {
                            $realTime = '00:' . implode(':', $realTimeArray) . '.000';
                        } else {
                            $realTime = implode(':', $realTimeArray) . '.000';
                        }
                        $currentMoment = $realTime;
                        $VTTText .= "\n\n" . $startMonent . " --> " . $currentMoment . "\n" . $videoLabel;
                        $startMonent = $currentMoment;
                    }

                    Storage::disk('public')->put($path . 'vtts/captions.vtt', $VTTText, 'public');
                } else {
                    if (Storage::disk('public')->exists($path . 'vtts/captions.vtt'))
                        Storage::disk('public')->deleteDirectory($path . 'vtts');
                }
            } elseif ($request->video_type === 'reel') {
                CategoryReel::where('reel_id', '=', $video->id)
                    ->delete();

                TagReel::where('reel_id', '=', $video->id)
                    ->delete();

                ReelsUsers::where('reel_id', '=', $video->id)
                    ->delete();
            }

            $categories = $request->categories;

            if (!$categories)
                $categories = [];

            foreach ($categories as $category) {
                $category = trim($category);
                $category_id = Categories::whereRaw('LOWER(category_name) = ?', [$category])
                    ->pluck('id')
                    ->toArray();

                if (empty($category_id)) {
                    $new_category = new Categories();
                    $new_category->category_name = $new_category->category_slug = $category;
                    $new_category->category_slug = Str::slug($category);
                    $new_category->saveOrFail();
                    $new_category->category_slug .= '-' . $new_category->id;
                    $new_category->saveOrFail();
                    $category_id = $new_category->id;
                } else {
                    $category_id = $category_id[0];
                    $category = Categories::find($category_id);

                    if ($category->hidden === 1) {
                        $category->hidden = 0;
                        $category->saveOrFail();
                    }
                }

                if ($request->video_type === 'video') {
                    $category_video = new CategoryVideo();
                    $category_video->video_id = $request->video_id;
                } elseif ($request->video_type === 'reel') {
                    $category_video = new CategoryReel();
                    $category_video->reel_id = $request->video_id;
                }

                $category_video->category_id = $category_id;
                $category_video->saveOrFail();
            }

            $tags = $request->tags;

            if (!$tags)
                $tags = [];

            foreach ($tags as $tag) {
                $tag = preg_replace('/[^a-z0-9-]+/siu', '-', mb_strtolower(trim($tag)));
                $tag_id = Tags::whereTag($tag)
                    ->pluck('id')
                    ->toArray();

                if (empty($tag_id)) {
                    $new_tag = new Tags();
                    $new_tag->tag = $new_tag->slug = $tag;
                    $new_tag->saveOrFail();
                    $new_tag->slug .= '-' . $new_tag->id;
                    $new_tag->saveOrFail();
                    $tag_id = $new_tag->id;
                } else {
                    $tag_id = $tag_id[0];
                    $tag = Tags::find($tag_id);

                    if ($tag->hidden === 1) {
                        $tag->hidden = 0;
                        $tag->saveOrFail();
                    }
                }

                if ($request->video_type === 'video') {
                    $tag_video = new TagVideo();
                    $tag_video->video_id = $request->video_id;
                } elseif ($request->video_type === 'reel') {
                    $tag_video = new TagReel();
                    $tag_video->reel_id = $request->video_id;
                }

                $tag_video->tag_id = $tag_id;
                $tag_video->saveOrFail();
            }

            $pornstars = $request->pornstars;

            if (!$pornstars)
                $pornstars = [];

            foreach ($pornstars as $pornstar) {
                $pornstar_id = User::whereRaw('LOWER(name) = ?', [$pornstar])
                    ->pluck('id')
                    ->toArray();

                if (empty($pornstar_id)) {

                    $emailDomain = 'transferred.' . preg_replace('#https?://#u', '', env('APP_URL'));

                    $role_id = Role::where('name', '=', 'external_creator')
                        ->pluck('id')
                        ->toArray();

                    $new_pornstar = new User();
                    $new_pornstar->name = $pornstar;
                    $new_pornstar->username = str_replace(' ', '_', $pornstar);
                    $new_pornstar->role_id = $role_id[0];
                    $new_pornstar->email = preg_replace('#[^a-z0-9]+#iu', '-', mb_strtolower($pornstar)) . '@' . $emailDomain;
                    $new_pornstar->password = Hash::make(preg_replace('#[^a-z0-9]+#iu', '-', mb_strtolower($pornstar)) . '@' . $emailDomain);
                    $new_pornstar->avatar = 'users/default.png';
                    $new_pornstar->saveOrFail();
                    $new_pornstar->slug =  preg_replace('#[^a-zA-Z0-9]+#', '-', $new_pornstar->username);
                    $new_pornstar->saveOrFail();
                    $pornstar_id = $new_pornstar->id;
                } else {
                    $pornstar_id = $pornstar_id[0];
                    $pornstar = User::find($pornstar_id);

                    if ($pornstar->hidden === 1) {
                        $pornstar->hidden = 0;
                        $pornstar->saveOrFail();
                    }
                }

                if ($request->video_type === 'video') {
                    $pornstar_video = new VideosUsers();
                    $pornstar_video->video_id = $request->video_id;
                } elseif ($request->video_type === 'reel') {
                    $pornstar_video = new ReelsUsers();
                    $pornstar_video->reel_id = $request->video_id;
                }

                $pornstar_video->user_id = $pornstar_id;
                $pornstar_video->saveOrFail();
            }

            // return back()
            //     ->with('success', 'Your ' . $request->video_type . ' has been successfully updated.');

            return redirect()->route('videos')->with('success', 'Your ' . $request->video_type . ' has been successfully updated.');
        }

        return back()
            ->withErrors(['video_not_found' => 'Nothing to update. The ' . $request->video_type . ' is missing.']);
    }
}
