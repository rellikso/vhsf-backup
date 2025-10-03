<?php

namespace App\Console\Commands;

use App\Classes\ShellCommand;
use App\Models\Videos;
use FFMpeg\Coordinate\TimeCode;
use FFMpeg\FFMpeg as RFFMpeg;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use ProtoneMedia\LaravelFFMpeg\Support\FFMpeg;

class fixVTTs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:fix_vtts';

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

        $videos = Videos::where('parsed_from', 'like', 'http%')
            ->orderByDesc('id')
            ->limit(2000)
            ->pluck('playlist', 'id')
            ->toArray();

        foreach ($videos as $id => $video) {
            $path = pathinfo($video, PATHINFO_DIRNAME);

            if (Storage::disk('public')->exists($path . '/vtts/metadata.vtt')) {
                $contents = Storage::disk('public')->get($path . '/vtts/metadata.vtt');

                Storage::disk('public')->put($path . '/vtts/metadata.vtt', preg_replace('%^videos%imu', '/videos', preg_replace('%^.*(?=/videos)%imu', '', $contents)), 'public');
            }
        }
    }
}
