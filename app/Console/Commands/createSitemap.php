<?php

namespace App\Console\Commands;

use App\Models\Categories;
use App\Models\Durations;
use App\Models\Reels;
use App\Models\Tags;
use App\Models\User;
use App\Models\Videos;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\Sitemap\Tags\Url;
use TCG\Voyager\Models\Role;
use Illuminate\Support\Str;

class createSitemap extends Command
{
    private const PREFIXES = [
        'Categories' => 'categories',
        'Tags' => 'tags',
        'User' => 'author',
        'Videos' => 'video',
        'Reels' => 'reel',
    ];

    private const SQL_LIMIT = 5000;

    private const SITEMAP_LIMIT = 40000;

    private const SITEMAP_DIR = 'sitemap';

    private const TEMP_SITEMAP_DIR = 'temp_' . self::SITEMAP_DIR;

    private const DIRECTORY_LIMIT = 9999;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:sitemap';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sitemap generation';

    private $counter = 0;

    private $filesCount = 0;

    private $sitemap = '';

    private $dirsCount = 0;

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
     * Gets simple class name from fully qualified one.
     *
     * @return string
     */

    private function get_class_name(string $fullClassName): string
    {
        $simpleClassName = explode('\\', $fullClassName);

        return last($simpleClassName);
    }

    /**
     * Execute the console command.
     */

    public function handle()
    {
        set_time_limit(0);

        $start = new \DateTime();

        echo 'START Sitemap creation: ' . $start->format('Y-m-d H:i:s') . "\n";

        $this->gatherData();

        $this->generateSitemap();

        $end = new \DateTime();
        $duration = $start->diff($end);

        echo 'END Sitemap creation: ' . $end->format('Y-m-d H:i:s') . "\n" . 'Duration: ' . $duration->format('%H:%I:%S') . "\n";
    }

    /**
     * Stores data from sitemap table to sitemap(s).
     */

    private function generateSitemap()
    {
        $files = Storage::disk('public')->allFiles(self::TEMP_SITEMAP_DIR);

        if (count($files) > 1) {
            $this->sitemap = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">';

            foreach ($files as $file) {
                $lastmod = date('Y-m-d\TH:i:sP');

                $this->sitemap .= '<url><loc>' . Storage::disk('public')->url(str_replace(self::TEMP_SITEMAP_DIR, self::SITEMAP_DIR, $file)) . '</loc><lastmod>' . $lastmod . '</lastmod><changefreq>yearly</changefreq><priority>0.1</priority></url>';
            }

            $this->sitemap .= '</urlset>';

            file_put_contents(public_path('sitemap.xml'), $this->sitemap);

            if (Storage::disk('public')->exists(self::SITEMAP_DIR)) {
                Storage::disk('public')->deleteDirectory(self::SITEMAP_DIR);
            }

            Storage::disk('public')->move(self::TEMP_SITEMAP_DIR, self::SITEMAP_DIR);
        } else {
            $this->sitemap = Storage::disk('public')->get($files[0]);

            file_put_contents(public_path('sitemap.xml'), $this->sitemap);

            if (Storage::disk('public')->exists(self::SITEMAP_DIR)) {
                Storage::disk('public')->deleteDirectory(self::SITEMAP_DIR);
            }

            if (Storage::disk('public')->exists(self::TEMP_SITEMAP_DIR)) {
                Storage::disk('public')->deleteDirectory(self::TEMP_SITEMAP_DIR);
            }
        }
    }

    /**
     * Gathers data into sitemap table.
     */

