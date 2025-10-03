<?php

namespace App\Console\Commands;

use App\Models\Sites;
use App\Models\Videos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class fillVideosLabels extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:fill_videos_labels {site}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fill videos labels';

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

        $url = $this->argument('site');
        $site = Sites::where('url', '=', trim($url))
            ->first();

        switch ($site->url) {
            case 'https://www.pornhub.com':
                $videoLabelsPattern = '/(?<=[\'"]actionTags[\'"]:[\'"])[^\'"]+/i';
                break;
            default:
                $videoLabelsPattern = '';
                break;
        }

        if (!empty($videoLabelsPattern)) {
            $videos = Videos::where('parsed_from', 'LIKE', $site->url . '%')
                ->pluck('playlist', 'id')
                ->toArray();

            foreach ($videos as $id => $video) {
                $path = pathinfo($video, PATHINFO_DIRNAME);

                if (Storage::disk('public')
                    ->exists($path)) {
                    $html = Storage::disk('public')
                        ->get($path . '/html/original.html');

                    preg_match($videoLabelsPattern, $html, $videoLabels);

                    if (array_key_exists(0, $videoLabels)) {
                        $startMonent = '00:00:00.000';
                        $VTTText = "WEBVTT";
                        $videoLabels = explode(',', $videoLabels[0]);

                        foreach ($videoLabels as $videoLabel) {
                            $videoLabel = explode(':', $videoLabel);
                            $currentMoment = date('H:i:s.v', $videoLabel[1]);
                            $VTTText .= "\n\n" . $startMonent . " --> " . $currentMoment . "\n" . $videoLabel[0];
                            $startMonent = $currentMoment;
                        }
                    }

                    Storage::disk('public')->put($path . '/vtts/captions.vtt', $VTTText, 'public');
                }
            }
        }
    }
}
