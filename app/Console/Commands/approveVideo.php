<?php

namespace App\Console\Commands;

use App\Classes\ShellCommand;
use App\Models\InProgress;
use App\Models\Videos;
use FFMpeg\Format\Video\X264;
use Illuminate\Console\Command;
use FFMpeg\Coordinate\TimeCode;
use FFMpeg\FFMpeg as RFFMpeg;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Constraint;
use Intervention\Image\Facades\Image;
use ProtoneMedia\LaravelFFMpeg\Support\FFMpeg;

class approveVideo extends Command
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

    private $resolutions = [240, 360, 480, 720, 1080, 1440, 2160, 4320];
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:approve_video';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Converting video uploaded by user to .m3u8.';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $threadsNumber = InProgress::where('in_progress', '=', 1)
            ->count();

        if ($threadsNumber < setting('admin.threads_number')) {
            $processedVideo = InProgress::where('in_progress', '=', 0)
                ->first();

            if ($processedVideo) {
                $processedVideo->in_progress = 1;
                $processedVideo->save();

                set_time_limit(0);

                $data = Videos::find($processedVideo->video_id);
                $data->state = 'Conversion started';
                $data->save();

                $path = pathinfo($data->playlist, PATHINFO_DIRNAME) . DIRECTORY_SEPARATOR;

                $dimensions = FFMpeg::fromDisk('public')
                    ->open($data->playlist)
                    ->getVideoStream()
                    ->getDimensions();

                $dimensions = [
                    'width' => $dimensions->getWidth(),
                    'height' => $dimensions->getHeight()
                ];

                $dimensionsCounter = 1;
                $bitrateMin = 250;
                $bitrates[$dimensions['height']] = $bitrateMin * $dimensionsCounter;

                if (pathinfo($data->playlist, PATHINFO_EXTENSION) === 'mov') {
                    while($isConverting = Redis::get('isConverting')) {
                        sleep(30);
                    }

                    Redis::setex('isConverting', 5400, 1);
                    $ffmpeg = RFFMpeg::create();

                    $video = $ffmpeg
                        ->open(Storage::disk('public')
                            ->path($data->playlist));

                    $format = new X264();
                    $format->setAudioCodec("libmp3lame");

                    $video
                        ->save($format, Storage::disk('public')
                            ->path(str_replace('mov', 'mp4', $data->playlist)));

                    Storage::disk('public')
                        ->delete($data->playlist);

                    $data->playlist = str_replace('mov', 'mp4', $data->playlist);

                    $data->state = '.mov to .mp4 conversion finished';
                    $data->save();
                    Redis::del('isConverting');
                }

                foreach ($this->dimensions as $dimension) {
                    if ($dimension['height'] < $dimensions['height']) {
                        FFMpeg::fromDisk('public')
                            ->open($data->playlist)
                            ->export()
                            ->inFormat(new X264)
                            ->resize($dimension['width'], $dimension['height'])
                            ->toDisk('public')
                            ->save($path . $dimension['height'] . '.' . pathinfo($data->playlist, PATHINFO_EXTENSION));

                        $bitrates[$dimension['height']] = 0;

                        $data->state = $dimension['height'] . 'p .mp4 created';
                        $data->save();
                    }
                }

                ksort($bitrates, SORT_NUMERIC);

                foreach ($bitrates as $key => $bitrate) {
                    $bitrates[$key] = (new X264)->setKiloBitrate($bitrateMin * $dimensionsCounter);
                    $dimensionsCounter++;
                }

                krsort($bitrates, SORT_NUMERIC);

                $firstKey = array_key_first($bitrates);
                $lastKey = array_key_last($bitrates);

                foreach ($bitrates as $key => $bitrate) {
                    while($isConverting = Redis::get('isConverting')) {
                        sleep(30);
                    }

                    Redis::setex('isConverting', 5400, 1);
                    FFMpeg::fromDisk('public')
                        ->open($path . $key . '.mp4')
                        ->exportForHLS()
                        ->addFormat($bitrate)
                        ->toDisk('public')
                        ->save($path . $key . '.m3u8');
                    Redis::del('isConverting');

                    $data->state = $dimension['height'] . 'p .m3u8 created';
                    $data->save();

                    if ($firstKey === $key) {
                        $framesPath = pathinfo($path . $key . '.mp4', PATHINFO_DIRNAME) . DIRECTORY_SEPARATOR . 'frames';
                        $thumbPath = pathinfo($path . $key . '.mp4', PATHINFO_DIRNAME) . DIRECTORY_SEPARATOR . 'thumbs';

                        $durationInSeconds =  FFMpeg::fromDisk('public')
                            ->open($path . $key . '.mp4')
                            ->getDurationInSeconds();

                        if ($durationInSeconds >= 600) {
                            $interval = 10;
                        } else {
                            $interval = 5;
                        }

                        $frameDimensions = array_key_exists($key, $this->dimensions) ? $this->dimensions[$key] : ['width' => $dimensions['width'], 'height' => $dimensions['height']];

                        if(!Storage::disk('public')->exists($framesPath)) {
                            Storage::disk('public')->makeDirectory($framesPath);

                            if (count(Storage::disk('public')->files($framesPath)) < ($durationInSeconds / $interval)) {
                                FFMpeg::fromDisk('public')
                                    ->open($path . $key . '.mp4')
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


                                while($isConverting = Redis::get('isConverting')) {
                                    sleep(30);
                                }

                                Redis::setex('isConverting', 5400, 1);
                                ShellCommand::execute('ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -i ' . Storage::disk('public')->path($path . $key . '.mp4') . ' -r 1/' . $interval . ' ' . Storage::disk('public')->path($framesPath . '/%05d.jpg'));
                                Redis::del('isConverting');
                            }

                            $data->state = 'Frames set for video editing created';
                            $data->save();
                        }

                        if(!Storage::disk('public')->exists($thumbPath)) {
                            Storage::disk('public')->makeDirectory($thumbPath);

                            $filterSeconds = [];

                            foreach (range(0.1, 0.9, 0.08888888) as $multiplier)
                                $filterSeconds[] = floor($durationInSeconds * $multiplier);

                            if (Storage::disk('public')->exists($path . $key . '.m3u8')) {
                                $content = Storage::disk('public')->get(str_replace('.mp4', '.m3u8', $path . $key . '.m3u8'));

                                preg_match_all('/(?<=#EXTINF:)\d+(\.\d+)?/i', $content, $times, PREG_PATTERN_ORDER);
                                $times = $times[0];

                                if (count($times) >= 12) {
                                    preg_match_all('/^.+.ts$/im', $content, $files, PREG_PATTERN_ORDER);
                                    $files = $files[0];

                                    $workTimes = [0 => 0.000];
                                    $startMoment = $workTimes[0];

                                    foreach ($times as $time) {
                                        $startMoment += $time;
                                        $workTimes[] = $startMoment;
                                    }

                                    unset($workTimes[array_key_last($workTimes)]);

                                    $files = array_combine($workTimes, $files);

                                    foreach ($filterSeconds as $key2 => $second) {
                                        $timeToProcess = $this->closestNum($second, $workTimes);
                                        $fileToProcess = $path . $files[(string)$timeToProcess];
                                        $sizeError = 0;

                                        FFMpeg::fromDisk('public')
                                            ->open($fileToProcess)
                                            ->getFrameFromSeconds(0)
                                            ->export()
                                            ->toDisk('public')
                                            ->save($thumbPath . DIRECTORY_SEPARATOR . ($key2 + 1) . '.jpg');

                                        list($realWidth, $realHeight) = getimagesize(Storage::disk('public')->path($thumbPath . DIRECTORY_SEPARATOR . ($key2 + 1) . '.jpg'));

                                        if ($realWidth < $frameDimensions['width'] && $realHeight < $frameDimensions['height'])
                                            $sizeError = 1;

                                        if ($sizeError) {
                                            Storage::disk('public')->delete($thumbPath . DIRECTORY_SEPARATOR . ($key2 + 1) . '.jpg');

                                            while($isConverting = Redis::get('isConverting')) {
                                                sleep(30);
                                            }

                                            Redis::setex('isConverting', 5400, 1);
                                            ShellCommand::execute('ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -i ' . Storage::disk('public')->path($fileToProcess) . ' -ss 00:00:00 -frames:v 1 -update true ' . Storage::disk('public')->path($thumbPath . DIRECTORY_SEPARATOR . ($key2 + 1) . '.jpg'));
                                            Redis::del('isConverting');
                                        }

                                        $thumbExtension = 'jpg';
                                        $thumbRest = $thumbPath . DIRECTORY_SEPARATOR . ($key2 + 1);

                                        $img = Image::make(Storage::disk('public')->path($thumbPath . DIRECTORY_SEPARATOR . ($key2 + 1) . '.jpg'));
                                        $img
                                            ->resize(145, 80, function (Constraint $constraint) {
                                                $constraint->aspectRatio();
                                            })
                                            ->stream();

                                        Storage::disk('public')->put($thumbRest . '_145x80.' . $thumbExtension, $img, 'public');

                                        $img = Image::make(Storage::disk('public')->path($thumbPath . DIRECTORY_SEPARATOR . ($key2 + 1) . '.jpg'));
                                        $img
                                            ->resize(255, 145, function (Constraint $constraint) {
                                                $constraint->aspectRatio();
                                            })
                                            ->stream();

                                        Storage::disk('public')->put($thumbRest . '_255x145.' . $thumbExtension, $img, 'public');

                                        $img = Image::make(Storage::disk('public')->path($thumbPath . DIRECTORY_SEPARATOR . ($key2 + 1) . '.jpg'));
                                        $img
                                            ->resize(205, 100, function (Constraint $constraint) {
                                                $constraint->aspectRatio();
                                            })
                                            ->stream();

                                        Storage::disk('public')->put($thumbRest . '_205x100.' . $thumbExtension, $img, 'public');

                                        $img = Image::make(Storage::disk('public')->path($thumbPath . DIRECTORY_SEPARATOR . ($key2 + 1) . '.jpg'));
                                        $img
                                            ->resize(440, 246, function (Constraint $constraint) {
                                                $constraint->aspectRatio();
                                            })
                                            ->stream();

                                        Storage::disk('public')->put($thumbRest . '_440x246.' . $thumbExtension, $img, 'public');

                                    }
                                } else {
                                    while($isConverting = Redis::get('isConverting')) {
                                        sleep(30);
                                    }

                                    Redis::setex('isConverting', 5400, 1);
                                    FFMpeg::fromDisk('public')
                                        ->open($path . $key . '.mp4')
                                        ->each($filterSeconds, function ($ffmpeg, $second, $key2) use ($thumbPath) {
                                            $ffmpeg
                                                ->getFrameFromSeconds($second)
                                                ->export()
                                                ->toDisk('public')
                                                ->save($thumbPath . DIRECTORY_SEPARATOR . ($key2 + 1) . '.jpg');
                                        });
                                    Redis::del('isConverting');

                                    list($realWidth, $realHeight) = getimagesize(Storage::disk('public')->path($thumbPath . DIRECTORY_SEPARATOR . '1.jpg'));

                                    $sizeError = 0;

                                    if ($realWidth < $frameDimensions['width'] && $realHeight < $frameDimensions['height'])
                                        $sizeError = 1;

                                    if (count(Storage::disk('public')->files($thumbPath)) < 10 || $sizeError) {
                                        foreach (Storage::disk('public')->files($thumbPath) as $file)
                                            Storage::disk('public')->delete($file);

                                        foreach ($filterSeconds as $key => $second) {
                                            while($isConverting = Redis::get('isConverting')) {
                                                sleep(30);
                                            }

                                            Redis::setex('isConverting', 5400, 1);
                                            ShellCommand::execute('ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -i ' . $path . $key . '.mp4' . ' -ss ' . date('H:i:s', $second) . ' -frames:v 1 -update true ' . Storage::path('public/') . $thumbPath . DIRECTORY_SEPARATOR . ($key2 + 1) . '.jpg');
                                            Redis::del('isConverting');
                                        }
                                    }

                                    $thumbsArray = Storage::disk('public')->files($thumbPath);

                                    foreach ($thumbsArray as $thumb) {
                                        $thumbExtension = pathinfo($thumb, PATHINFO_EXTENSION);
                                        $thumbRest = str_replace('.' . $thumbExtension, '', $thumb);

                                        $img = Image::make(Storage::disk('public')->path($thumb));
                                        $img
                                            ->resize(145, 80, function (Constraint $constraint) {
                                                $constraint->aspectRatio();
                                            })
                                            ->stream();

                                        Storage::disk('public')->put($thumbRest . '_145x80.' . $thumbExtension, $img, 'public');

                                        $img = Image::make(Storage::disk('public')->path($thumb));
                                        $img
                                            ->resize(255, 145, function (Constraint $constraint) {
                                                $constraint->aspectRatio();
                                            })
                                            ->stream();

                                        Storage::disk('public')->put($thumbRest . '_255x145.' . $thumbExtension, $img, 'public');

                                        $img = Image::make(Storage::disk('public')->path($thumb));
                                        $img
                                            ->resize(205, 100, function (Constraint $constraint) {
                                                $constraint->aspectRatio();
                                            })
                                            ->stream();

                                        Storage::disk('public')->put($thumbRest . '_205x100.' . $thumbExtension, $img, 'public');

                                        $img = Image::make(Storage::disk('public')->path($thumb));
                                        $img
                                            ->resize(440, 246, function (Constraint $constraint) {
                                                $constraint->aspectRatio();
                                            })
                                            ->stream();

                                        Storage::disk('public')->put($thumbRest . '_440x246.' . $thumbExtension, $img, 'public');
                                    }
                                }
                            }

                            $data->state = 'Thumbs set for video previews created';
                            $data->save();
                        }

                        if(!Storage::disk('public')->exists($path . '/vtts/metadata.vtt')) {
                            $framesArray = Storage::disk('public')->files($framesPath);

                            $startMonent = '00:00:00.000';
                            $currentSecond = $interval;
                            $VTTText = "WEBVTT";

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

                                $currentMoment = date('H:i:s.v', $currentSecond);
                                $VTTText .= "\n\n" . $startMonent . " --> " . $currentMoment . "\n" .  preg_replace('%^videos%imu', '/videos', preg_replace('%^.*(?=/videos)%imu', '', $frameRest . '_100x56.' . $frameExtension)) . '#xywh=0,0,100,56';
                                $startMonent = $currentMoment;
                                $currentSecond += $interval;
                            }

                            Storage::disk('public')->put($path . '/vtts/metadata.vtt', $VTTText, 'public');

                            $data->state = 'Video metadata created';
                            $data->save();
                        }
                    }
                }

                $mainListText = '';

                foreach ($bitrates as $key => $bitrate) {
                    $mainListText .= Storage::disk('public')->get($path . $key . '.m3u8');
                }

                $mainListText = str_replace("#EXT-X-ENDLIST#EXTM3U\n", '', $mainListText);

                preg_match_all('/^[^#]+(?=\.m3u8)/simu', $mainListText, $childLists, PREG_PATTERN_ORDER);
                $childLists = $childLists[0];

                foreach ($childLists as $childList) {
                    $childList = explode('_', $childList);
                    $bitrates[$childList[0]] = '_' . implode('_', array_slice($childList, 1));
                }

                foreach ($bitrates as $key => $bitrate) {
                    Storage::disk('public')
                        ->delete($path . $key . '.m3u8');
                    Storage::disk('public')
                        ->move($path . $key . $bitrate . '.m3u8', $path . $key . '.m3u8');
                    $mainListText = str_replace($bitrate, '', $mainListText);
                }

                $masterName = uniqid();

                Storage::disk('public')
                    ->put($path . $masterName . '.m3u8', $mainListText, 'public');

                $filterSeconds = [];

                foreach (range(0.1, 0.9, 0.1) as $multiplier)
                    $filterSeconds[] = $durationInSeconds * $multiplier;

                $resolutions = $partsPaths = $storagePartsPaths = [];

                $videoFiles = Storage::disk('public')->files($path);
                $mp4s = preg_grep('#(?<!live_preview)\.mp4$#', $videoFiles);
                sort($mp4s, SORT_NATURAL);

                foreach ($mp4s as $key2 => $mp4) {
                    $video_file = FFMpeg::fromDisk('public')
                        ->open($mp4);

                    $height = $video_file
                        ->getVideoStream()
                        ->getDimensions()
                        ->getHeight();

                    if (!in_array($height, $this->resolutions)) {
                        $resolutions[$key2] = $this->closestNum($height, $this->resolutions);
                    } else {
                        $resolutions[$key2] = $height;
                    }
                }

                $resFiles = array_combine($resolutions, $mp4s);

                $resolution = (int)max($resolutions);
                $livePreviewPath = pathinfo($resFiles[(int)$resolution], PATHINFO_DIRNAME);
                $content = Storage::disk('public')->get(str_replace('.mp4', '.m3u8', $resFiles[(int)$resolution]));

                preg_match_all('/(?<=#EXTINF:)\d+(\.\d+)?/i', $content, $times, PREG_PATTERN_ORDER);
                $times = $times[0];

                if (count($times) >= 11) {
                    preg_match_all('/^.+.ts$/im', $content, $files, PREG_PATTERN_ORDER);
                    $files = $files[0];

                    $workTimes = [0 => 0.000];
                    $startMoment = $workTimes[0];

                    foreach ($times as $time) {
                        $startMoment += $time;
                        $workTimes[] = $startMoment;
                    }

                    unset($workTimes[array_key_last($workTimes)]);

                    $files = array_combine($workTimes, $files);

                    foreach ($filterSeconds as $second) {
                        $timeToProcess = $this->closestNum($second, $workTimes);
                        $fileToprocess = $livePreviewPath . DIRECTORY_SEPARATOR . $files[(string)$timeToProcess];

                        $cmd = 'ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -hide_banner -i ' . Storage::disk('public')->path($fileToprocess) . ' -t 2 -c copy -an ' . Storage::disk('public')->path($livePreviewPath . '/temp' . $second . '.ts');

                        while($isConverting = Redis::get('isConverting')) {
                            sleep(30);
                        }

                        Redis::setex('isConverting', 5400, 1);
                        $res = ShellCommand::execute($cmd);
                        Redis::del('isConverting');

                        $partsPaths[] = $livePreviewPath . '/temp' . $second . '.ts';
                        $storagePartsPaths[] = Storage::disk('public')->path($livePreviewPath . '/temp' . $second . '.ts');
                    }

                    $cmd = 'ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -hide_banner -y -i "concat:' . implode('|', $storagePartsPaths) . '" -async 1 -an ' . Storage::disk('public')->path($livePreviewPath . '/live_preview.mp4');

                    while($isConverting = Redis::get('isConverting')) {
                        sleep(30);
                    }

                    Redis::setex('isConverting', 5400, 1);
                    $res = ShellCommand::execute($cmd);
                    Redis::del('isConverting');
                } else {
                    foreach ($filterSeconds as $second) {
                        $cmd = 'ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -hide_banner -i ' . Storage::disk('public')->path($resFiles[(int)$resolution]) . ' -ss "' . date('H:i:s', $second) . '" -t 3 -c copy -async 1 -an ' . Storage::disk('public')->path($livePreviewPath . '/temp' . $second . '.ts');

                        while($isConverting = Redis::get('isConverting')) {
                            sleep(30);
                        }

                        Redis::setex('isConverting', 5400, 1);
                        $res = ShellCommand::execute($cmd);
                        Redis::del('isConverting');

                        $partsPaths[] = $livePreviewPath . '/temp' . $second . '.ts';
                        $storagePartsPaths[] = Storage::disk('public')->path($livePreviewPath . '/temp' . $second . '.ts');
                    }

                    $cmd = 'ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -hide_banner -y -i "concat:' . implode('|', $storagePartsPaths) . '" -async 1 -an ' . Storage::disk('public')->path($livePreviewPath . '/live_preview.mp4');

                    while($isConverting = Redis::get('isConverting')) {
                        sleep(30);
                    }

                    Redis::setex('isConverting', 5400, 1);
                    $res = ShellCommand::execute($cmd);
                    Redis::del('isConverting');
                }

                Storage::disk('public')->delete($partsPaths);

                $data->state = 'Video\'s live preview created';
                $data->save();

                $data->playlist = $path . $masterName . '.m3u8';
                $data->in_progress = 0;
                $data->approved = 1;
                $data->public = ($data->hidden == 0 && $data->approved == 1) ? 1 : 0;
                $data->state = 'Conversion completed';
                $data->save();

                $processedVideo->delete();
            }
        }
    }

    private function closestNum($num, $arr) {
        $res = false;
        sort($this->resolutions);
        $less = array_filter($arr, function($a) use ($num){return $a <= $num;});
        $greater = array_filter($arr, function($a) use ($num){return $a > $num;});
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
}