    private function gatherData()
    {
        $rootURLs = [
            '',
            '2257',
            'categories/show',
            'categories/show/0',
            'contact',
            'content-removal',
            'dmca',
            'pornstars',
            'pornstars/popular',
            'pornstars/top-trending',
            'pornstars/videos-number',
            'pornstars/alphabetical',
            'privacy-policy',
            'terms-and-conditions',
        ];

        foreach (range('a', 'z') as $letter) {
            $rootURLs[] = 'categories/show/' . $letter;
        }

        foreach ($rootURLs as $URL) {
            $this->store($URL);

            if (empty($URL)) {
                $this->addParams($URL);
            }
        }

        $categories = new Categories();
        $className = $this->get_class_name($categories::class);
        $prefix = self::PREFIXES[$className];

        $categories = $categories->where([
            'hidden' => 0
        ]);

        $total = $categories->count();

        if ($total > self::SQL_LIMIT)
            $chunksCount = ceil($total / self::SQL_LIMIT) - 1;
        else $chunksCount = 0;
        settype($chunksCount, 'int');

        foreach (range(0, $chunksCount) as $part) {

            $categoriesData = $categories
                ->offset($part * self::SQL_LIMIT)
                ->limit(self::SQL_LIMIT)
                ->get([
                    'id',
                    'category_slug',
                    'seo_slug',
                    'updated_at'
                ]);

            foreach ($categoriesData as $category) {
                $slugToProcess = $category->seo_slug ? $category->seo_slug : $category->category_slug;

                $this->store($slugToProcess, $prefix, $category->updated_at);
                $this->addParams($slugToProcess, $category->id, $prefix, $category->updated_at);
            }
        }

         $tags = new Tags();
        $className = $this->get_class_name($tags::class);
        $prefix = self::PREFIXES[$className];

        $tags = $tags->where([
            ['hidden', '=', 0],
        ]);

        $total = $tags->count();

        $chunksCount = ceil($total / self::SQL_LIMIT) - 1;
        settype($chunksCount, 'int');

        foreach (range(0, $chunksCount) as $part) {
            $tagsData = $tags
                ->offset($part * self::SQL_LIMIT)
                ->limit(self::SQL_LIMIT)
                ->get([
                    'id',
                    'slug',
                    'updated_at'
                ]);

            foreach ($tagsData as $tag) {
                // Do not add tags with Chinese, Arabic or Korean characters:
                $charactersArabic = '/[\x{0600}-\x{06FF}]/u';
                $charactersChinese = '/[\x{4E00}-\x{9FFF}]/u';
                $charactersKorean = '/[\x{AC00}-\x{D7A3}]/u';
                if (preg_match($charactersChinese, $tag->slug) || preg_match($charactersArabic, $tag->slug) || preg_match($charactersKorean, $tag->slug))
                    continue;

                $this->store($tag->slug, $prefix, $tag->updated_at);
                $this->addParams($tag->slug, $tag->id, $prefix, $tag->updated_at);
            }
        }

        $roles = Role::where('name', 'like', '%creator%')
            ->pluck('id', 'name')
            ->toArray();

        $users = new User();
        $className = $this->get_class_name($users::class);
        $prefix = self::PREFIXES[$className];

        $users = User::whereIn('role_id', $roles)
            ->where(function ($query) {
                $query->where('videos_number', '>', 0)
                    ->orWhere('reels_number', '>', 0);
            });

        $total = $users->count();

        $chunksCount = ceil($total / self::SQL_LIMIT) - 1;
        settype($chunksCount, 'int');

        foreach (range(0, $chunksCount) as $part) {
            $userData = $users
                ->offset($part * self::SQL_LIMIT)
                ->limit(self::SQL_LIMIT)
                ->get([
                    'id',
                    'slug',
                    'updated_at'
                ]);

            foreach ($userData as $user) {
                $this->store($user->slug, $prefix, $user->updated_at);
                $this->addParams($user->slug, $user->id, $prefix, $user->updated_at);
            }
        }

        $videos = new Videos();
        $className = $this->get_class_name($videos::class);
        $prefix = self::PREFIXES[$className];

        $videos = $videos->where([
            'public' => 1,
            'approved' => 1
        ]);

        $total = $videos->count();

        $chunksCount = ceil($total / self::SQL_LIMIT) - 1;
        settype($chunksCount, 'int');

        foreach (range(0, $chunksCount) as $part) {
            $videoData = $videos
                ->offset($part * self::SQL_LIMIT)
                ->limit(self::SQL_LIMIT)
                ->get([
                    'id',
                    'title',
                    'slug',
                    'description',
                    'meta_description',
                    'playlist',
                    'poster',
                    'duration',
                    'views',
                    'updated_at'
                ]);

            foreach ($videoData as $video) {
                $sitemapVideoTags = [
                    'title' => strip_tags($video->title),
                    'description' => strip_tags($video->description),
                    'meta_description' => strip_tags($video->meta_description),
                    'playlist' => $video->playlist,
                    'poster' => $video->poster,
                    'duration' => durationInSeconds($video->duration),
                    'views' => $video->views,
                ];
                if (strlen($sitemapVideoTags['description']) > 2048) {
                    $sitemapVideoTags['description'] = substr($sitemapVideoTags['description'], 0, 2048);
                }
                if (strlen($sitemapVideoTags['meta_description']) > 2048) {
                    $sitemapVideoTags['meta_description'] = substr($sitemapVideoTags['meta_description'], 0, 2048);
                }

                $this->store($video->slug, $prefix, $video->updated_at, null, null, $sitemapVideoTags);
            }
        }

        $reels = new Reels();
        $className = $this->get_class_name($reels::class);
        $prefix = self::PREFIXES[$className];

        $reels = $reels->where([
            ['public', '=', 1],
        ]);

        $total = $reels->count();

        $chunksCount = ceil($total / self::SQL_LIMIT) - 1;
        settype($chunksCount, 'int');

        foreach (range(0, $chunksCount) as $part) {
            $reelData = $reels
                ->offset($part * self::SQL_LIMIT)
                ->limit(self::SQL_LIMIT)
                ->get([
                    'id',
                    'slug',
                    'updated_at'
                ]);

            foreach ($reelData as $reel) {
                if (Str::contains($reel->slug, 'untitled')) continue;

                $this->store($reel->slug, $prefix, $reel->updated_at);
            }
        }

        /**
         * Add images from video into sitemaps.
         */
        $imagesVideos = new Videos();
        $className = $this->get_class_name($imagesVideos::class);
        $prefix = self::PREFIXES[$className];

        $imagesVideos = $imagesVideos->where([
            'public' => 1,
            'approved' => 1
        ]);

        $total = $imagesVideos->count();

        $chunksCount = ceil($total / self::SQL_LIMIT) - 1;
        settype($chunksCount, 'int');

        foreach (range(0, $chunksCount) as $part) {
            $imagesVideosData = $imagesVideos
                ->offset($part * self::SQL_LIMIT)
                ->limit(self::SQL_LIMIT)
                ->get([
                    'slug',
                    'poster',
                    'preview'
                ]);

            foreach ($imagesVideosData as $imagesVideo) {
                $this->storeImages($imagesVideo->slug, $prefix, $imagesVideo->poster, $imagesVideo->preview);
            }
        }

        /**
         * Add images from reels into a sitemap.
         */
        $imagesReels = new Reels();
        $className = $this->get_class_name($imagesReels::class);
        $prefix = self::PREFIXES[$className];

        $imagesReels = $imagesReels->where([
            'public' => 1,
            'approved' => 1
        ]);

        $total = $imagesReels->count();

        $chunksCount = ceil($total / self::SQL_LIMIT) - 1;
        settype($chunksCount, 'int');

        foreach (range(0, $chunksCount) as $part) {
            $imagesReelsData = $imagesReels
                ->offset($part * self::SQL_LIMIT)
                ->limit(self::SQL_LIMIT)
                ->get([
                    'slug',
                    'preview'
                ]);

            foreach ($imagesReelsData as $imageReel) {
                if (Str::contains($imageReel->slug, 'untitled')) continue;

                $this->storeImages($imageReel->slug, $prefix, $imageReel->preview);
            }
        }

        if (!empty($this->sitemap)) {
            $this->generateSingleXML();
        }
    }

