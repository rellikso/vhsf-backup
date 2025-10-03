<?php

namespace App\Console\Commands;

use App\Classes\ShellCommand;
use App\Models\Videos;
use FFMpeg\Coordinate\TimeCode;
use FFMpeg\FFMpeg as RFFMpeg;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use ProtoneMedia\LaravelFFMpeg\Support\FFMpeg;

class checkLivePreviews extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:check_live_previews';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Checking if live preview was generated correctly.';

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

        $videos = Videos::pluck('playlist', 'id')
            ->toArray();

        foreach ($videos as $id => $video) {
            $path = pathinfo($video, PATHINFO_DIRNAME);

            if (Storage::disk('public')->exists($path . '/live_preview.mp4')) {
                if (Storage::disk('public')->size($path . '/live_preview.mp4') <= 0) {
                    echo $id . ". Live preview is retrieved incorrectly.\n";
                }
            }
        }
    }
}
