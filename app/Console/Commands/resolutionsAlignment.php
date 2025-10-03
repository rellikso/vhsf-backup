<?php

namespace App\Console\Commands;

use App\Models\Videos;
use Illuminate\Console\Command;

class resolutionsAlignment extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:resalign';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Aligning videos resolutions to standard ones';

    private $resolutions = [240, 360, 480, 720, 1080, 1440, 2160, 4320];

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

        $resolutionsData = Videos::all(['id', 'resolution'])
            ->toArray();

        foreach ($resolutionsData as $datum) {
            if (!in_array((int)$datum['resolution'], $this->resolutions)) {
                $datum['resolution'] = $this->closestNum((int)$datum['resolution']);
            }

            Videos::where('id', '=', $datum['id'])
                ->update(['resolution' => $datum['resolution'] . 'p']);
        }
    }

    private function closestNum($num) {
        $res = false;
        sort($this->resolutions);
        $less = array_filter($this->resolutions, function($a) use ($num){return $a <= $num;});
        $greater = array_filter($this->resolutions, function($a) use ($num){return $a > $num;});
        $min = end($less);
        $max = reset($greater);
        $avg = (($min + $max) / 2);

        if ($min && $max){
            if ($num == $min) {
                $res = $min;
            } else {
                $res = $num == $avg ? $max : ($num > $avg ? $max : $min);
            }
        } else {
            $res = ($min ? $min : $max);
        }

        return $res;
    }
}
