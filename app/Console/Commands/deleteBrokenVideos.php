<?php

namespace App\Console\Commands;

use App\Http\Controllers\Voyager\ContentTypes\Video;
use App\Models\Videos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class deleteBrokenVideos extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:delete_broken_videos';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Broken videos deletion';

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
        $videos = Videos::whereNotNull('parsed_from')
            ->where('parsed_from', '!=', '')
            ->take(500)
            ->orderBy('id', 'DESC')
            ->get(['id', 'playlist', 'poster', 'preview']);

        foreach ($videos as $video) {
            $toDelete = FALSE;

            $dirnames = [
              $video->playlist,
              $video->poster,
              $video->preview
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

            if (!empty($dirnames)) {
                $path = $dirnames[0];

                if (Storage::disk('public')->exists($path)) {
                    if (!Storage::disk('public')->exists($video->playlist) || !Storage::disk('public')->exists($video->poster) || !Storage::disk('public')->exists($video->preview))
                        $toDelete = TRUE;

                    if (Storage::disk('public')->exists($video->playlist)) {
                        $mainListText = Storage::disk('public')
                            ->get($video->playlist);

                        preg_match_all('/^[^#]+(?=\.m3u8)/simu', $mainListText, $childLists, PREG_PATTERN_ORDER);
                        $childLists = $childLists[0];

                        foreach ($childLists as $childList) {
                            if (!Storage::disk('public')->exists($path . DIRECTORY_SEPARATOR . $childList . '.mp4'))
                                $toDelete = TRUE;

                            if (!Storage::disk('public')->exists($path . DIRECTORY_SEPARATOR . $childList . '.m3u8')) {
                                $toDelete = TRUE;
                            } else {
                                $childListText = Storage::disk('public')
                                    ->get($path . DIRECTORY_SEPARATOR . $childList . '.m3u8');

                                preg_match_all('/^[^#]+(?=\.ts)/simu', $childListText, $filesToCheck, PREG_PATTERN_ORDER);
                                $filesToCheck = $filesToCheck[0];

                                foreach ($filesToCheck as $item) {
                                    if (!Storage::disk('public')->exists($path . DIRECTORY_SEPARATOR . $item . '.ts')) {
                                        $toDelete = TRUE;
                                    }
                                }
                            }
                        }
                    }

                    if ($toDelete === TRUE) {
                        $video->delete($video->id);

                        if (!empty($path)) {
                            $pathParts = explode(DIRECTORY_SEPARATOR, $path);
                            $finalPath = $pathParts[0];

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
                            } while ($remainingPath !== $finalPath);
                        }
                    }
                }
            } else {
                $video->delete($video->id);
            }
        }
    }
}
