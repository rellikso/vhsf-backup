<?php

namespace App\Console\Commands;

use App\Models\Categories;
use App\Models\Reels;
use App\Models\Tags;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class fill_reels_demo_data extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:fill_reels_demo_data';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fills categories and tags for demo reels';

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
        exit;

        $reels = Reels::where('hidden', '=', 0)
            ->where('id', '>', 1)
            ->pluck('id')
            ->toArray();

        $categories = Categories::where('hidden', '=', 0)
            ->pluck('id')
            ->toArray();

        $tags = Tags::where('hidden', '=', 0)
            ->pluck('id')
            ->toArray();

        foreach ($reels as $reel) {
            foreach ($categories as $category) {
                DB::table('category_reels')
                    ->insert(['category_id' => $category, 'reel_id' => $reel]);
            }

            foreach ($tags as $tag) {
                DB::table('tag_reels')
                    ->insert(['tag_id' => $tag, 'reel_id' => $reel]);
            }
        }
    }
}
