<?php

namespace App\Console\Commands;

use App\Models\Durations;
use App\Models\Videos;
use Illuminate\Console\Command;

class fillFilterDurations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:fill_filter_durations';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fills filter_duration field in videos table';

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

        $durationsData = Videos::selectRaw("id, time_to_sec(IF ((duration  REGEXP '[0-9]:[0-9]+:[0-9]+'), duration, CONCAT('0:0',duration))) as duration")
            ->get()
            ->toArray();

        foreach ($durationsData as $datum) {
          $duration = Durations::where('minimal', '<=', floor($datum['duration'] / 60))
              ->where('maximal', '>', floor($datum['duration'] / 60))
              ->pluck('id')
              ->toArray();

          Videos::where('id', '=', $datum['id'])
            ->update(['filter_duration' => $duration[0]]);
        }
    }
}
