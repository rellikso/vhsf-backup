<?php

namespace App\Console\Commands;

use App\Models\Videos;
use App\Models\VideosLikes;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class fillVideosLikesPercent extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:fill_videos_likes_percent';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fill videos likes percent';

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

        $videos = VideosLikes::groupBy('video_id')
            ->select(DB::raw('count(distinct `user_id`) as `likes`'), 'video_id')
            ->pluck('likes', 'video_id')
            ->toArray();

        foreach ($videos as $video_id => $video_likes) {
            $video = Videos::find($video_id);

            $video->likes_percent = round(($video_likes / $video->views) * 100);

            $video->saveOrFail();
        }
    }
}
