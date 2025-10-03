<?php

namespace App\Console\Commands;

use App\Classes\ShellCommand;
use App\Models\Videos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use ProtoneMedia\LaravelFFMpeg\Support\FFMpeg;

class thumbsCheckFix extends Command
{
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
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:thumbs_check_fix';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Previews durations check and fix';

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
        set_time_limit(0);
        ini_set('display_errors', '1');
        ini_set('display_startup_errors', '1');
        error_reporting(E_ALL);

        $videos = Videos::where('id', '<=', 32000)
            ->orderByDesc('id')
            ->pluck('playlist', 'id')
            ->toArray();

        foreach ($videos as $id => $video) {
            echo $id . "\n";
            $resolutions = [];
            $path = pathinfo($video, PATHINFO_DIRNAME);
            $thumbPath = $path . DIRECTORY_SEPARATOR . 'thumbs';

            $durationInSeconds =  FFMpeg::fromDisk('public')
                ->open($video)
                ->getDurationInSeconds();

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
                    $resolutions[$key] = $this->closestNum($height, $this->resolutions);
                } else {
                    $resolutions[$key] = $height;
                }
            }

            $resFiles = array_combine($resolutions, $mp4s);

            $resolution = (int)max($resolutions);

            $frameDimensions = $this->dimensions[(int)$resolution];

            if (Storage::disk('public')->exists(str_replace('.mp4', '.m3u8', $resFiles[(int)$resolution]))) {
                $content = Storage::disk('public')->get(str_replace('.mp4', '.m3u8', $resFiles[(int)$resolution]));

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

                    $filterSeconds = [];

                    foreach (range(0.1, 0.9, 0.08888888) as $multiplier)
                        $filterSeconds[] = $durationInSeconds * $multiplier;

                    foreach ($filterSeconds as $key => $second) {
                        $timeToProcess = $this->closestNum($second, $workTimes);
                        $fileToprocess = $path . DIRECTORY_SEPARATOR . $files[(string)$timeToProcess];
                        $sizeError = 0;

                        FFMpeg::fromDisk('public')
                            ->open($fileToprocess)
                            ->getFrameFromSeconds(0)
                            ->export()
                            ->toDisk('public')
                            ->save($thumbPath . DIRECTORY_SEPARATOR . ($key + 1) . '.jpg');

                        list($realWidth, $realHeight) = getimagesize(Storage::disk('public')->path($thumbPath . DIRECTORY_SEPARATOR . ($key + 1) . '.jpg'));

                        if ($realWidth < $frameDimensions['width'] && $realHeight < $frameDimensions['height'])
                            $sizeError = 1;

                        if ($sizeError) {
                            Storage::disk('public')->delete($thumbPath . DIRECTORY_SEPARATOR . ($key + 1) . '.jpg');
                            ShellCommand::execute('ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -i ' . $fileToprocess . ' -ss 00:00:00 -frames:v 1 ' . Storage::disk('public')->path($thumbPath . DIRECTORY_SEPARATOR . ($key + 1) . '.jpg'));
                        }
                    }
                }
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
