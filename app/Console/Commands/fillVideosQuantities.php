<?php

namespace App\Console\Commands;

use App\Models\Categories;
use App\Models\Tags;
use Illuminate\Console\Command;

class fillVideosQuantities extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:fillvidsquants';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Filling videos and reels quantities for categories and tags';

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
        $categories = Categories::get();

        foreach ($categories as $category) {
            $quant = $category
                ->videos()
                ->where('hidden', '=', 0)
                ->where('approved', '=', 1)
                ->count();

            $category->videos_number = $quant;

            $quant = $category
                ->reels()
                ->where('hidden', '=', 0)
                ->where('approved', '=', 1)
                ->count();

            $category->reels_number = $quant;

            $category->saveOrFail();
        }

        $tags = Tags::get();

        foreach ($tags as $tag) {
            $quant = $tag
                ->videos()
                ->where('hidden', '=', 0)
                ->where('approved', '=', 1)
                ->count();

            $tag->videos_number = $quant;

            $quant = $tag
                ->reels()
                ->where('hidden', '=', 0)
                ->where('approved', '=', 1)
                ->count();

            $tag->reels_number = $quant;

            $tag->saveOrFail();
        }
    }
}
