<?php

namespace App\Console\Commands;

use App\Classes\ShellCommand;
use App\Models\Videos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;

class resizeLivePreviews extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:live_previews_resize';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Resize live previews';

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

        $videos = Videos::where('id', '>', 81454)
            ->orderBy('id', 'asc')
            ->pluck('playlist', 'id')
            ->toArray();

        foreach ($videos as $id => $video) {
            $path = pathinfo($video, PATHINFO_DIRNAME);

            if (Storage::disk('public')->exists($path . '/live_preview.mp4')) {
                $dimensions = ShellCommand::execute('ffprobe -v error -select_streams v:0 -show_entries stream=width,height -of csv=p=0 ' . Storage::disk('public')->path($path . '/live_preview.mp4'), true);
                $dimensions = explode(',', $dimensions);
                echo $id . "\n";

                if (array_key_exists(1, $dimensions)) {
                    $scale = $dimensions[0] > $dimensions[1] ? 426 : 240;

                    if (($dimensions[0] > $dimensions[1] && $dimensions[0] > $scale) || ($dimensions[1] > $dimensions[0] && $dimensions[1] > $scale)) {
                        while($isConverting = Redis::get('isConverting')) {
                            sleep(30);
                        }

                        Redis::setex('isConverting', 5400, 1);
                        ShellCommand::execute('ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -i ' . Storage::disk('public')->path($path . '/live_preview.mp4') . ' -filter:v scale=' . $scale . ':-1 -c:a copy ' . Storage::path('live_preview_resize/live_preview.mp4'));
                        Redis::del('isConverting');

                        Storage::delete('public/' . $path . '/live_preview.mp4');
                        Storage::move('live_preview_resize/live_preview.mp4', 'public/' . $path . '/live_preview.mp4');
                    }
                } else {
                    $resolutionPattern = '#((?<=_)\d+(?=P_)|(?<=/)\d+(?=P_))#uU';
                    $content = Storage::disk('public')->get($video);

                    if (!preg_match($resolutionPattern, $content)) {
                        $resolutionPattern = '#(?<=x)\d+(?=\D)#uU';
                    }

                    preg_match_all($resolutionPattern, $content, $resolutions);

                    $resolutions = $resolutions[0];

                    $mp4pattern = '#^[^\n]+\.m3u8$#imu';

                    preg_match_all($mp4pattern, $content, $mp4s);

                    $mp4s = $mp4s[0];
                    
                    foreach ($mp4s as $key => $mp4) {
                        $mp4s[$key] = $path . '/' . $mp4;
                    }

                    foreach ($resolutions as $key => $resolution) {
                        if (!in_array($resolution, $this->resolutions) && (int)$resolution >= 200) {
                            $resolutions[$key] = $this->closestNum($resolution, $this->resolutions);
                        }
                    }
                    $resolution = (int)max($resolutions);

                    $resFiles = array_combine($resolutions, $mp4s);
                    $durationInSeconds = round((float)ShellCommand::execute('ffprobe -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 ' . Storage::disk('public')->path($resFiles[$resolution]), TRUE));
                    $filterSeconds = [];

                    foreach (range(0.1, 0.9, 0.1) as $multiplier)
                        $filterSeconds[] = $durationInSeconds * $multiplier;

                    $livePreviewDimensions = $this->dimensions[$resolution];
                    $scale = $livePreviewDimensions['width'] > $livePreviewDimensions['height'] ? 426 : 240;
                    $partsPaths = $storagePartsPaths = [];

                    $content = Storage::disk('public')->get($resFiles[$resolution]);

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
                            $fileToProcess = $path . DIRECTORY_SEPARATOR . $files[(string)$timeToProcess];

                            $cmd = 'ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -hide_banner -i ' . Storage::disk('public')->path($fileToProcess) . ' -t 2 -c copy -an ' . Storage::path('live_preview_resize/temp' . $second . '.ts');

                            while($isConverting = Redis::get('isConverting')) {
                                sleep(30);
                            }

                            Redis::setex('isConverting', 5400, 1);
                            $res = ShellCommand::execute($cmd);
                            Redis::del('isConverting');

                            $partsPaths[] = $path . '/temp' . $second . '.ts';
                            $storagePartsPaths[] = Storage::path('live_preview_resize/temp' . $second . '.ts');
                        }

                        $cmd = 'ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -hide_banner -y -i "concat:' . implode('|', $storagePartsPaths) . '" -filter:v scale=' . $scale . ':-1 -async 1 -an ' . Storage::path('live_preview_resize/live_preview.mp4');
                    } else {
                        foreach ($filterSeconds as $second) {
                            $cmd = 'ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -hide_banner -i ' . Storage::disk('public')->path($resFiles[$resolution]) . ' -ss "' . date('H:i:s', $second) . '" -t 3 -c copy -async 1 -an ' . Storage::path('live_preview_resize/temp' . $second . '.ts');

                            while($isConverting = Redis::get('isConverting')) {
                                sleep(30);
                            }

                            Redis::setex('isConverting', 5400, 1);
                            $res = ShellCommand::execute($cmd);
                            Redis::del('isConverting');

                            $partsPaths[] = $path . '/temp' . $second . '.ts';
                            $storagePartsPaths[] = Storage::path('live_preview_resize/temp' . $second . '.ts');
                        }

                        $cmd = 'ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -hide_banner -y -i "concat:' . implode('|', $storagePartsPaths) . '" -filter:v scale=' . $scale . ':-1 -async 1 -an ' . Storage::disk('public')->path($path . '/live_preview.mp4');
                    }

                    while($isConverting = Redis::get('isConverting')) {
                        sleep(30);
                    }

                    Redis::setex('isConverting', 5400, 1);
                    $res = ShellCommand::execute($cmd);
                    Redis::del('isConverting');

                    Storage::delete('public/' . $path . '/live_preview.mp4');
                    Storage::move('live_preview_resize/live_preview.mp4', 'public/' . $path . '/live_preview.mp4');

                    $files = Storage::files('live_preview_resize');
                    Storage::delete($files);
                }
            }
        }
    }
}