    /**
     * Stores a record into sitemap table.
     */

    private function store($url, $prefix = null, $lastmod = null, $changefreq = null, $priority = null, array $sitemapVideoTags = [])
    {
        if (is_null($lastmod)) {
            $lastmod = Carbon::now();
        }

        $url = env('APP_URL') . ($prefix ? DIRECTORY_SEPARATOR . $prefix : '') . DIRECTORY_SEPARATOR . $url;
        $storageUrl = env('APP_URL') . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR;
        $lastmod = date('Y-m-d\TH:i:sP', strtotime($lastmod));

        $this->sitemap .= '<url><loc>' . $url . '</loc>';
        if (count($sitemapVideoTags) > 0) {
            if (isset($sitemapVideoTags['views']) && $sitemapVideoTags['views'] > 0)
                $videoViewCount = '<video:view_count>' . $sitemapVideoTags['views'] . '</video:view_count>';
            else $videoViewCount = '';

            $this->sitemap .= '<video:video><video:thumbnail_loc>' . $storageUrl . $sitemapVideoTags['poster'] . '</video:thumbnail_loc><video:title>' . $sitemapVideoTags['title'] . '</video:title><video:description>' . (strlen($sitemapVideoTags['description']) > 0 ? $sitemapVideoTags['description'] : $sitemapVideoTags['meta_description']) . '</video:description><video:content_loc>' . $storageUrl . $sitemapVideoTags['playlist'] . '</video:content_loc><video:duration>' . $sitemapVideoTags['duration'] . '</video:duration>'. $videoViewCount . '<video:publication_date>' . $lastmod . '</video:publication_date><video:family_friendly>no</video:family_friendly><video:requires_subscription>no</video:requires_subscription><video:live>no</video:live></video:video>';
        } else {
             $this->sitemap .= '<lastmod>' . $lastmod . '</lastmod><changefreq>' . ($changefreq ? $changefreq : Url::CHANGE_FREQUENCY_YEARLY) . '</changefreq><priority>' . ($priority ? $priority : 0.1) . '</priority>';
        }
        $this->sitemap .= '</url>';

        $this->counter++;

        if ($this->counter == self::SITEMAP_LIMIT) {
            $this->generateSingleXML();
            $this->counter = 0;
        }
    }

