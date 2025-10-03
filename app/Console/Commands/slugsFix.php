<?php

namespace App\Console\Commands;

use App\Models\Reels;
use App\Models\Videos;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class slugsFix extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:slug_fix';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Slugs fix for Chinese titles';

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

        $videos = Videos::orderByDesc('id')
            ->get();

        foreach ($videos as $video) {
            if (!preg_match('/[a-z]/iu', $video->slug)) {
                $video->slug = Str::slug($video->title, '-', 'zh') . '-' . $video->id;
                $video->save();
            }
        }

        $reels = Reels::orderByDesc('id')
            ->get();

        foreach ($reels as $reel) {
            if (!preg_match('/[a-z]/iu', $reel->slug)) {
                $reel->slug = Str::slug($reel->title, '-', 'zh') . '-' . $reel->id;
                $reel->save();
            }
        }
    }
}
