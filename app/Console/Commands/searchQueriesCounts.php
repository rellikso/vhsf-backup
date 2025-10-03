<?php

namespace App\Console\Commands;

use App\Models\Reels;
use App\Models\SearchQueries;
use App\Models\Videos;
use Illuminate\Console\Command;

class searchQueriesCounts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:search_queries_counts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fills videos numbers for search queries';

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

        $searchQueries = SearchQueries::pluck('search_query', 'id')
            ->toArray();

        foreach ($searchQueries as $id => $searchQuery) {
            $titleString = trim($searchQuery);
            $title = preg_split('/\s+/siu', trim($searchQuery));

            foreach ($title as $key => $word) {
                if (strlen($word) <= 3)
                    unset($title[$key]);
            }

            $videos = Videos::where('public', '=', 1)
                ->where(function ($query) use ($title, $titleString) {
                    $query
                        ->where('title', 'LIKE', '%' . $titleString . '%')
                        ->orWhere(function ($query2) use ($title) {
                            foreach ($title as $key => $word) {
                                if ($key === array_key_first($title)) {
                                    $query2
                                        ->where('title', 'LIKE', '%' . $word . '%');
                                } else {
                                    $query2 = $query2
                                        ->orWhere('title', 'LIKE', '%' . $word . '%');
                                }
                            }
                        });
                })
                ->distinct()
                ->count(['id']);

            $reels = Reels::where('public', '=', 1)
                ->where(function ($query) use ($title, $titleString) {
                    $query
                        ->where('title', 'LIKE', '%' . $titleString . '%')
                        ->orWhere(function ($query2) use ($title) {
                            foreach ($title as $key => $word) {
                                if ($key === array_key_first($title)) {
                                    $query2
                                        ->where('title', 'LIKE', '%' . $word . '%');
                                } else {
                                    $query2 = $query2
                                        ->orWhere('title', 'LIKE', '%' . $word . '%');
                                }
                            }
                        });
                })
                ->distinct()
                ->count(['id']);

            SearchQueries::where(['id' => $id])
                ->update([
                    'videos_number' => $videos,
                    'reels_number' => $reels,
                    ]);
        }
    }
}