    /**
     * Stores images into sitemap.
     */
    private function storeImages(string $url, ?string $prefix = null, ?string $image = null, ?string $imageAdditional = null)
    {

        $url = env('APP_URL') . ($prefix ? DIRECTORY_SEPARATOR . $prefix : '') . DIRECTORY_SEPARATOR . $url;
        $storageUrl = env('APP_URL') . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR;

        $this->sitemap .= '<url><loc>' . $url . '</loc>';
        $this->sitemap .= '<image:image><image:loc>' . $storageUrl . $image . '</image:loc></image:image>';

        if ($imageAdditional)
            $this->sitemap .= '<image:image><image:loc>' . $storageUrl . $imageAdditional . '</image:loc></image:image>';

        $this->sitemap .= '</url>';

        $this->counter++;

        if ($this->counter == self::SITEMAP_LIMIT) {
            $this->generateSingleXML();
            $this->counter = 0;
        }
    }

    /**
     * Generates single real sitemap XML.
     */

    private function generateSingleXML()
    {
        if (!Storage::disk('public')->exists(self::TEMP_SITEMAP_DIR)) {
            Storage::disk('public')->makeDirectory(self::TEMP_SITEMAP_DIR);
        }

        $this->sitemap = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">' . $this->sitemap . '</urlset>';

        Storage::disk('public')->put(self::TEMP_SITEMAP_DIR . DIRECTORY_SEPARATOR . $this->dirsCount . DIRECTORY_SEPARATOR . 'sitemap' . $this->filesCount . '.xml', $this->sitemap, 'public');

        $this->sitemap = '';
        $this->filesCount++;

        if ($this->filesCount == self::DIRECTORY_LIMIT) {
            $this->dirsCount++;
            $this->filesCount = 0;
        }
    }

