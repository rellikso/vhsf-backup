<?php

namespace App\Console\Commands;

use App\Models\BrokenURLs;
use Illuminate\Console\Command;

class addExcludedURLs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:add_excluded_urls {file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Adds URLs to be 301 redirected';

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
     */
    public function handle()
    {
        set_time_limit(0);
        ini_set('display_errors', '1');
        ini_set('display_startup_errors', '1');
        error_reporting(E_ALL);

        $source = $this->argument('file');

        $initialQuantity = BrokenURLs::count();

        if (($handle = fopen($source, "r")) !== FALSE) {
            while (($data = fgetcsv($handle, null, '^')) !== FALSE) {
                $urlCandidate = BrokenURLs::firstOrCreate([
                    'url' => $data[0]
                ]);

                $urlCandidate->save();
            }
            fclose($handle);
        }

        $finalQuantity = BrokenURLs::count();

        echo ($finalQuantity - $initialQuantity) . " URLs added.\n";
    }
}
