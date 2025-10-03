<?php

namespace App\Console\Commands;

use App\Classes\ShellCommand;
use App\Models\Videos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use ProtoneMedia\LaravelFFMpeg\Support\FFMpeg;

class fixFrames extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:fix_frames';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix frames';

    private $resolutions = [240, 360, 480, 720, 1080, 1440, 2160, 4320];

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
     */
    public function handle()
    {
        set_time_limit(0);
        ini_set('display_errors', '1');
        ini_set('display_startup_errors', '1');
        error_reporting(E_ALL);

        $videos = Videos::where('id', '>=', 31503)
            ->pluck('playlist', 'id')
            ->toArray();

        foreach ($videos as $id => $video) {
            echo $id . PHP_EOL;
            $resolutions = [];
            $path = pathinfo($video, PATHINFO_DIRNAME);
            $framesPath = $path . DIRECTORY_SEPARATOR . 'frames';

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

            if ($durationInSeconds >= 600) {
                $interval = 10;
            } else {
                $interval = 5;
            }

            $framesArray = Storage::disk('public')->files($framesPath);

            foreach ($framesArray as $num => $frame) {
                if (preg_match('/_[^_]+_/', $frame)) {
                    Storage::disk('public')->delete($frame);
                    unset($framesArray[$num]);
                }
            }

            $startMonent = '00:00:00.000';
            $currentSecond = $interval;
            $VTTText = "WEBVTT";

            foreach ($framesArray as $frame) {
                if (preg_match('#/\d+_100x56\.#', $frame)) {
                    $currentMoment = date('H:i:s.v', $currentSecond);
                    $VTTText .= "\n\n" . $startMonent . " --> " . $currentMoment . "\n" . preg_replace('%^videos%imu', '/videos', preg_replace('%^.*(?=/videos)%imu', '', $frame)) . '#xywh=0,0,100,56';
                    $startMonent = $currentMoment;
                    $currentSecond += $interval;
                }
            }

            Storage::disk('public')->put($path . '/vtts/metadata.vtt', $VTTText, 'public');
        }
    }
}