    /**
     * Checks if there is some content in passed URL page.
     */

    private function hasResults($url, $id = null, $prefix = null, $type = null, $period = null, $duration = null, $resolution = null)
    {
        $count = 0;

        switch ($type) {
            case 'reels':
                $model = new Reels();
                $tableName = $type;
                $itemsNum = setting('site.videos_per_reels_page');
                break;
            case 'videos':
                $model = new Videos();
                $tableName = $type;
                $itemsNum = setting('site.videos_per_videos_page');
                break;
            default:
                $model = new Videos();
                $tableName = $type = 'videos';
                $itemsNum = setting('site.videos_per_page');
                break;
        }

        $model = $model
            ->where([
                'public' => 1
            ]);

        if ($prefix) {
            $prefixId = str_replace(['ies', 's'], ['y', ''], $prefix);
            $joinTabletype = str_replace('s', '', $type);

            if ($prefix !== self::PREFIXES['User']) {
                $joinTableName = $prefixId . '_' . $type;
            } else {
                $joinTableName = strtolower(array_search($prefix, self::PREFIXES)) . 's';
                $joinTableName = $type . '_' . $joinTableName;
            }

            $model
                ->join($joinTableName, $tableName . '.id', '=', $joinTableName . '.' . $joinTabletype . '_id');

            if ($prefix === self::PREFIXES['User']) {
                if (strpos($url, 'favorites') !== false) {
                    $model = $model
                        ->where([
                            'videos_favorites.user_id' => $id
                        ]);

                    $model
                        ->join($type . '_favorites', $joinTableName . '.id', '=', $type . '_favorites.user_id');
                }

                if (strpos($url, 'following') !== false) {
                    $model = $model
                        ->where([
                            'followers.follower_id' => $id
                        ]);
                    $model
                        ->join('followers', 'followers.follower_id', '=', $joinTableName . '.id');
                }

                if (strpos($url, 'favorites') === false && strpos($url, 'following') === false) {
                    $model = $model
                        ->where([
                            $joinTableName . '.' . strtolower(array_search($prefix, self::PREFIXES)) . '_id' => $id
                        ]);
                }
            } else {
                $model = $model
                    ->where([
                        $joinTableName . '.' . $prefixId . '_id' => $id
                    ]);
            }
        }

        $model = $model
            ->distinct();

        if (!$model->count()) {
            $count = $model->count();
        } else {
            $count = ceil($model->count() / $itemsNum);
        }

        if ($period) {
            switch ($period) {
                case 'hour':
                    $model = $model
                        ->whereRaw('DATE(NOW()) = DATE(`' . $tableName . '`.`created_at`)')
                        ->whereRaw('HOUR(NOW()) = HOUR(`' . $tableName . '`.`created_at`)');
                    break;
                case 'today':
                    $model = $model
                        ->whereRaw('DATE(`' . $tableName . '`.`created_at`) = CURDATE()');
                    break;
                case 'week':
                    $model = $model
                        ->whereRaw('YEARWEEK(`' . $tableName . '`.`created_at`, 1) = YEARWEEK(CURDATE(), 1)');
                    break;
                case 'month':
                    $model = $model
                        ->whereRaw('MONTH(`' . $tableName . '`.`created_at`) = MONTH(CURRENT_DATE())')
                        ->whereRaw('YEAR(`' . $tableName . '`.`created_at`) = YEAR(CURRENT_DATE())');
                    break;
                case 'year':
                    $model = $model
                        ->whereRaw('YEAR(`' . $tableName . '`.`created_at`) = YEAR(CURRENT_DATE())');
                    break;
            }

            if (!$model->count()) {
                $count = $model->count();
            } else {
                $count = ceil($model->count() / $itemsNum);
            }
        }

        if ($duration && $tableName == 'videos') {
            $durations = Durations::wherein('id', $duration)
                ->pluck('id')
                ->toArray();

            $model = $model
                ->whereIn('filter_duration', $durations);

            if (!$model->count()) {
                $count = $model->count();
            } else {
                $count = ceil($model->count() / $itemsNum);
            }
        }

        if ($resolution && $tableName == 'videos') {
            $model = $model
                ->where([
                    'resolution' => $resolution
                ]);

            if (!$model->count()) {
                $count = $model->count();
            } else {
                $count = ceil($model->count() / $itemsNum);
            }
        }

        return $count;
    }

