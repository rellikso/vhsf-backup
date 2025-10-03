<?php

namespace App\Console\Commands;

use App\Models\Videos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class delDoubles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:deldoubles';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Video doubles deletion';

    protected $data = ['video62807425', 'video63272525', 'video63931953', 'video69009465', 'video73428465', 'video73917137', 'video74035165', 'video74323633'];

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

        foreach ($this->data as $datum) {
            $video = Videos::where('parsed_from', 'LIKE', '%' . $datum . '%')
                ->orderBy('id', 'DESC')
                ->get('id')
                ->toArray();

            unset($video[0]);
            var_dump($video);

            foreach ($video as $item) {
                $videoItem = Videos::find($item['id']);

                if ($videoItem) {
                    $dirnames = [
                        $videoItem->playlist,
                        $videoItem->poster,
                        $videoItem->preview
                    ];

                    foreach ($dirnames as $key => $dirname) {
                      $dirname = pathinfo($dirname,PATHINFO_DIRNAME);

                      if (!empty($dirname)) {
                        $dirnames[$key] = $dirname;
                      } else {
                        unset($dirnames[$key]);
                      }
                    }

                    $dirnames = array_unique($dirnames);

                    if (!empty($dirnames))
                      $path = $dirnames[0];
                }
            }

            Videos::where('id', $item['id'])
              ->delete();

            if (!empty($path)) {
                $pathParts = explode(DIRECTORY_SEPARATOR, $path);

                if (Storage::disk('public')->exists($path))
                  Storage::disk('public')->deleteDirectory($path);

                unset($pathParts[count($pathParts) - 1]);
                $remainingPath = implode(DIRECTORY_SEPARATOR, $pathParts);

                do {
                    $directories = Storage::disk('public')->directories($remainingPath);
                    $files = Storage::disk('public')->files($remainingPath);

                    if (!empty($directories) || !empty($files)) break;

                    if (Storage::disk('public')->exists($remainingPath))
                      Storage::disk('public')->deleteDirectory($remainingPath);

                    $pathParts = explode(DIRECTORY_SEPARATOR, $remainingPath);
                    unset($pathParts[count($pathParts) - 1]);
                    $remainingPath = implode(DIRECTORY_SEPARATOR, $pathParts);
                  } while ($remainingPath !== 'videos');
              }
        }
    }
}
