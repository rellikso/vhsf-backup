<?php

namespace App\Console\Commands;

use App\Classes\ShellCommand;
use App\Models\Videos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use ProtoneMedia\LaravelFFMpeg\Support\FFMpeg;

class previewsDurationsCheckFix extends Command
{
    private $resolutions = [240, 360, 480, 720, 1080, 1440, 2160, 4320];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:previews_durations_check_fix';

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

        $videos = Videos::where('id', '<=', 25204)
            ->orderByDesc('id')
            ->pluck('playlist', 'id')
            ->toArray();

        foreach ($videos as $id => $video) {
            echo "_______________________\n";
            echo $id . "\n";
            $resolutions = [];
            $path = pathinfo($video, PATHINFO_DIRNAME);

            $durationInSeconds =  FFMpeg::fromDisk('public')
                ->open($video)
                ->getDurationInSeconds();

            if ($durationInSeconds >= 22) {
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

                if (Storage::disk('public')->exists(str_replace('.mp4', '.m3u8', $resFiles[(int)$resolution]))) {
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

                        $filterSeconds = [];

                        foreach (range(0.1, 0.9, 0.1) as $multiplier)
                            $filterSeconds[] = $durationInSeconds * $multiplier;

                        $livePreviewPath = pathinfo($resFiles[(int)$resolution], PATHINFO_DIRNAME);
                        $partsPaths = $storagePartsPaths = [];

                        foreach ($filterSeconds as $second) {
                            $timeToProcess = $this->closestNum($second, $workTimes);
                            $fileToprocess = $livePreviewPath . DIRECTORY_SEPARATOR . $files[(string)$timeToProcess];

                            $cmd = 'ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -hide_banner -i ' . Storage::disk('public')->path($fileToprocess) . ' -t 2 -c copy -an ' . Storage::disk('public')->path($livePreviewPath . '/temp' . $second . '.ts');
                            $res = ShellCommand::execute($cmd);

                            $partsPaths[] = $livePreviewPath . '/temp' . $second . '.ts';
                            $storagePartsPaths[] = Storage::disk('public')->path($livePreviewPath . '/temp' . $second . '.ts');
                        }

                        $cmd = 'ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -hide_banner -y -i "concat:' . implode('|', $storagePartsPaths) . '" -async 1 -an ' . Storage::disk('public')->path($livePreviewPath . '/live_preview_temp.mp4');
                        $res = ShellCommand::execute($cmd);

                        Storage::disk('public')->delete($partsPaths);

                        $tempDurationInSeconds =  FFMpeg::fromDisk('public')
                            ->open($path . '/live_preview_temp.mp4')
                            ->getDurationInSeconds();
                        echo $tempDurationInSeconds . "\n";

                        if ($tempDurationInSeconds >= 12) {
                            Storage::disk('public')->delete($path . '/live_preview.mp4');
                            Storage::disk('public')->move($path . '/live_preview_temp.mp4', $path . '/live_preview.mp4');

                            echo "Live preview updated\n";
                        } else {
                            Storage::disk('public')->delete($path . '/live_preview_temp.mp4');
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
