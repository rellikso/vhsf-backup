<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

class getActiveSources extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:get_active_sources {source}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Gets active videos/reels sources.';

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

        $source = Str::studly($this->argument('source'));
        if (in_array($source, ['Sites', 'ShortsSites'])) {
            $source = 'App\\Models\\' . $source;

            $data = $source::where([
                'enabled' => 1
            ])
                ->pluck('url')
                ->toArray();

            $data = implode("\n", $data);
            echo($data);
        }
    }
}
