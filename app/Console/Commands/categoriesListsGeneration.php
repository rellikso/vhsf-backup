<?php

namespace App\Console\Commands;

use App\Models\Categories;
use App\Models\CategoryVideo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class categoriesListsGeneration extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:categories_lists_generation';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generates static HTML views for categories';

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

        $categoriesListTop = categoriesList(request(), 0 , '', setting('site.top_menu_cats'), TRUE);
        $viewData = compact('categoriesListTop');

        $view = 'header.components.catlist_back';
        $output = view($view, $viewData)->render();
        $file = __DIR__ . '/../../../resources/views/header/components/catlist_front.blade.php';

        file_put_contents($file, $output, LOCK_EX);

        $view = 'mobile_menus.components.catlist_back';
        $output = view($view, $viewData)->render();
        $file = __DIR__ . '/../../../resources/views/mobile_menus/components/catlist_front.blade.php';

        file_put_contents($file, $output, LOCK_EX);

        $categoriesList = categoriesList(request());
        $viewData = compact('categoriesList');

        $view = 'home.components.catlist_back';
        $output = view($view, $viewData)->render();
        $file = __DIR__ . '/../../../resources/views/home/components/catlist_front.blade.php';

        file_put_contents($file, $output, LOCK_EX);

        $popularCats = Categories::where('categories.hidden', '=', 0)
            ->orderBy('videos_number', 'DESC')
            ->limit(6)
            ->get(['categories.id', 'categories.category_name', 'categories.category_slug'])
            ->toArray();

        $idsForPreviews = $previews = $realPreviews = $exclVideoIds = $counts = [];

        foreach($popularCats as $cat)
            $idsForPreviews[] = $cat['id'];

        $inclCatIds = $idsForPreviews;

        do {
            $previewsSubQuery = CategoryVideo::where('videos.public', '=', 1)
                ->whereIn('category_videos.category_id', $inclCatIds);

            if (!empty($exclVideoIds)) {
                $previewsSubQuery
                    ->whereNotIn('videos.id', $exclVideoIds);
            }

            $previewsSubQuery
                ->leftJoin('videos', 'category_videos.video_id', '=', 'videos.id')
                ->select('category_id', DB::raw('max(`videos`.`id`) as `videos_id`'))
                ->groupBy('category_id');

            $previews = Categories::whereIn('categories.id', $inclCatIds)
                ->leftJoinSub($previewsSubQuery, 'tmp', function ($join) {
                    $join->on('tmp.category_id', '=', 'categories.id');
                })
                ->leftJoin('videos', 'videos_id', '=', 'videos.id')
                ->get(['preview', 'videos.id AS videos_id', 'categories.id AS categories_id'])
                ->toArray();

            foreach ($previews as $preview) {
                $previewsPath = pathinfo($preview['preview'], PATHINFO_DIRNAME);

                $thumbnails = [];

                if (Storage::disk('public')->exists($previewsPath . DIRECTORY_SEPARATOR . 'thumbs')) {
                    $thumbnails = File::glob(Storage::disk('public')->path($previewsPath . DIRECTORY_SEPARATOR . 'thumbs') . "/*255x145*");

                    foreach ($thumbnails as $key => $thumbnail) {
                        $thumbnails[$key] = preg_replace('#.+(?=videos)#iu', '', $thumbnail);
                    }

                    sort($thumbnails, SORT_NATURAL);
                    $preview['preview'] = $thumbnails[array_rand($thumbnails)];
                }

                if (array_search($preview['videos_id'], $exclVideoIds) === FALSE) {
                    $exclVideoIds[] = $preview['videos_id'];
                    $removingCatId = array_search($preview['categories_id'], $inclCatIds);
                    unset($inclCatIds[$removingCatId]);
                    $realPreviews[] = $preview;
                }
            }

            $counts[] = count($previews);
            $unicounts = array_unique($counts);
        } while ((count($realPreviews) < count($idsForPreviews)) && (count($counts) <= count($unicounts)));

        foreach ($realPreviews as $preview) {
            $key = array_search($preview['categories_id'], $idsForPreviews);

            if (!empty($preview['preview']))
                $popularCats[$key]['preview'] = Storage::disk('public')
                    ->url($preview['preview']);
        }

        $viewData = compact('popularCats');

        $view = 'home.components.popular_categories_back';
        $output = view($view, $viewData)->render();
        $file = __DIR__ . '/../../../resources/views/home/components/popular_categories_front.blade.php';

        file_put_contents($file, $output, LOCK_EX);
    }
}