    /**
     * Adds URLs with parameters for homepage, categories and tags pages.
     */

    private function addParams($url, $id = null, $prefix = null, $lastmod = null, $changefreq = null, $priority = null)
    {
        $pagesNumber = $this->hasResults($url, $prefix);

        $this->addTypes($url, $id, $prefix, $lastmod, $changefreq, $priority);

        /*
        if ($prefix !== 'author') {
            $this->addPeriods($url, $id, $prefix, $lastmod, $changefreq, $priority);
            $this->addDurations($url, $id, $prefix, $lastmod, $changefreq, $priority);
            $this->addResolutions($url, $id, $prefix, $lastmod, $changefreq, $priority);
        }

        $this->addSortings($url, $id, $prefix, $lastmod, $changefreq, $priority);
        */

        //$this->addPages($url, $pagesNumber, $prefix, $lastmod, $changefreq, $priority);
    }

    /**
     * Adds type to parameters.
     */

    private function addTypes($url, $id = null, $prefix = null, $lastmod = null, $changefreq = null, $priority = null)
    {
        $types = [
            'videos',
            'reels'
        ];

        if ($prefix === 'author') {
            $types = array_merge($types, ['favorites', 'following']);
        }

        foreach ($types as $type) {
            $resultURL = $url;

            if (!empty($url)) {
                $resultURL .= '/';
            }

            $resultURL .= $type;

            $this->store($resultURL, $prefix, $lastmod, $changefreq, $priority);
            $pagesNumber = $this->hasResults($resultURL, $id, $prefix, $type);

            /*
            if ($prefix !== 'author') {
                $this->addPeriods($resultURL, $id, $prefix, $lastmod, $changefreq, $priority, $type);
                $this->addDurations($resultURL, $id, $prefix, $lastmod, $changefreq, $priority);
                $this->addResolutions($resultURL, $id, $prefix, $lastmod, $changefreq, $priority);
            }

            $this->addSortings($resultURL, $id, $prefix, $lastmod, $changefreq, $priority);
            */

            //$this->addPages($resultURL, $pagesNumber, $prefix, $lastmod, $changefreq, $priority);
        }
    }

    /**
     * Adds periods to parameters.
     */

    private function addPeriods($url, $id = null, $prefix = null, $lastmod = null, $changefreq = null, $priority = null, $type = null)
    {
        $periods = [
            //'hour',
            'today',
            'week',
            'month',
            'year'
        ];

        foreach ($periods as $period) {
            $resultURL = $url;

            if (!empty($url)) {
                $resultURL .= '/';
            }

            $resultURL .= $period;

            if ($pagesNumber = $this->hasResults($resultURL, $id, $prefix, $type, $period)) {
                $this->store($resultURL, $prefix, $lastmod, $changefreq, $priority);

                if ($prefix !== 'author') {
                    $this->addDurations($resultURL, $id, $prefix, $lastmod, $changefreq, $priority, $type, $period);
                    $this->addResolutions($resultURL, $id, $prefix, $lastmod, $changefreq, $priority, $type, $period);
                }

                $this->addSortings($resultURL, $id, $prefix, $lastmod, $changefreq, $priority, $type, $period);
                //$this->addPages($resultURL, $pagesNumber, $prefix, $lastmod, $changefreq, $priority);
            }
        }
    }

