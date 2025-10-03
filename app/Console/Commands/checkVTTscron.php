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

class checkVTTscron extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:check_vtts_cron';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check vtts';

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

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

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
        // measure how long it took to execute this cron
        $bencha = microtime(true);

        set_time_limit(0);
        ini_set('display_errors', '1');
        ini_set('display_startup_errors', '1');
        error_reporting(E_ALL);

        $videos = Videos::where('parsed_from', 'like', 'http%')
            ->orderByDesc('id')
            ->limit(1000)
            ->pluck('playlist', 'id')
            ->toArray();

        foreach ($videos as $id => $video) {
            $resolutions = [];
            $path = pathinfo($video, PATHINFO_DIRNAME);
            $framesPath = $path . DIRECTORY_SEPARATOR . 'frames';

            $durationInSeconds =  FFMpeg::fromDisk('public')
                ->open($video)
                ->getDurationInSeconds();

            if ($durationInSeconds >= 600) {
                $interval = 10;
            } else {
                $interval = 5;
            }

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

            $resolution = (int)max($resolutions);

            $frameDimensions = $this->dimensions[(int)$resolution];

            $sizeError = 0;

            $framesArray = Storage::disk('public')->files($framesPath);

            sort($framesArray, SORT_NATURAL);

            list($realWidth, $realHeight) = getimagesize(Storage::disk('public')->path($framesArray[0]));

            $startMonent = '00:00:00.000';
            $currentSecond = $interval;
            $VTTText = "WEBVTT";

            if ($realWidth < $frameDimensions['width'] && $realHeight < $frameDimensions['height'])
                $sizeError = 1;

            if (count(Storage::disk('public')->files($framesPath)) < (floor($durationInSeconds / $interval) * 5) || $sizeError || !Storage::disk('public')->exists($path . '/vtts/metadata.vtt')) {
                foreach (Storage::disk('public')->files($framesPath) as $file)
                    Storage::disk('public')->delete($file);

                ShellCommand::execute('ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -i ' . Storage::disk('public')->path(str_replace('m3u8', 'mp4', $mp4)) . ' -r 1/' . $interval . ' ' . Storage::path('public/') . $framesPath . '/%05d.jpg');

                $framesArray = Storage::disk('public')->files($framesPath);

                Storage::disk('public')->delete($path . '/vtts/metadata.vtt');

                foreach ($framesArray as $frame) {
                    $frameExtension = pathinfo($frame, PATHINFO_EXTENSION);
                    $frameRest = str_replace('.' . $frameExtension, '', $frame);

                    $img = Image::make(Storage::disk('public')->path($frame));
                    $img
                        ->resize(($realWidth >= $realHeight ? 100 : 56), ($realWidth < $realHeight ? 56 : 100), function (Constraint $constraint) {
                            $constraint->aspectRatio();
                        })
                        ->stream();

                    Storage::disk('public')->put($frameRest . '_100x56.' . $frameExtension, $img, 'public');

                    $img = Image::make(Storage::disk('public')->path($frame));
                    $img
                        ->resize(($realWidth >= $realHeight ? 150 : 85), ($realWidth < $realHeight ? 85 : 150), function (Constraint $constraint) {
                            $constraint->aspectRatio();
                        })
                        ->stream();

                    Storage::disk('public')->put($frameRest . '_150x85.' . $frameExtension, $img, 'public');

                    $img = Image::make(Storage::disk('public')->path($frame));
                    $img
                        ->resize(($realWidth >= $realHeight ? 50 : 30), ($realWidth < $realHeight ? 30 : 50), function (Constraint $constraint) {
                            $constraint->aspectRatio();
                        })
                        ->stream();

                    Storage::disk('public')->put($frameRest . '_50x30.' . $frameExtension, $img, 'public');

                    $img = Image::make(Storage::disk('public')->path($frame));
                    $img
                        ->resize(($realWidth >= $realHeight ? 440 : 246), ($realWidth < $realHeight ? 246 : 440), function (Constraint $constraint) {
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
            }
        }


        $benchb = microtime(true);
        $benchdiff = $benchb - $bencha;
        echo "It took ".$benchdiff." seconds to execute.".PHP_EOL;
    }
}
