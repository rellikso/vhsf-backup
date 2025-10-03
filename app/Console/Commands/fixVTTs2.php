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

class fixVTTs2 extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:fix_vtts2';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix vtts';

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
     */
    public function handle()
    {
        set_time_limit(0);
        ini_set('display_errors', '1');
        ini_set('display_startup_errors', '1');
        error_reporting(E_ALL);

        $videos = Videos::where('id', '>=', 31500)
            ->pluck('playlist', 'id')
            ->toArray();

        foreach ($videos as $id => $video) {
            echo $id . PHP_EOL;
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

            $framesArray = Storage::disk('public')->files($framesPath);

            sort($framesArray, SORT_NATURAL);

            list($width, $height) = getimagesize(Storage::disk('public')->path($framesArray[0]));

            $startMonent = '00:00:00.000';
            $currentSecond = $interval;
            $VTTText = "WEBVTT";
            $makeDimensions = 1;

            foreach ($framesArray as $frame) {
                if (preg_match('%/\d+_\d+x\d+\.%su', $frame))
                    $makeDimensions = 0;
            }

            if ($makeDimensions) {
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
            }
        }
    }
}