    /**
     * Adds durations to parameters.
     */

    private function addDurations($url, $id = null, $prefix = null, $lastmod = null, $changefreq = null, $priority = null, $type = null, $period = null)
    {
        $durations = [
            [1],
            [2],
            [3],
            [4],
            [1, 2],
            [1, 3],
            [1, 4],
            [2, 3],
            [2, 4],
            [3, 4],
            [1, 2, 3],
            [1, 2, 4],
            [1, 3, 4],
            [2, 3, 4],
            [1, 2, 3, 4]
        ];

        foreach ($durations as $duration) {
            $resultURL = $url;

            if (!empty($url)) {
                $resultURL .= '/';
            }

            $resultURL .= implode('-', $duration);

            if ($pagesNumber = $this->hasResults($resultURL, $id, $prefix, $type, $period, $duration)) {
                $this->store($resultURL, $prefix, $lastmod, $changefreq, $priority);

                if ($prefix !== 'author') {
                    $this->addResolutions($resultURL, $id, $prefix, $lastmod, $changefreq, $priority, $type, $period, $duration);
                }

                $this->addSortings($resultURL, $id, $prefix, $lastmod, $changefreq, $priority, $type, $period, $duration);
                //$this->addPages($resultURL, $pagesNumber, $prefix, $lastmod, $changefreq, $priority);
            }
        }
    }

    /**
     * Adds resolutions to parameters.
     */

    private function addResolutions($url, $id = null, $prefix = null, $lastmod = null, $changefreq = null, $priority = null, $type = null, $period = null, $duration = null)
    {
        $resolutions = Videos::distinct()
            ->orderByRaw('cast(resolution as unsigned) asc')
            ->pluck('resolution')
            ->toArray();

        foreach ($resolutions as $resolution) {
            $resultURL = $url;

            if (!empty($url)) {
                $resultURL .= '/';
            }

            $resultURL .= $resolution;

            if ($pagesNumber = $this->hasResults($resultURL, $id, $prefix, $type, $period, $duration, $resolution)) {
                $this->store($resultURL, $prefix, $lastmod, $changefreq, $priority);

                $this->addSortings($resultURL, $id, $prefix, $lastmod, $changefreq, $priority, $type, $period, $duration, $resolution);
                //$this->addPages($resultURL, $pagesNumber, $prefix, $lastmod, $changefreq, $priority);
            }
        }
    }

    /**
     * Adds sortings to parameters.
     */

    private function addSortings($url, $id = null, $prefix = null, $lastmod = null, $changefreq = null, $priority = null, $type = null, $period = null, $duration = null, $resolution = null)
    {
        if ($prefix !== 'author') {
            $sortings = [
                'newest',
                'longest',
                'popular',
                'top-rated'
            ];
        } else {
            $sortings = [
                'newest-videos',
                'longest-videos',
                'popular-videos',
                'top-rated-videos'
            ];
        }

        foreach ($sortings as $sorting) {
            $resultURL = $url;

            if (!empty($url)) {
                $resultURL .= '/';
            }

            $resultURL .= $sorting;

            $this->store($resultURL, $prefix, $lastmod, $changefreq, $priority);

            $pagesNumber = $this->hasResults($resultURL, $id, $prefix, $type, $period, $duration, $resolution);

            //$this->addPages($resultURL, $pagesNumber, $prefix, $lastmod, $changefreq, $priority);
        }
    }

    /**
     * Adds pages to parameters.
     */

    private function addPages($url, $pagesNumber, $prefix = null, $lastmod = null, $changefreq = null, $priority = null)
    {
        if ($pagesNumber > 1) {
            foreach (range(2, $pagesNumber) as $page) {
                $resultURL = $url;

                if (!empty($url)) {
                    $resultURL .= '/';
                }

                $resultURL .= 'page/' . $page;

                $this->store($resultURL, $prefix, $lastmod, $changefreq, $priority);
            }
        }

    }
}
