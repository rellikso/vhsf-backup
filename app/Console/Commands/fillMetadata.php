<?php

namespace App\Console\Commands;

use App\Classes\ShellCommand;
use App\Models\Videos;
use FFMpeg\Coordinate\TimeCode;
use FFMpeg\FFMpeg as RFFMpeg;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Constraint;
use Intervention\Image\Facades\Image;
use ProtoneMedia\LaravelFFMpeg\Support\FFMpeg;

class fillMetadata extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:fill_metadata';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fill metadata';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    private $resolutions = [240, 360, 480, 720, 1080, 1440, 2160, 4320];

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

    private function closestNum($num) {
        $res = false;
        sort($this->resolutions);
        $less = array_filter($this->resolutions, function($a) use ($num){return $a <= $num;});
        $greater = array_filter($this->resolutions, function($a) use ($num){return $a > $num;});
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

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        set_time_limit(0);
        ini_set('display_errors', '1');
        ini_set('display_startup_errors', '1');
        error_reporting(E_ALL);

        $videos = Videos::where('id', '<=', 32072)
            ->orderByDesc('id')
            ->pluck('playlist', 'id')
            ->toArray();

        foreach ($videos as $id => $video) {
            echo $id . "\n";
            $resolutions = [];
            $path = pathinfo($video, PATHINFO_DIRNAME);

            $videoFiles = Storage::disk('public')->files($path);
            $mp4s = preg_grep('#(?<!live_preview)\.mp4$#', $videoFiles);
            sort($mp4s, SORT_NATURAL);

            foreach ($mp4s as $key => $mp4) {
                $video_file = FFMpeg::fromDisk('public')
                    ->open($mp4);

                $height = $video_file
                    ->getVideoStream()
                    ->getDimensions()
                    ->getHeight();

                if (!in_array($height, $this->resolutions)) {
                    $resolutions[$key] = $this->closestNum($height);
                } else {
                    $resolutions[$key] = $height;
                }
            }

            $resFiles = array_combine($resolutions, $mp4s);

            $resolution = (int)max($resolutions);

            $durationInSeconds = round((float)ShellCommand::execute('ffprobe -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 ' . Storage::disk('public')->path($resFiles[(int)$resolution]), TRUE));

            $framesPath = $path . DIRECTORY_SEPARATOR . 'frames';
            $thumbsPath = $path . DIRECTORY_SEPARATOR . 'thumbs';

            if ($durationInSeconds >= 600) {
                $interval = 10;
            } else {
                $interval = 5;
            }

            $frameDimensions = $this->dimensions[(int)$resolution];

            Storage::disk('public')->deleteDirectory($framesPath);
            Storage::disk('public')->makeDirectory($framesPath);

            FFMpeg::fromDisk('public')
                ->open($resFiles[(int)$resolution])
                ->exportFramesByInterval($interval, $frameDimensions['width'], $frameDimensions['height'])
                ->toDisk('public')
                ->save($framesPath . DIRECTORY_SEPARATOR . '%05d.jpg');

            list($realWidth, $realHeight) = getimagesize(Storage::disk('public')->path($framesPath . DIRECTORY_SEPARATOR . '00001.jpg'));

            $sizeError = 0;

            if ($realWidth < $frameDimensions['width'] && $realHeight < $frameDimensions['height'])
                $sizeError = 1;

            if (count(Storage::disk('public')->files($framesPath)) < floor($durationInSeconds / $interval) || $sizeError) {
                foreach (Storage::disk('public')->files($framesPath) as $file)
                    Storage::disk('public')->delete($file);

                ShellCommand::execute('ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -i ' . Storage::disk('public')->path(str_replace('m3u8', 'mp4', $mp4)) . ' -r 1/' . $interval . ' ' . Storage::disk('public')->path($framesPath) . '/%05d.jpg');
            }

            $framesArray = Storage::disk('public')->files($framesPath);
            $thumbsArray = Storage::disk('public')->files($thumbsPath);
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
                $VTTText .= "\n\n" . $startMonent . " --> " . $currentMoment . "\n" . preg_replace('%^videos%imu', '/videos', preg_replace('%^.*(?=/videos)%imu', '', $frameRest . '_100x56.' . $frameExtension)) . '#xywh=0,0,100,56';
                $startMonent = $currentMoment;
                $currentSecond += $interval;
            }

            Storage::disk('public')->put($path . '/vtts/metadata.vtt', $VTTText, 'public');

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
}
