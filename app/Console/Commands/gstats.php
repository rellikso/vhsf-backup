<?php

namespace App\Console\Commands;

use App\Models\Reels;
use App\Models\ShortsSites;
use App\Models\Sites;
use App\Models\Videos;
use Illuminate\Console\Command;

class gstats extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:gstats';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Outputs .env MySQL settings.';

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
        $totalVideos['total']['id'] = 'totalGrabbedVideos';
        $totalVideos['total']['all'] = $totalVideos['total']['24hrs'] = 0;

        $sites = Sites::all();

        foreach ($sites as $site) {
            $totalKey = preg_split('%[/\.]%i', $site->url, -1, PREG_SPLIT_NO_EMPTY);
            $totalKey = $totalKey[count($totalKey) - 2];

            $totalVideos[$site->url]['id'] = $totalKey;
            $totalVideos[$site->url]['all'] = Videos::where('parsed_from', 'LIKE', $site->url . '%')
                ->count();
            $totalVideos[$site->url]['24hrs'] = Videos::where('parsed_from', 'LIKE', $site->url . '%')
                ->where('created_at', '>=', date('Y-m-d H:i:s', strtotime('-1 day')))
                ->count();
            $totalVideos['total']['all'] += $totalVideos[$site->url]['all'];
            $totalVideos['total']['24hrs'] += $totalVideos[$site->url]['24hrs'];
        }

        file_put_contents('./gstats/gstats.json', json_encode($totalVideos));
        
        $shortsTotalVideos['total']['id'] = 'totalGrabbedVideos';
        $shortsTotalVideos['total']['all'] = $shortsTotalVideos['total']['24hrs'] =0;

        $sites = ShortsSites::all();

        foreach ($sites as $site) {
            $searchURL = $site->url;

            if ($site->url === 'https://fikfap.com')
                $searchURL = 'https://vz-5d293dac-178.b-cdn.net/';

            $totalKey = str_replace('.', '', parse_url($site->url, PHP_URL_HOST));

            $shortsTotalVideos[$totalKey]['id'] = $totalKey;
            $shortsTotalVideos[$totalKey]['all'] = Reels::where('parsed_from', 'LIKE', '%' . parse_url($searchURL, PHP_URL_HOST) . '%')
                ->count();
            $shortsTotalVideos[$totalKey]['24hrs'] = Reels::where('parsed_from', 'LIKE', '%' . parse_url($searchURL, PHP_URL_HOST) . '%')
                ->where('created_at', '>=', date('Y-m-d H:i:s', strtotime('-1 day')))
                ->count();
            $shortsTotalVideos['total']['all'] += $shortsTotalVideos[$totalKey]['all'];
            $shortsTotalVideos['total']['24hrs'] += $shortsTotalVideos[$totalKey]['24hrs'];
        }

        file_put_contents('./gstats/shorts_gstats.json', json_encode($shortsTotalVideos));
    }
}
