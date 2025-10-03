<?php

namespace App\Console\Commands;

use App\Models\Reels;
use App\Models\ReelsLikes;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class fillReelsLikesPercent extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:fill_reels_likes_percent';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fill reels likes percent';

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

        $reels = ReelsLikes::groupBy('reel_id')
            ->select(DB::raw('count(distinct `user_id`) as `likes`'), 'reel_id')
            ->pluck('likes', 'reel_id')
            ->toArray();

        foreach ($reels as $reel_id => $reel_likes) {
            $reel = Reels::find($reel_id);

            $reel->likes_percent = round(($reel_likes / $reel->views) * 100);

            $reel->saveOrFail();
        }
    }
}
