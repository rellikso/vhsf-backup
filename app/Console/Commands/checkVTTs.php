<?php

namespace App\Console\Commands;

use App\Classes\ShellCommand;
use App\Models\Videos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Constraint;
use Intervention\Image\Facades\Image;

class checkVTTs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:check_vtts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check vtts';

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

        $videos = Videos::where('id', '<=', 72145)
            ->orderBy('id', 'desc')
            ->get(['id', 'resolution', 'playlist'])
            ->toArray();

        foreach ($videos as $video) {
            $path = pathinfo($video['playlist'], PATHINFO_DIRNAME);
            $framesPath = $path . DIRECTORY_SEPARATOR . 'frames';

            if (Storage::disk('public')->exists($video['playlist']) && preg_match('/\.m3u8$/simUu', $video['playlist'])) {
                $content = Storage::disk('public')->get($video['playlist']);

                if (preg_match('/x' . (int)$video['resolution'] . '.+\.m3u8/simuU', $content, $fileName)) {
                    $fileName = $path . DIRECTORY_SEPARATOR . preg_replace('/[^\n]+\n/simUu', '', $fileName[0]);
                } else {
                    $fileName = '';
                }

                if ($fileName) {
                    echo $video['id'] . PHP_EOL;

                    $durationInSeconds = round((float)ShellCommand::execute('ffprobe -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 ' . Storage::disk('public')->path($fileName), TRUE));

                    if ($durationInSeconds >= 600) {
                        $interval = 10;
                    } else {
                        $interval = 5;
                    }

                    foreach (Storage::disk('public')->files($framesPath) as $file) {
                        Storage::disk('public')->delete($file);
                    }

                    while($isConverting = Redis::get('isConverting')) {
                        sleep(30);
                    }

                    Redis::setex('isConverting', 5400, 1);
                    ShellCommand::execute('ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -i ' . Storage::disk('public')->path($fileName) . ' -r 1/' . $interval . ' ' . Storage::disk('public')->path($framesPath) . '/%05d.jpg');
                    Redis::del('isConverting');

                    $framesArray = Storage::disk('public')->files($framesPath);

                    sort($framesArray, SORT_NATURAL);

                    list($width, $height) = getimagesize(Storage::disk('public')->path($framesArray[0]));

                    $startMonent = '00:00:00.000';
                    $currentSecond = $interval;
                    $VTTText = "WEBVTT";

                    foreach ($framesArray as $frame) {
                        $frameExtension = pathinfo($frame, PATHINFO_EXTENSION);
                        $frameRest = str_replace('.' . $frameExtension, '', $frame);

                        $img = Image::make(Storage::disk('public')->path($frame));
                        $img
                            ->resize(($width >= $height ? 100 : 56), ($width < $height ? 56 : 100), function (Constraint $constraint) {
                                $constraint->aspectRatio();
                            })
                            ->stream();

                        Storage::disk('public')->put($frameRest . '_100x56.' . $frameExtension, $img, 'public');

                        $img = Image::make(Storage::disk('public')->path($frame));
                        $img
                            ->resize(($width >= $height ? 150 : 85), ($width < $height ? 85 : 150), function (Constraint $constraint) {
                                $constraint->aspectRatio();
                            })
                            ->stream();

                        Storage::disk('public')->put($frameRest . '_150x85.' . $frameExtension, $img, 'public');

                        $img = Image::make(Storage::disk('public')->path($frame));
                        $img
                            ->resize(($width >= $height ? 50 : 30), ($width < $height ? 30 : 50), function (Constraint $constraint) {
                                $constraint->aspectRatio();
                            })
                            ->stream();

                        Storage::disk('public')->put($frameRest . '_50x30.' . $frameExtension, $img, 'public');

                        $img = Image::make(Storage::disk('public')->path($frame));
                        $img
                            ->resize(($width >= $height ? 440 : 246), ($width < $height ? 246 : 440), function (Constraint $constraint) {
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

        $benchb = microtime(true);
        $benchdiff = $benchb - $bencha;
        echo "It took ".$benchdiff." seconds to execute.".PHP_EOL;
    }
}
