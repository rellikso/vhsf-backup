<?php

namespace App\Console\Commands;

use App\Models\Reels;
use App\Models\User;
use App\Models\Videos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class fillUsersVideoData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:fill_users_video_data';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fill users video data';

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

        $videos = Videos::where([
            'public' => 1,
        ])
            ->groupBy('user_id')
            ->get(['user_id', DB::raw('COUNT(`id`) as `videos_number`'), DB::raw('SUM(`views`) as `videos_views`')])
            ->toArray();

        $reels = Reels::where([
            ['public', '=', 1],
            ['user_id', '>', 0],
        ])
            ->groupBy('user_id')
            ->get(['user_id', DB::raw('COUNT(`id`) as `reels_number`')])
            ->toArray();

        foreach ($videos as $video) {
            $user = User::find($video['user_id']);

            $user->videos_number = $video['videos_number'];
            $user->videos_views = $video['videos_views'];

            $user->saveOrFail();
        }

        foreach ($reels as $reel) {
            $user = User::find($reel['user_id']);

            $user->reels_number = $reel['reels_number'];

            $user->saveOrFail();
        }
    }
}
