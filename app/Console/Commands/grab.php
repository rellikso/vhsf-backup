<?php

namespace App\Console\Commands;

use App\Classes\GetVideos;
use App\Classes\ShellCommand;
use App\Models\Categories;
use App\Models\Sites;
use App\Models\User;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use TCG\Voyager\Models\Role;
use function Symfony\Component\VarDumper\Dumper\esc;

class grab extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:grab {site}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Grabbing videos.';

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

        $emailDomain = 'transferred.' . preg_replace('#https?://#u', '', env('APP_URL'));

        $role_id = Role::where('name', '=', 'external_creator')
            ->pluck('id')
            ->toArray();

        if (!empty($role_id)) {
            $role_id = $role_id[0];
        } else {
            echo "1\n";
            exit;
        }

        $usersAvatarsPath = 'users' . DIRECTORY_SEPARATOR . date('FY') . DIRECTORY_SEPARATOR;
        $proxiesList = [];
        $mainCatsParsed = FALSE;
        $url = $this->argument('site');
        $site = Sites::where('url', '=', trim($url))
            ->first();

        if (!$site->enabled) {
            ini_restore('display_startup_errors');
            ini_restore('display_errors');
            echo "2\n";
            exit;
        }

        $siteLogFolder = str_replace('www.', '',  preg_replace('/\.[^\.]+$/i', '', parse_url($site->url, PHP_URL_HOST)));
        $logFilePath = 'logs/' . $siteLogFolder . DIRECTORY_SEPARATOR . date('Y-m-d') . '.csv';

        if (!empty($site->path)) $url .= DIRECTORY_SEPARATOR . $site->path;

        $worthToProcess = FALSE;

        try {
            try {
                $response = Http::withHeaders([
                    'Accept-Encoding' => 'gzip, deflate'
                ])
                    ->retry(3, 100)
                    ->get($url);
            } catch (\Illuminate\Http\Client\RequestException $requestException) {
                $cmd = 'lynx -source -accept_all_cookies "' . $url . '"';
                $response = ShellCommand::execute($cmd, TRUE);

                if ($response !== (int)$response && $response !== 0) {
                    $worthToProcess = TRUE;
                }
            }

            if ($response instanceof Response) {
                if ($response->status() == 200) {
                    $response = $response->body();
                    $worthToProcess = TRUE;
                } else {
                    if ($response !== (int)$response && $response !== 0) {
                        $worthToProcess = TRUE;
                    }
                }
            } else {
                if ($response !== (int)$response && $response !== 0) {
                    $worthToProcess = TRUE;
                }
            }
        } catch (ConnectionException $e) {
            $cmd = 'lynx -source -accept_all_cookies "' . $url . '"';
            $response = ShellCommand::execute($cmd, TRUE);

            if ($response !== (int)$response && $response !== 0) {
                $worthToProcess = TRUE;
            }
        }

        if ($worthToProcess === TRUE) {
            switch ($site->url) {
                case 'https://www.xvideos.com':
                    $startPattern = '#<li class=[\'"]dyn\s+top[^\'"]+[\'"]>.+</ul>#iuU';
                    $paginationPattern = '#<a[^<>]+class=[\'"]last-page[\'"][^<>]*>\d+</a>#iuU';
                    $channelPathPattern = $pornstarPathPattern = '%(?<=href=[\'"])/[^\'"]+(?=[\'"]><script>document\.write\(xv\.thumbs\.replaceThumbUrl)%iuU';
                    $profilePathPattern = '%(?<=<div class=[\'"]thumb-under[\'"]><p class=[\'"]profile-name[\'"]><a href=[\'"])[^\'"]+(?=[\'"]>)%iuU';
                    $userAvatarPattern = '%(?<=src=[\'"])https?://[^\'"]+(?=[\'"]\s+onerror=[\'"]this\.src=)%iuU';
                    $userNickPattern = '%(?<=<strong class=[\'"]text-danger[\'"]>)[^<>]+(?=</strong>)%iuU';
                    break;
                case 'https://xhamster.com':
                    try {
                        $preStartResponse = Http::get($site->url . DIRECTORY_SEPARATOR . $site->path);

                        if ($preStartResponse->status() == 200) {
                            $preStartResponse = $preStartResponse->body();
                        }
                    } catch (RequestException $requestException) {
                        $cmd = 'lynx -source -accept_all_cookies "' . $site->url . DIRECTORY_SEPARATOR . $site->path . '"';
                        $preStartResponse = ShellCommand::execute($cmd, TRUE);
                    }

                    $preStartPattern = '#(?<=href=[\'"])[^<>]+/categories-[0a-z](?=[\'"])#iuU';
                    $paginationPattern = '#<a class=[\'"]page-button-link\s*[\'"] href=[\'"][^\'"]+\d+[\'"]>\d+</a>#iuU';
                    $preCatLinksPattern = '#<a[^<>]+class=[\'"]root-9d8b4[\'"][^<>]+href=[\'"][^<>]+com/categories/[^<>]+>.+</a>#isuU';
                    $mainCatsParsed[0] = [];

                    preg_match_all($preStartPattern, $preStartResponse, $preMainCatsParsed);
                    $preMainCatsParsed = array_unique($preMainCatsParsed[0]);

                    foreach ($preMainCatsParsed as $preCat) {
                        try {
                            $preCatResponse = Http::get($preCat);

                            if ($preCatResponse->status() == 200) {
                                $preCatResponse = $preCatResponse->body();
                            }
                        } catch (RequestException $requestException) {
                            $cmd = 'lynx -source -accept_all_cookies "' . $preCat . '"';
                            $preCatResponse = ShellCommand::execute($cmd, TRUE);
                        }

                        if ($preCatResponse) {
                            preg_match_all($preCatLinksPattern, $preCatResponse, $preRealCatsParsed);

                            if (!empty($preRealCatsParsed))
                                $mainCatsParsed[0] = array_merge($mainCatsParsed[0], $preRealCatsParsed[0]);
                        }
                    }

                    $mainCatsParsed[0] = str_replace($url, '', implode('', $mainCatsParsed[0]));

                    $channelPathPattern = '%(?<=<a href=[\'"])[^\'"]+(?=[\'"][^<>]+data-role=[\'"]channel-link[\'"])%iuU';
                    $pornstarPathPattern = '%(?<=<a href=[\'"])[^\'"]+(?=[\'"][^<>]+data-role=[\'"]pornstar-link[\'"])%iuU';
                    $profilePathPattern = '%(?<=<a href=[\'"])[^\'"]+(?=[\'"][^<>]+data-role=[\'"]((channel)|(pornstar))-link[\'"])%iuU';
                    $videoLinksPattern = '%(?<=href=[\'"])[^\'"]+/videos/[^\'"]+(?=[\'"] title=[\'"][^\'"]+[\'"] data-role=[\'"]thumb-link[\'"])%i';
                    $userAvatarPattern = '%(?<=<div class=[\'"]landing-info__logo-image[\'"] style=[\'"]background-image: url\(\')[^\'"]+(?=[\'"]\);[\'"]></div>)%iuU';
                    $userNickPattern = '%<h1[^<>]+>[^<>]+</h1>%iuU';
                    break;
                case 'https://www.pornhub.com':
                    $startPattern = '#(?<=<div id=[\'"]categoriesStraightImages[\'"] class=[\'"]categoriesSlidersWrapper[\'"]>).+(?=</div>\s*<script)#isuU';
                    $catNamePattern = '#(?<=data-mxptext=[\'"])[^\'"]+(?=[\'"])#iuU';
                    $paginationPattern = '#(?<=<div class=[\'"]showingCounter[\'"]>).+(?=</div>)#isuU';
                    $url = $site->url;
                    $channelPathPattern = '%(?<=href=[\'"])/([^/\'"]+-)*channels/[^/\'"]+(?=[\'"])%iuU';
                    $pornstarPathPattern = '%(?<=href=[\'"])/pornstar/[^\'"/]+(?=[\'"])%iuU';
                    $profilePathPattern = '%(?<=href=[\'"])[^<>\'"]+(?=[\'"] data-disable-popover=[\'"]\d+[\'"] data-type=[\'"]user[\'"] data-userid=[\'"]\d+[\'"])%iuU';
                    $videosContainerPattern = '#<li[^<>]+class=[\'"]pcVideoListItem js-pop videoblock[^\'"]*[\'"].+(?=</li>)#isuU';
                    $videoLinksPattern = '#(?<=href=[\'"])[^\'"]*viewkey[^\'"]+(?=[\'"])#isuU';
                    $userAvatarPattern = '%(?<=<img id=[\'"]getAvatar[\'"] src=[\'"])[^\'"]+(?=[\'"] class=[\'"]jcrop-preview[\'"] alt=[\'"][^\'"]*[\'"])%iuU';
                    $userVideosNumberPattern = '%(?<=<div class=[\'"]info floatRight[\'"]>).+(?=\s+<br\s?/?><span>VIDEOS</span></div>)%iuU';
                    break;
                case 'https://spankbang.com':
                    $startPattern = '#<ul[^<>]+class=[\'"]list[\'"][^<>]*>.+</ul>#isuU';
                    $catNamePattern = '#(?<=data-mxptext=[\'"])[^\'"]+(?=[\'"])#iuU';
                    $paginationPattern = '#(?<=<span class=[\'"]status[\'"]>page 1 <span>/)[\d\s]+(?=</span></span>)#iuU';
                    $url = $site->url;
                    break;
                case 'https://www.redtube.com':
                    $startPattern = '#id=[\'"]((categories_list_block)|(block_browse))[\'"].+(?=</ul>)#isuU';
                    $garbagePattern = '#\s+<a[^<>]+>\s+</a>\s+#isu';
                    $catQuantPattern = '/\s{2,}/si';
                    $videosPerPagePattern = '/id=[\'"]browse_\d+[\'"]/siu';
                    $url = $site->url;
                    break;
                case 'https://www.youporn.com':
                    $startPattern = '#<div[^<>]+id=[\'"]categoryList[\'"][^<>]+>.+(?=<div class=[\'"]grid-title-bar type-one content-row[\'"]>)#isu';
                    $catQuantPattern = '/\r?\n/si';
                    $videosPerPageContainerPattern = '%(?<=data-espnode=[\'"]videolist[\'"]).+(?=<div id=[\'"]related_erotica[\'"]></div>)%siu';
                    $videosPerPagePattern = '/data-espnode=[\'"]videobox[\'"]/siu';
                    $url = $site->url;
                    break;
                case 'https://www.xnxx.com':
                    $startPattern = '#(?<=window\.xv\.conf=)\{.+\}(?=;</script>)#isuU';
                    $paginationPattern = '#(?<=/)\d+(?=[\'"])#isuU';
                    $pornstarPathPattern = '%(?<=[\'"])/pornstar/[^\'"]+(?=[\'"])%iuU';
                    $userNickPattern = '%(?<=<span class=[\'"]profile-username[\'"]>)[^<>]+(?=</span>)%iuU';
                    break;
            }

            $catLinksPattern = '#(?<=href=[\'"])[^\'"]+(?=[\'"])#iuU';

            if ($mainCatsParsed === FALSE)
                preg_match($startPattern, $response, $mainCatsParsed);

            if (!empty($mainCatsParsed)) {
                $finalCats = [];

                if ($site->url === 'https://www.xnxx.com') {
                    $mainCatsParsed = json_decode($mainCatsParsed[0], TRUE);
                    $mainCatsParsed = $mainCatsParsed['dyn']['categories'];

                    foreach ($mainCatsParsed as $preCat)
                        if (strpos($preCat['url'], '%') === FALSE && strpos($preCat['url'], '/search') !== FALSE)
                            $finalCats[$preCat['url']] = $preCat['label'];
                } else {
                    $mainCatsParsed = trim(strip_tags($mainCatsParsed[0], '<a>'));

                    switch ($site->url) {
                        case 'https://www.redtube.com':
                            $mainCatsParsed = preg_replace($garbagePattern, '', $mainCatsParsed);
                            break;
                    }

                    $mainCatsParsed = str_replace('</a>', '', $mainCatsParsed);
                    $mainCatsParsed = preg_split('#<a\s#iuU', $mainCatsParsed, 0, PREG_SPLIT_NO_EMPTY);

                    switch ($site->url) {
                        case 'https://www.xvideos.com':
                            //$mainCatsParsed = array_slice($mainCatsParsed, 2);
                            unset($mainCatsParsed[count($mainCatsParsed) - 1]);
                            break;
                        case 'https://xhamster.com':
                            $mainCatsParsed = array_slice($mainCatsParsed, 1);
                            break;
                        case 'https://www.pornhub.com':
                            $mainCatsParsed = array_slice($mainCatsParsed, 0, (count($mainCatsParsed) - 5));
                            break;
                    }

                    foreach ($mainCatsParsed as $preCat) {
                        $preCat = explode('>', $preCat);
                        preg_match($catLinksPattern, $preCat[0], $keys);

                        if (!empty($keys) && !array_key_exists($keys[0], $finalCats)) {
                            switch ($site->url) {
                                case 'https://www.pornhub.com':
                                    if (strpos($keys[0], 'language') === FALSE) {
                                        preg_match($catNamePattern, $preCat[0], $preCatName);
                                        if (!empty($preCatName))
                                            $finalCats[$keys[0]] = trim($preCatName[0]);
                                    }
                                    break;
                                case 'https://spankbang.com':
                                        if (strpos($keys[0], '%') === FALSE) {
                                            $finalCats[$keys[0] . '?o=all'] = trim($preCat[1]);
                                        }
                                    break;
                                default:
                                    $finalCats[$keys[0]] = trim($preCat[1]);
                                    break;
                            }
                        }
                    }
                }

                unset($mainCatsParsed);

                foreach ($finalCats as $catURL => $finalCat) {
                    if (strpos($finalCat, 'erified') === FALSE) {
                        switch ($site->url) {
                            case 'https://www.redtube.com':
                            case 'https://www.youporn.com':
                                $catQuant = preg_split($catQuantPattern, $finalCat, -1, PREG_SPLIT_NO_EMPTY);
                                $finalCat = $catQuant[0];
                                break;
                        }

                        $row = Categories::whereRaw('LOWER(category_name) = ?', [mb_strtolower(trim($finalCat))])
                            ->first();

                        if (empty($row)) {
                            $category = new Categories();
                            $category->category_name = trim($finalCat);
                            $category->category_slug = mb_strtolower(preg_replace('#[^a-z0-9]+#iu', '-', trim($finalCat)), 'UTF-8');
                            $category->meta_title = trim($finalCat);
                            $category->meta_description = trim($finalCat);
                            $category->meta_keywords = trim($finalCat);
                            $category->hidden = 1;
                            $category->save();

                            $category->category_slug .= '-' . $category->id;
                            $category->save();
                        }
                    }
                }
            }

            $url = $this->argument('site');

            $userPaths = [
                'channels_path' => $site->channels_path,
                'pornstars_path' => $site->pornstars_path,
                'profiles_path' => $site->profiles_path,
            ];

            foreach ($userPaths as $key => $userPath) {
                $startURL = $url;
                $worthToProcess = FALSE;

                if ($userPath) {
                    $startURL .= DIRECTORY_SEPARATOR . $userPath;
                }

                try {
                    try {
                        $userResponse = Http::withHeaders([
                            'Accept-Encoding' => 'gzip, deflate'
                        ])
                            //->retry(3, 100)
                            ->get($startURL);

                        if ($userResponse->status() == 200) {
                            $htmlForParsing = $userResponse->body();
                            $worthToProcess = TRUE;
                        }
                    } catch (ConnectionException $e) {
                        $cmd = 'lynx -source -accept_all_cookies "' . $startURL . '"';
                        $userResponse = ShellCommand::execute($cmd, TRUE);

                        if ($userResponse !== (int)$userResponse && $userResponse !== 0) {
                            $htmlForParsing = $userResponse;
                            $worthToProcess = TRUE;
                        }
                    }
                } catch (RequestException $requestException) {
                    $cmd = 'lynx -source -accept_all_cookies "' . $startURL . '"';
                    $userResponse = ShellCommand::execute($cmd, TRUE);

                    if ($userResponse !== (int)$userResponse && $userResponse !== 0) {
                        $htmlForParsing = $userResponse;
                        $worthToProcess = TRUE;
                    }
                }

                if ($worthToProcess === TRUE) {
                    switch ($site->url) {
                        case 'https://xhamster.com':
                        case 'https://www.xnxx.com':
                            preg_match_all($paginationPattern, $htmlForParsing, $lastPage);
                            break;
                        case 'https://www.redtube.com':
                        case 'https://www.youporn.com':
                            $lastPage = [];
                            break;
                        default:
                            preg_match($paginationPattern, $htmlForParsing, $lastPage);
                            break;
                    }

                    switch ($site->url) {
                        case 'https://www.redtube.com':
                        case 'https://www.youporn.com':
                            if ($site->url === 'https://www.youporn.com') {
                                preg_match_all($videosPerPageContainerPattern, $htmlForParsing, $videosPerPageContainer, PREG_PATTERN_ORDER);
                                preg_match_all($videosPerPagePattern, $videosPerPageContainer[0][0], $videosPerPage, PREG_PATTERN_ORDER);
                                $htmlForParsing = $videosPerPageContainer[0][0];
                            } else {
                                preg_match_all($videosPerPagePattern, $catResponse, $videosPerPage, PREG_PATTERN_ORDER);
                            }
                            $videosPerPage = $videosPerPage[0];
                            //$lastPage[0] = ceil($numVideos / count($videosPerPage));
                            break;
                    }

                    if (!empty($lastPage)) {
                        switch ($site->url) {
                            case 'https://www.xvideos.com':
                                $lastPage = (int)strip_tags($lastPage[0]) - 1;
                                break;
                            case 'https://xhamster.com':
                                foreach ($lastPage[0] as $key2 => $value) {
                                    $lastPage[0][$key2] = strip_tags($value);
                                }
                            case 'https://www.xnxx.com':
                                if (!empty($lastPage[0])) {
                                    $lastPage = (int)max($lastPage[0]);
                                } else {
                                    $lastPage = 1;
                                }
                                break;
                            default:
                                $lastPage = (int)strip_tags($lastPage[0]);
                                break;
                        }
                    } else {
                        $lastPage = 3000;
                    }

                    switch ($site->url) {
                        case 'https://www.xvideos.com':
                        case 'https://www.xnxx.com':
                            $firstPage = 0;
                            break;
                        default:
                            $firstPage = 1;
                            break;
                    }

                    $mainGrab = new GetVideos();

                    foreach (range($firstPage, $lastPage) as $currentPage) {
                        switch ($site->url) {
                            case 'https://www.xvideos.com':
                            case 'https://www.xnxx.com':
                                $userPageURL = $startURL . DIRECTORY_SEPARATOR . $currentPage;
                                break;
                            case 'https://www.pornhub.com':
                                $userPageURL = $startURL . ($currentPage != $firstPage ? '&' . $currentPage : '');
                                break;
                            case 'https://xhamster.com':
                                $userPageURL = $startURL . ($currentPage != $firstPage ? DIRECTORY_SEPARATOR . $currentPage : '');
                                break;
                        }

                        $worthToProcess = FALSE;

                        try {
                            try {
                                $userPageResponse = Http::get($userPageURL);
                            } catch (\Illuminate\Http\Client\RequestException $requestException) {
                                $cmd = 'lynx -source -accept_all_cookies "' . $userPageURL . '"';
                                $userPageResponse = ShellCommand::execute($cmd, TRUE);

                                if ($userPageResponse !== (int)$userPageResponse && $userPageResponse !== 0) {
                                    $userPageHtmlForParsing = $userPageResponse;
                                    $worthToProcess = TRUE;
                                }

                                switch ($site->url) {
                                    case 'https://www.pornhub.com':
                                        if (strpos($userPageHtmlForParsing, 'Error Page Not Found') !== FALSE) {
                                            $worthToProcess = FALSE;
                                        }
                                        break;
                                }
                            }

                            if ($userPageResponse->status() == 200) {
                                $userPageHtmlForParsing = $userPageResponse->body();
                                $worthToProcess = TRUE;
                            }
                        } catch (ConnectionException $e) {
                            $cmd = 'lynx -source -accept_all_cookies "' . $userPageURL . '"';
                            $userPageResponse = ShellCommand::execute($cmd, TRUE);

                            if ($userPageResponse !== (int)$userPageResponse && $userPageResponse !== 0) {
                                $userPageHtmlForParsing = $userPageResponse;
                                $worthToProcess = TRUE;
                            }

                            switch ($site->url) {
                                case 'https://www.pornhub.com':
                                    if (strpos($userPageHtmlForParsing, 'Error Page Not Found') !== FALSE) {
                                        $worthToProcess = FALSE;
                                    }
                                    break;
                            }
                        }

                        if ($worthToProcess === TRUE) {
                            switch ($key) {
                                case 'channels_path':
                                    $urlsToParsePattern = $channelPathPattern;
                                    break;
                                case 'pornstars_path':
                                    $urlsToParsePattern = $pornstarPathPattern;
                                    break;
                                case 'profiles_path':
                                    $urlsToParsePattern = $profilePathPattern;
                                    break;
                            }

                            preg_match_all($urlsToParsePattern, $userPageHtmlForParsing, $usersURLs);

                            if (array_key_exists(0, $usersURLs)) {
                                foreach (array_unique($usersURLs[0]) as $usersURL) {
                                    $worthToProcess = FALSE;

                                    try {
                                        $usersURLResponse = Http::get(($site->url === 'https://xhamster.com' ? '' : $url) . $usersURL);
                                        /*$usersURLResponse = Http::get('https://www.xvideos.com/pornstar-channels/ryankeely');*/

                                        if ($usersURLResponse->status() == 200) {
                                            $usersURLHtmlForParsing = $usersURLResponse->body();
                                            $worthToProcess = TRUE;
                                        }
                                    } catch (RequestException $requestException) {
                                        $cmd = 'lynx -source -accept_all_cookies "' . ($site->url === 'https://xhamster.com' ? '' : $url) . $usersURL . '"';
                                        //$cmd = 'lynx -source -accept_all_cookies "https://www.xvideos.com/pornstar-channels/ryankeely"';
                                        $usersURLResponse = ShellCommand::execute($cmd, TRUE);

                                        if ($usersURLResponse !== (int)$usersURLResponse && $usersURLResponse !== 0) {
                                            $usersURLHtmlForParsing = $usersURLResponse;
                                            $worthToProcess = TRUE;
                                        }
                                    }

                                    if ($worthToProcess === TRUE) {
                                        switch ($site->url) {
                                            case 'https://www.xvideos.com':
                                                /*if (strpos($usersURLHtmlForParsing, '<span class="icon-f icf-check-circle"></span>') === FALSE)
                                                    $worthToProcess = FALSE;*/
                                                break;
                                            case 'https://www.pornhub.com':
                                                if (strpos($usersURL, '/users/') !== FALSE) {
                                                    $userNickPattern = '%(?<=<title>).+(?=&#039;s Featured Page - Pornhub\.com</title>)%iuU';
                                                } else {
                                                    $userNickPattern = '%<h1[^<>]*>[^<>]+(?=\s*<)%iuU';
                                                }
                                                break;
                                            case 'https://xhamster.com':
                                                $worthToProcess = FALSE;

                                                preg_match($videoLinksPattern, $usersURLHtmlForParsing, $checkingVideo);

                                                if (array_key_exists(0, $checkingVideo)) {
                                                    try {
                                                        $checkingVideoResponse = Http::withHeaders([
                                                            'Accept-Encoding' => 'gzip, deflate'
                                                        ])
                                                            ->retry(3, 100)
                                                            ->get($checkingVideo[0]);
                                                    } catch (RequestException $requestException) {
                                                        $cmd = 'lynx -source -accept_all_cookies "' . $checkingVideo[0] . '"';
                                                        $checkingVideoResponse = ShellCommand::execute($cmd, TRUE);

                                                        if ($checkingVideoResponse !== (int)$checkingVideoResponse && $checkingVideoResponse !== 0) {
                                                            $checkingVideoHtmlForParsing = $checkingVideoResponse;
                                                            $worthToProcess = TRUE;
                                                        }
                                                    }

                                                    if ($checkingVideoResponse instanceof Response && $checkingVideoResponse->status() == 200) {
                                                        $checkingVideoHtmlForParsing = $checkingVideoResponse->body();
                                                        $worthToProcess = TRUE;
                                                    }

                                                    if ($worthToProcess === TRUE) {
                                                        preg_match('%<li class=[\'"]item-8199e[\'"]>.+</li>%isuU', $checkingVideoHtmlForParsing, $checkingEl);

                                                        if (array_key_exists(0, $checkingEl)) {
                                                            if (!preg_match('%<i class=[\'"]((xh-icon channel)|(xh-icon creator-amateur))[\'"]></i>%iU', $checkingEl[0])) {
                                                                $worthToProcess = FALSE;
                                                            }
                                                        }
                                                    }
                                                }
                                                break;
                                        }

                                        if ($worthToProcess === TRUE) {
                                            $logString = [
                                                'userURl' => ($site->url === 'https://xhamster.com' ? '' : $url) . $usersURL,
                                                'userStatus' => 1,
                                                'videoURL' => '',
                                                'videoStatus' => '',
                                                'ourVideoURL' => '',
                                            ];

                                            Storage::disk('public')->append($logFilePath, implode('^', $logString));

                                            $avatarContent = $filename = $userNicks = '';

                                            if ($site->url !== 'https://www.xnxx.com') {
                                                preg_match_all($userAvatarPattern, $usersURLHtmlForParsing, $avatarURLs);
                                                $avatarURL = array_unique($avatarURLs[0]);

                                                if (!empty($avatarURL)) {
                                                    $avatarURL = $avatarURL[0];

                                                    try {
                                                        $avatarURLResponse = Http::withHeaders([
                                                            'Accept-Encoding' => 'gzip, deflate'
                                                        ])
                                                            ->retry(3, 100)
                                                            ->get($avatarURL);

                                                        if ($avatarURLResponse->status() == 200) {
                                                            $avatarContent = $avatarURLResponse->body();
                                                        }
                                                    } catch (RequestException $requestException) {
                                                        $cmd = 'lynx -source -accept_all_cookies "' . $avatarURL . '"';
                                                        $avatarURLResponse = ShellCommand::execute($cmd, TRUE);

                                                        if ($avatarURLResponse !== (int)$avatarURLResponse && $avatarURLResponse !== 0) {
                                                            $avatarContent = $avatarURLResponse;
                                                        }
                                                    }

                                                    if ($avatarContent) {
                                                        $filename = $usersAvatarsPath . $this->generateFileName($avatarURL, $usersAvatarsPath);

                                                        Storage::disk('public')->put($filename, $avatarContent, 'public');
                                                    }
                                                } else {
                                                    $filename = 'users/default.png';
                                                }
                                            }

                                            preg_match_all($userNickPattern, $usersURLHtmlForParsing, $userNicks);

                                            if (isset($userNicks[0][0]))
                                                $userNicks = trim(strip_tags($userNicks[0][0]));

                                            if ($userNicks) {
                                                $user = User::where('name', '=', $userNicks)
                                                    ->pluck('id')
                                                    ->toArray();

                                                if (empty($user)) {
                                                    $user = new User();
                                                    $user->name = $userNicks;
                                                    $user->username = str_replace(' ', '_', $userNicks);
                                                    $user->role_id = $role_id;
                                                    $user->email = preg_replace('#[^a-z0-9]+#iu', '-', mb_strtolower($userNicks)) . '@' . $emailDomain;
                                                    $user->password = Hash::make(preg_replace('#[^a-z0-9]+#iu', '-', mb_strtolower($userNicks)) . '@' . $emailDomain);
                                                    $user->site_id = $site->id;

                                                    if ($filename) {
                                                        $user->avatar = $filename;
                                                    } else {
                                                        $user->avatar = 'users/default.png';
                                                    }

                                                    $user->saveOrFail();

                                                    $user->slug = Str::slug($user->username);

                                                    if (!preg_match('/[a-z]/iu', $user->slug))
                                                        $user->slug = Str::slug($user->username, '-', 'zh');

                                                    $user->saveOrFail();

                                                    $userId = $user->id;
                                                    $user->slug .= '-' . $userId;

                                                    $user->saveOrFail();
                                                } else {
                                                    $userId = $user[0];
                                                }

                                                switch ($site->url) {
                                                    case 'https://www.xvideos.com':
                                                    case 'https://www.xnxx.com':
                                                        $videosFirstPage = 0;
                                                        break;
                                                    default:
                                                        $videosFirstPage = 1;
                                                        break;
                                                }

                                                switch ($site->url) {
                                                    case 'https://www.xvideos.com':
                                                        $worthToProcess = FALSE;

                                                        try {
                                                            $videosLastPageURLResponse = Http::withHeaders([
                                                                'Accept-Encoding' => 'gzip, deflate'
                                                            ])
                                                                ->retry(3, 100)
                                                                ->get($url . '/' . str_replace('_path', '', $key) . $usersURL . '/videos/best/' . $videosFirstPage);

                                                            if ($videosLastPageURLResponse->status() == 200) {
                                                                $videosLastPageURLResult = json_decode($videosLastPageURLResponse->body(), TRUE);
                                                                $worthToProcess = TRUE;
                                                            }
                                                        } catch (RequestException $requestException) {
                                                            $cmd = 'lynx -source -accept_all_cookies "' . $url . '/' . str_replace('_path', '', $key) . $usersURL . '/videos/best/' . $videosFirstPage . '"';
                                                            $videosLastPageURLResponse = ShellCommand::execute($cmd, TRUE);

                                                            if ($videosLastPageURLResponse !== (int)$videosLastPageURLResponse && $videosLastPageURLResponse !== 0) {
                                                                $videosLastPageURLResult = json_decode($videosLastPageURLResponse->body(), TRUE);
                                                                $worthToProcess = TRUE;
                                                            }
                                                        }

                                                        if ($worthToProcess === FALSE) {
                                                            echo "3\n";
                                                            exit;
                                                        } else {
                                                            $videosLastPage = floor($videosLastPageURLResult['nb_videos'] / $videosLastPageURLResult['nb_per_page']);
                                                        }
                                                        break;
                                                    case 'https://xhamster.com':
                                                    case 'https://www.xnxx.com':
                                                        preg_match_all($paginationPattern, $htmlForParsing, $videosLastPage);
                                                        break;
                                                    case 'https://www.redtube.com':
                                                    case 'https://www.youporn.com':
                                                        $videosLastPage = [];
                                                        break;
                                                    default:
                                                        preg_match($paginationPattern, $htmlForParsing, $videosLastPage);
                                                        break;
                                                }

                                                switch ($site->url) {
                                                    case 'https://www.pornhub.com':
                                                        preg_match_all($userVideosNumberPattern, $usersURLHtmlForParsing, $userVideosNumber, PREG_PATTERN_ORDER);

                                                        if (array_key_exists(0, $userVideosNumber[0])) {
                                                            $userVideosNumber = preg_replace('#\D+#iuU', '', $userVideosNumber[0][0]);

                                                            preg_match_all($videosContainerPattern, $usersURLHtmlForParsing, $videosPerPage, PREG_PATTERN_ORDER);
                                                            $videosPerPage = count($videosPerPage[0]);

                                                            $videosLastPage = ceil($userVideosNumber / $videosPerPage);
                                                        } else {
                                                            $videosLastPage = 3000;
                                                        }
                                                        break;
                                                    case 'https://www.redtube.com':
                                                    case 'https://www.youporn.com':
                                                        if ($site->url === 'https://www.youporn.com') {
                                                            preg_match_all($videosPerPageContainerPattern, $htmlForParsing, $videosPerPageContainer, PREG_PATTERN_ORDER);
                                                            preg_match_all($videosPerPagePattern, $videosPerPageContainer[0][0], $videosPerPage, PREG_PATTERN_ORDER);
                                                            $htmlForParsing = $videosPerPageContainer[0][0];
                                                        } else {
                                                            preg_match_all($videosPerPagePattern, $catResponse, $videosPerPage, PREG_PATTERN_ORDER);
                                                        }
                                                        $videosPerPage = $videosPerPage[0];
                                                        //$videosLastPage[0] = ceil($numVideos / count($videosPerPage));
                                                        break;
                                                }

                                                if (!empty($videosLastPage)) {
                                                    switch ($site->url) {
                                                        case 'https://www.xvideos.com':
                                                        case 'https://www.pornhub.com':
                                                            break;
                                                        case 'https://xhamster.com':
                                                            foreach ($videosLastPage[0] as $key2 => $value) {
                                                                $videosLastPage[0][$key2] = strip_tags($value);
                                                            }
                                                        case 'https://www.xnxx.com':
                                                            $videosLastPage = (int)max($videosLastPage[0]);
                                                            break;
                                                        default:
                                                            $videosLastPage = (int)strip_tags($videosLastPage[0]);
                                                            break;
                                                    }
                                                }

                                                switch ($site->url) {
                                                    case 'https://www.xvideos.com':
                                                        $videosURLPattern = $url . '/' . str_replace('_path', '', $key) . $usersURL . '/videos/best/';
                                                        break;
                                                    case 'https://www.xnxx.com':
                                                        $videosURLPattern = $url . $usersURL . '/videos/best/';
                                                        break;
                                                    case 'https://www.pornhub.com':
                                                        if (strpos($usersURL, '/users/') !== FALSE) {
                                                            $videosURLPattern = $url . $usersURL . '/videos/public?page=';
                                                        } else {
                                                            $videosURLPattern = $url . $usersURL . '/videos?page=';
                                                        }
                                                        break;
                                                    case 'https://xhamster.com':
                                                        $videosURLPattern = $usersURL . DIRECTORY_SEPARATOR;
                                                        break;
                                                    case 'https://www.redtube.com':
                                                        break;
                                                    case 'https://www.youporn.com':
                                                        break;
                                                    default:
                                                        break;
                                                }

                                                foreach (range($videosFirstPage, $videosLastPage) as $videosCurrentPage) {
                                                    $worthToProcess = FALSE;
                                                    $inputData = [];

                                                    try {
                                                        try {
                                                            $videosLastPageURLResponse = Http::get($videosURLPattern . $videosCurrentPage);
                                                        } catch (RequestException $requestException) {
                                                            $cmd = 'lynx -source -accept_all_cookies "' . $videosURLPattern . $videosCurrentPage . '"';
                                                            $videosLastPageURLResponse = ShellCommand::execute($cmd, TRUE);
                                                        }
                                                    } catch (ConnectionException $e) {
                                                        $cmd = 'lynx -source -accept_all_cookies "' . $videosURLPattern . $videosCurrentPage . '"';
                                                        $videosLastPageURLResponse = ShellCommand::execute($cmd, TRUE);
                                                    }

                                                    if ($videosLastPageURLResponse instanceof Response) {
                                                        if ($videosLastPageURLResponse->status() == 200) {
                                                            $videosLastPageURLResult = $videosLastPageURLResponse->body();
                                                            $worthToProcess = TRUE;
                                                        } else {
                                                            $videosLastPageURLResult = $videosLastPageURLResponse;
                                                            $worthToProcess = TRUE;
                                                        }
                                                    } elseif ($videosLastPageURLResponse !== (int)$videosLastPageURLResponse && $videosLastPageURLResponse !== 0) {
                                                        $videosLastPageURLResult = $videosLastPageURLResponse;
                                                        $worthToProcess = TRUE;
                                                    } else {
                                                        $worthToProcess = FALSE;
                                                    }

                                                    if (strpos($videosLastPageURLResult, 'Error Page Not Found') !== FALSE) {
                                                        $worthToProcess = FALSE;
                                                    }

                                                    if ($worthToProcess === TRUE) {
                                                        switch ($site->url) {
                                                            case 'https://www.xvideos.com':
                                                            case 'https://www.xnxx.com':
                                                                $videosLastPageURLResult = json_decode($videosLastPageURLResult, TRUE);

                                                                if (array_key_exists('videos', $videosLastPageURLResult)) {
                                                                    foreach ($videosLastPageURLResult['videos'] as $videoURL) {
                                                                        switch ($site->url) {
                                                                            case 'https://www.xvideos.com':
                                                                                $inputData[] = preg_replace('%prof-video-click/((model)|(upload))/[^/]+/%iuU', 'video.', $url . $videoURL['u']);
                                                                                break;
                                                                            case 'https://www.xnxx.com':
                                                                                $inputData[] = $url . $videoURL['u'];
                                                                                break;
                                                                        }
                                                                    }
                                                                }
                                                                break;
                                                            case 'https://www.pornhub.com':
                                                                preg_match_all($videosContainerPattern, $videosLastPageURLResult, $videoContainers, PREG_PATTERN_ORDER);
                                                                $videoContainers = $videoContainers[0];

                                                                foreach ($videoContainers as $videoContainer) {
                                                                    preg_match_all($videoLinksPattern, $videoContainer, $videoContainerURL, PREG_PATTERN_ORDER);
                                                                    $inputData[] = $url . (isset($videoContainerURL[0][0]) ? $videoContainerURL[0][0] : '');
                                                                }
                                                                break;
                                                            case 'https://xhamster.com':
                                                            case 'https://www.xnxx.com':
                                                                preg_match_all($videoLinksPattern, $videosLastPageURLResult, $inputData, PREG_PATTERN_ORDER);
                                                                $inputData = array_unique($inputData[0]);
                                                                break;
                                                            case 'https://www.redtube.com':
                                                            case 'https://www.youporn.com':
                                                                break;
                                                            default:
                                                                break;
                                                        }

                                                        $mainGrab->get($site->id, $userId, $currentPage, $inputData, $logString);
                                                    } else {
                                                        break;
                                                    }
                                                }
                                            }
                                        } else {
                                            $logFilePath = 'logs/' . $siteLogFolder . DIRECTORY_SEPARATOR . date('Y-m-d') . '.csv';

                                            $logString = [
                                                'userURl' => ($site->url === 'https://xhamster.com' ? '' : $url) . $usersURL,
                                                'userStatus' => 0,
                                                'videoURL' => '',
                                                'videoStatus' => '',
                                                'ourVideoURL' => '',
                                            ];

                                            Storage::disk('public')->append($logFilePath, implode('^', $logString));
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        ini_restore('display_startup_errors');
        ini_restore('display_errors');
    }

    /**
    * @param $url
    * @param $path
    *
    * @return string
    */
    protected function generateFileName($url, $path)
    {
        $filename = Str::random(20);

        preg_match('/\.((gif)|(jpe?g)|(png))(?=\.|\?|$)/i', $url, $extension);
        $extension = $extension[0];

        // Make sure the filename does not exist, if it does, just regenerate
        while (Storage::disk('public')->exists($path . $filename . '.' . $extension)) {
            $filename = Str::random(20);
        }

        return $filename . $extension;
    }
}
