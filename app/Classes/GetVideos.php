<?php

namespace App\Classes;

use App\Models\Categories;
use App\Models\CategoryVideo;
use App\Models\Durations;
use App\Models\Reels;
use App\Models\ShortsSites;
use App\Models\Sites;
use App\Models\TagReel;
use App\Models\Videos;
use App\Models\Tags;
use App\Models\TagVideo;
use App\Models\VideosUsers;
use App\Models\User;
use FFMpeg\Format\Video\X264;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Intervention\Image\Constraint;
use Intervention\Image\Facades\Image;
use ProtoneMedia\LaravelFFMpeg\Support\FFMpeg;
use TCG\Voyager\Models\Role;

class GetVideos
{
    private $resolutions = [240, 360, 480, 720, 1080, 1440, 2160, 4320];

    private $dimensions = [
        4320 => [
            'width' => 7680,
            'height' => 4320
        ],
        2160 => [
            'width' => 3840,
            'height' => 2160
        ],
        1440 => [
            'width' => 2560,
            'height' => 1440
        ],
        1080 => [
            'width' => 1920,
            'height' => 1080
        ],
        720 => [
            'width' => 1280,
            'height' => 720
        ],
        480 => [
            'width' => 854,
            'height' => 480
        ],
        360 => [
            'width' => 640,
            'height' => 360
        ],
        240 => [
            'width' => 426,
            'height' => 240
        ]
    ];

    private function closestNum($num, $arr) {
        $res = false;
        sort($this->resolutions);
        $less = array_filter($arr, function($a) use ($num){return $a <= $num;});
        $greater = array_filter($arr, function($a) use ($num){return $a > $num;});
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

    public function get($siteId, $userId, $page, $matches, $logString, $proxy = NULL)
    {
        $site = Sites::find($siteId);

        $siteLogFolder = str_replace('www.', '',  preg_replace('/\.[^\.]+$/i', '', parse_url($site->url, PHP_URL_HOST)));

        $logFilePath = 'logs/' . $siteLogFolder . DIRECTORY_SEPARATOR . date('Y-m-d') . '.csv';

        switch ($site->url) {
            case 'https://www.xvideos.com':
            case 'https://www.xnxx.com':
                $page++;
                $videosContainerPattern = '#(?<=<div class=[\'"]thumb[\'"]>)\s*<a[^<>]+href=[\'"][^\'"]+[\'"][^<>]*>\s*(?=<img)#iuU';
                $videoLinksPattern = '#(?<=href=[\'"])[^\'"]+(?=[\'"])#iuU';
                $downloadLinksLinkPattern = '#set.*((ThumbUrl)|(HLS)).*\([\'"]https?[^\'"]+(?=[\'"]\))#iuU';
                $downloadLinksSplitPattern = '#\([\'"]#iuU';
                $titlePattern = '#(?<=setVideoTitle\([\'"])[^\'"]+(?=[\'"]\))#isuU';
                $categoriesPattern = '/(?<=window\.wpn_categories = [\'"])[^\'"]+(?=[\'"])/iuU';

                switch ($site->url) {
                    case 'https://www.xvideos.com':
                        $tagsPattern = '#(?<=<div class=[\'"]video-metadata video-tags-list ordered-label-list cropped[\'"]>).+(?=</div>)#isuU';
                        $tagsSplitPattern = '#/li>\s*<li#iuU';
                        $tagsReplaceString = '/li>|<li';
                        break;
                    case 'https://www.xnxx.com':
                        $tagsPattern = '#(?<=<div class=[\'"]metadata-row video-tags[\'"]>).+(?=</div>)#isuU';
                        $tagsSplitPattern = '#/a>\s*<a#iuU';
                        $tagsReplaceString = '/a>|<a';
                        $tagsCleanString = '#^.+;\s+#isuU';
                        break;
                }
                $videoLabelsPattern = '';
                break;
            case 'https://xhamster.com':
                $videosContainerPattern = '#<div class=[\'"]video-thumb-info[\'"]>.+<a[^<>]+href=[\'"][^\'"]+[\'"][^<>]*>#isuU';
                $videoLinksPattern = '#(?<=href=[\'"])[^\'"]+(?=[\'"])#iuU';
                $downloadLinksContainerPattern = '#(?<=<script id=[\'"]initials-script[\'"]>).+(?=;</script>)#iuU';

                $titlePattern = '#<h1[^<>]*>.+</h1>#isuU';
                $tagsPattern = '#<a[^<>]+href=[\'"][^\'"]+((/categories/)|(/tags/))[^\'"]+[\'"] rel="tag">[^<>]+</a>#isuU';
                $categoriesPattern = '%(?<=<a class=[\'"]video-tag[\'"] href=[\'"]https://xhamster.com/categories/)[^<>\'"]+(?=[\'"] rel=[\'"]tag[\'"]>)%iuU';
                $videoLabelsPattern = '';
                break;
            case 'https://www.pornhub.com':
                $videosMainPattern = '#(?<=<ul id=[\'"]videoCategory[\'"] class=[\'"]nf-videos videos search-video-thumbs[\'"]>).+(?=</ul>\s*<div)#isuU';
                $videosContainerPattern = '#<li[^<>]+class=[\'"]pcVideoListItem js-pop videoblock videoBox\s*[\'"].+(?=</li>)#isuU';
                $videoLinksPattern = '#(?<=href=[\'"])[^\'"]*viewkey[^\'"]+(?=[\'"])#isuU';
                //$downloadLinksLinkPattern = '#(?<=<div id=[\'"]player[\'"] class=[\'"]original mainPlayerDiv[\'"] data-video-id=).+(?=</video-element)#isuU';
                $downloadLinksContainerPattern = '#var flashvars_\d+\s*=\s*.+;\s*var player_mp4_seek#siuU';
                $posterPattern = '#(?<=src=[\'"])[^\'"]+(?=[\'"])#isuU';
                $titlePattern = '#<h1[^<>]*>.+</h1>#isuU';
                $tagsPattern = '#(?<=data-context-tag=[\'"])[^\'"]+(?=[\'"])#isuU';
                $categoriesPattern = '/(?<=data-context-category=[\'"])[^\'"]+(?=[\'"])/iuU';
                $videoLabelsPattern = '/(?<=[\'"]actionTags[\'"]:[\'"])[^\'"]+/i';
                $resolutionPattern = '#((?<=_)\d+(?=P_)|(?<=/)\d+(?=P_))#uU';

                /*
                preg_match($videosMainPattern, $inputData, $preHtml);
                $inputData = $preHtml[0];
                unset($preHtml);
                */
                break;
            case 'https://spankbang.com':
                $videosContainerPattern = '#<div class=[\'"]video-item\s*[\'"] data-id=[\'"][^\'"]+[\'"] id=[\'"]v_id_[^\'"]+[\'"] data-group=[\'"][\'"]>.+</div>#isuU';
                $videoLinksPattern = '#(?<=href=[\'"])[^\'"]+(?=[\'"])#iuU';
                $downloadLinksLinkPattern = '#((["\']m3u8["\']: \[["\'])|(["\']cover_image["\']: ["\'])|(["\']thumbnail["\']: ["\']))https?://[^\'"\]]+#iu';
                $downloadLinksSplitPattern = '#: \[?#iu';
                $titlePattern = '#<h1[^<>]*>.+</h1>#isuU';
                $tagsPattern = '#(?<=<span class=[\'"]t[\'"]>Tags:</span>).+(?=</div>\s*</div>\s*</section>\s*<section class="user_uploads">)#isu';
                $videoLabelsPattern = '';
                break;
            case 'https://www.redtube.com':
                $videosMainPattern = '#(?<=<ul id=[\'"](block_browse)|(video_list_)).+(?=</ul>\s+</div>\s+<div id=[\'"]related_pornstars_section[\'"])#isu';
                $videosContainerPattern = '#(?<=id=[\'"]browse_).+(?=</li>)#isuU';
                $videoLinksPattern = '#(?<=href=[\'"])/\d+(?=[\'"])#is';
                $downloadLinksContainerPattern = '#mediaDefinition:.+(?=,\s+thumbs)#isuU';
                $jsonKeysPattern = '/[^\s\'"\{\}]+(?=:[^\\\\])/isuU';
                $titlePattern = '#<h1[^<>]*>.+</h1>#isuU';
                $tagsPattern = '#<a[^<>]+video_carousel_tag[^<>]+>[^<>]+</a>#iU';
                $videoLabelsPattern = '';

                preg_match($videosMainPattern, $inputData, $preHtml);

                if (empty($preHtml)) {
                    file_put_contents('error_' . date('Y-m-d_H:i:s') . '.log', $userId . "\n\n" .  $page . "\n\n" .  $inputData, FILE_APPEND);
                }

                $inputData = $preHtml[0];
                unset($preHtml);
                break;
            case 'https://www.youporn.com':
                $videosContainerPattern = '#(?<=></div>).+(?=<span)#isuU';
                $videoLinksPattern = '#(?<=href=[\'"])[^\'"]+(?=[\'"])#iuU';
                $downloadLinksContainerPattern = '/mediaDefinition:\s*\[\{[\'"]remote.+\}\].+[\'"](?=,)/siU';
                $jsonKeysPattern = '/[^\s\'"\{\}]+(?=:[^\\\\])/isuU';
                $titlePattern = '#<h1[^<>]*>.+</h1>#isuU';
                $tagsPattern = '#(?<=/porntags/)[\da-z-]+#isu';
                $videoLabelsPattern = '';
                break;
        }

        $titleCleanPattern = '#\s+#iu';
        $falseExtensionPattern = '~\.[^\.\?&#]{5,}(?=([\?&#]|$))~isuU';
        $iframesRemovalPattern = '~^#EXT-X-I-FRAME.+~imsu';

        if (!isset($resolutionPattern))
            $resolutionPattern = '#(?<=x)\d+(?=\D)#uU';

        $uploadDatePattern = '/([\'"]uploadDate[\'"]:\s*[\'"]\d{4}-\d{2}-\d{2})|((?<=data-tooltip=[\'"])\d{4}-\d{2}-\d{2})/si';

        if (in_array($site->url, ['https://www.xvideos.com', 'https://www.xnxx.com'])) {
            $step = rand(1, count($matches));
            $stepCount = 1;
        }

        //$matches = ['https://xhamster.com/videos/milfs-like-it-big-devon-keiran-lee-sweetening-the-deal-13216057'];

        foreach ($matches as $match) {
            $isEnabled = DB::table('sites')
                ->where('id', '=', $site->id)
                ->get(['enabled'])
                ->toArray();

            if (!$isEnabled[0]->enabled) {
                ini_restore('display_startup_errors');
                ini_restore('display_errors');
                exit;
            }

            $logString['videoURL'] = $match;

            if (in_array($site->url, ['https://www.xvideos.com', 'https://www.xnxx.com'])) {
                if ($stepCount % $step === 0) {
                    sleep(rand(600, 1200));
                }
            }

            $urlTail = [];
            $urlTail[0] = str_replace($site->url, '', $match);

            $worthToProcess = FALSE;

            if ($site->url == 'https://xhamster.com') {
                $request = Http::withOptions([
                    'timeout' => 30
                ])
                    ->retry(3, 100)
                    ->get($site->url . $urlTail[0]);

                if ($request->ok()) {
                    $response = $request->body();
                    $worthToProcess = TRUE;
                }
            } else {
                $cmd = 'lynx -source -accept_all_cookies "' . $site->url . $urlTail[0] . '"';
                $response = ShellCommand::execute($cmd, TRUE);

                if ($response !== (int)$response && $response !== 0) {
                    $worthToProcess = TRUE;
                }
            }

            if ($worthToProcess === TRUE) {
                if (strpos($response, 'This request has been blocked') === FALSE) {
                    preg_match_all('/error[\s_-]*404/sim', $response, $notFounds, PREG_PATTERN_ORDER);

                    if (!empty($notFounds[0])) {
                        $notFounds = array_unique($notFounds[0]);
                        $notFound = in_array('error', $notFounds) && in_array('404', $notFounds);
                        if (!$notFound) {
                            $worthToProcess = TRUE;
                        }
                    } else {
                        $worthToProcess = TRUE;
                    }
                } else {
                    $response = Http::get($site->url . $urlTail[0]);

                    if ($response->status() == 200) {
                        if (strpos($response->body(), 'This request has been blocked') === FALSE) {
                            preg_match_all('/((?<=[^A-Z])error(?=[^A-Z]))|((?<=\D)404(?=\D))/sim', $response->body(), $notFounds, PREG_PATTERN_ORDER);

                            if (!empty($notFounds[0])) {
                                $notFounds = array_unique($notFounds[0]);
                                $notFound = in_array('error', $notFounds) && in_array('404', $notFounds);
                                if (!$notFound) {
                                    $worthToProcess = TRUE;
                                    $response = $response->body();
                                }
                            } else {
                                $worthToProcess = TRUE;
                                $response = $response->body();
                            }
                        }
                    }
                }
            }

            if ($worthToProcess === TRUE) {
                switch ($site->url) {
                    case 'https://www.pornhub.com':
                    case 'https://xhamster.com':
                    case 'https://www.redtube.com':
                    case 'https://www.youporn.com':
                        preg_match($downloadLinksContainerPattern, $response, $json);

                        if (is_array($json) && !empty($json)) {
                            switch ($site->url) {
                                case 'https://www.pornhub.com':
                                    $json = preg_replace('#;\s*var player_mp4_seek#siu', '', preg_replace('#var flashvars_\d+\s*=\s*#siu', '', $json[0]));
                                    $json = json_decode($json, TRUE);
                                    break;
                                case 'https://xhamster.com':
                                    $json = preg_replace('#^[^\{]+#iu', '', $json[0]);
                                    $json = json_decode($json, TRUE);
                                    break;
                                default:
                                    $json = '{' . $json[0] . '}';
                                    break;
                            }

                            if (!is_array($json)) {
                                preg_match_all($jsonKeysPattern, $json, $jsonKeys, PREG_PATTERN_ORDER);
                                $jsonKeys = $jsonKeys[0];

                                foreach ($jsonKeys as $key)
                                    if (strpos($key, 'http') === FALSE)
                                        $json = str_replace($key . ':', '"' . $key . '":', $json);

                                $json = str_replace("'", '"', $json);
                                $json = json_decode($json, TRUE);
                            }

                            switch ($site->url) {
                                case 'https://www.pornhub.com':
                                    $videoURLs['setThumbUrl169'] = $videoURLs['setThumbUrl'] = $json['image_url'];

                                    if (array_key_exists('actionTags', $json))
                                        $videoURLs['videoLabels'] = $json['actionTags'];

                                    $mediaDefinitions = $json['mediaDefinitions'];

                                    if (Storage::disk('public')->exists('videos' . DIRECTORY_SEPARATOR . $site->id . DIRECTORY_SEPARATOR . 'temp.m3u8')) {
                                        Storage::disk('public')->delete('videos' . DIRECTORY_SEPARATOR . $site->id . DIRECTORY_SEPARATOR . 'temp.m3u8');
                                    }

                                    $preHLS = '';
                                    break;
                                case 'https://xhamster.com':
                                    $videoURLs['setThumbUrl169'] = $videoURLs['setThumbUrl'] = $json['videoModel']['thumbURL'];
                                    $videoURLs['setVideoHLS'] = $json['xplayerSettings']['sources']['hls'][array_key_first($json['xplayerSettings']['sources']['hls'])]['url'];
                                    $mediaDefinitions = [];
                                    break;
                                default:
                                    $videoURLs['setThumbUrl169'] = $videoURLs['setThumbUrl'] = $json['poster'];
                                    $mediaDefinitions = $json['mediaDefinition'];
                                    break;
                            }

                            foreach ($mediaDefinitions as $videoUrl) {
                                if ($site->url === 'https://www.youporn.com')
                                    $videoUrl['videoUrl'] = $site->url . $videoUrl['videoUrl'];

                                if ($videoUrl['format'] === 'hls') {
                                    if (!is_null($proxy)) {
                                        $listResponse = Http::withOptions(
                                            [
                                                'proxy' => $proxy,
                                                'verify' => FALSE
                                            ]
                                        )
                                            ->retry(10, 200)
                                            ->get($videoUrl['videoUrl']);
                                    } else {
                                        try {
                                            $listResponse = Http::retry(10, 200)
                                                ->get($videoUrl['videoUrl']);
                                        } catch (\Illuminate\Http\Client\RequestException $e) {
                                            dump($site->url . $urlTail[0], $videoUrl['videoUrl']);
                                        }
                                    }

                                    if ($listResponse->status() == 200) {
                                        if ($site->url !== 'https://www.pornhub.com') {
                                            if (is_array(json_decode($listResponse->body(), TRUE))) {
                                                foreach (json_decode($listResponse->body(), TRUE) as $realVideoUrl) {
                                                    if (is_array($realVideoUrl['quality']))
                                                        $videoURLs['setVideoHLS'] = $realVideoUrl['videoUrl'];
                                                }
                                            }
                                        } else {
                                            $urlsPath = preg_replace('#[^/]+\.m3u8.+$#', '', $videoUrl['videoUrl']);
                                            $preHLS .= str_replace('index', $urlsPath . 'index', $listResponse->body());
                                        }
                                    }
                                }
                            }

                            if ($site->url === 'https://www.pornhub.com') {
                                $preHLS = preg_replace('/\n#EXTM3U\n/m', '', $preHLS);
                                Storage::disk('public')->put('videos' . DIRECTORY_SEPARATOR . $site->id . DIRECTORY_SEPARATOR . 'temp.m3u8', $preHLS, 'public');
                                $videoURLs['setVideoHLS'] = Storage::disk('public')->url('videos' . DIRECTORY_SEPARATOR . $site->id . DIRECTORY_SEPARATOR . 'temp.m3u8');
                            }
                        }
                        break;
                    default:
                        preg_match_all($downloadLinksLinkPattern, $response, $videoURLs, PREG_PATTERN_ORDER);
                        $videoURLs = $videoURLs[0];
                        break;
                }

                preg_match_all($uploadDatePattern, $response, $uploadDate, PREG_PATTERN_ORDER);

                if (!is_array($uploadDate) || empty($uploadDate[0])) {
                    $uploadDate = '1899-12-30';
                } else {
                    $uploadDate = $uploadDate[0][0];
                    preg_match('/\d{4}-\d{2}-\d{2}/si', $uploadDate, $uploadDateClear);

                    if (is_array($uploadDateClear) && !empty($uploadDateClear[0])) {
                        $uploadDate = $uploadDateClear[0];
                    }
                }

                $time = Carbon::now()->diff($uploadDate . ' 00:00:00');

                if (!empty($videoURLs) && $time->y <= (int)setting('site.max_video_age')) {
                    switch ($site->url) {
                        case 'https://xhamster.com':
                            foreach ($videoURLs as $videoKey => $videoURL) {
                                $videoURL = str_replace('\\', '', $videoURL);
                                $videoURLs[$videoKey] = str_replace(['hls":', 'poster":'], ['setVideoHLS":', 'setThumbUrl":'], $videoURL);

                                if (strpos($videoURL, 'poster') !== FALSE)
                                    $videoURLs[] = str_replace('poster":', 'setThumbUrl169":', $videoURL);
                            }
                            break;
                        case 'https://spankbang.com':
                            foreach ($videoURLs as $videoKey => $videoURL) {
                                $videoURLs[$videoKey] = str_replace(['m3u8:', 'cover_image:', 'thumbnail:'], ['setVideoHLS:', 'setThumbUrl169:', 'setThumbUrl:'], preg_replace('#[\'"]#iu', '', $videoURL));
                            }

                            if (count($videoURLs) < 3) {
                                foreach ($videoURLs as $videoURL) {
                                    if (strpos($videoURL, 'setThumbUrl69') !== FALSE) {
                                        $videoURLs[] = str_replace('setThumbUrl169', 'setThumbUrl', $videoURL);
                                    } elseif (strpos($videoURL, 'setThumbUrl') !== FALSE) {
                                        $videoURLs[] = str_replace('setThumbUrl', 'setThumbUrl169', $videoURL);
                                    }
                                }
                            }
                            break;
                    }

                    if (array_key_exists(0, $videoURLs)) {
                        foreach ($videoURLs as $videoKey => $videoURL) {
                            $videoURL = preg_split($downloadLinksSplitPattern, $videoURL, 0, PREG_SPLIT_NO_EMPTY);
                            $videoURLs[$videoURL[0]] = $videoURL[1];
                            unset($videoURLs[$videoKey]);
                        }
                    }

                    if ($site->url === 'https://www.xvideos.com') {
                        preg_match('%(?<=/)video\d+(?=/)%', $site->url . $urlTail[0], $matchString);

                        if (is_array($matchString) && !empty($matchString[0])) {
                            $row = Videos::where('parsed_from', 'LIKE', '%' . $matchString[0] . '%')
                                ->first();
                        } else {
                            $row = Videos::where('parsed_from', '=', trim($site->url . $urlTail[0]))
                                ->first();
                        }
                    } else {
                        $row = Videos::where('parsed_from', '=', trim($site->url . $urlTail[0]))
                            ->first();
                    }

                    $videoId = 0;
                    $createVTTS = 0;

                    if (!isset($row->id) && array_key_exists('setVideoHLS', $videoURLs)) {
                        $createVTTS = 1;
                        $mp4s = [];
                        $directory = implode(DIRECTORY_SEPARATOR, ['videos', $site->id, $userId, $page]);
                        $zeroDirectory = $directory . '/0';
                        Storage::disk('public')->deleteDirectory($zeroDirectory);

                        if (!is_null($proxy)) {
                            $cmd = 'curl --proxy --compressed --insecure "' . $proxy . '" "' . $videoURLs['setVideoHLS'] . '" -k';
                        } else {
                            $cmd = 'curl --compressed --insecure "' . $videoURLs['setVideoHLS'] . '"';
                        }

                        $contents = ShellCommand::execute($cmd, TRUE);
                        $contents = preg_replace('/^[^#]+/si', '', $contents);
                        $contents = preg_replace($iframesRemovalPattern, '', $contents);
                        $contents = preg_replace('/(?<=m3u8\s)\s*[^#].+/si', '', $contents);

                        if (strpos($contents, '.m3u8') !== FALSE) {
                            preg_match_all($resolutionPattern, $contents, $resolutions);

                            if (!array_key_exists(0, $resolutions) || empty($resolutions[0])) {
                                echo $site->url . $urlTail[0] . "\n";
                            }

                            $resolutions = $resolutions[0];

                            foreach ($resolutions as $key => $resolution) {
                                if (!in_array($resolution, $this->resolutions) && (int)$resolution >= 200) {
                                    $resolutions[$key] = $this->closestNum($resolution, $this->resolutions);
                                } else if ((int)$resolution < 100) {
                                    unset($resolutions[$key]);
                                }
                            }

                            $resolution = (int)max($resolutions);

                            if ($resolution > 360) {
                                $videoURLs['setVideoHLS'] = preg_replace('%:/{3,}%isu', '://', $videoURLs['setVideoHLS']);
                                $parsingPath = preg_replace($falseExtensionPattern, '', $videoURLs['setVideoHLS']);
                                $videoURLParts = parse_url($parsingPath);
                                $pathParts = pathinfo($videoURLParts['path']);
                                $filePath = $zeroDirectory . DIRECTORY_SEPARATOR . uniqid() . '.' . $pathParts['extension'];
                                Storage::disk('public')->makeDirectory($zeroDirectory);

                                preg_match_all('~^[^\#][^\\\]+(?=\\n)~imuU', $contents, $lists);
                                $lists = $lists[0];

                                $filesURL = implode(DIRECTORY_SEPARATOR,  explode(DIRECTORY_SEPARATOR, $videoURLs['setVideoHLS'], -1));
                                $filesPath = implode(DIRECTORY_SEPARATOR,  explode(DIRECTORY_SEPARATOR, $filePath, -1));

                                $chunkPaths = [];
                                $errorsNum = 0;
                                $chunkType = '';

                                foreach ($lists as $listKey => $list) {
                                    if (preg_match('#^https?#iuU', $list)) {
                                        $listURL = $list;
                                    } else {
                                        if (preg_match('#^//(?=[^/])#isu', $list)) {
                                            $listURL = 'https:' . $list;
                                        } else {
                                            $listParts = pathinfo($list);

                                            if (array_key_exists('dirname', $listParts) && $listParts['dirname'] !== '.') {
                                                $filesURLParts = parse_url($filesURL);

                                                if (preg_match('#^/#iuU', $list)) {
                                                    $listURL = str_replace($filesURLParts['path'], '', $filesURL) . (strpos($list, DIRECTORY_SEPARATOR) === FALSE ? DIRECTORY_SEPARATOR : '') . $list;
                                                } else {
                                                    $listURL = $filesURL . DIRECTORY_SEPARATOR . $list;
                                                }
                                            } else {
                                                $listURL = $filesURL . (strpos($list, DIRECTORY_SEPARATOR) === FALSE ? DIRECTORY_SEPARATOR : '') . $list;
                                            }
                                        }
                                    }
                                    
                                    $listURLParts = parse_url($listURL);
                                    $listURLPartsPath = pathinfo($listURLParts['path']);
                                    $mp4s[] = $listURL;

                                    if (!is_null($proxy)) {
                                        $listResponse = Http::withOptions(
                                            [
                                                'proxy' => $proxy,
                                                'verify' => FALSE
                                            ]
                                        )
                                            ->retry(10, 200)
                                            ->get($listURL);
                                    } else {
                                        $listResponse = Http::withOptions(
                                            [
                                                'verify' => FALSE
                                            ]
                                        )
                                            ->get($listURL);
                                    }

                                    if ($listResponse->status() == 200) {
                                        $contents = str_replace($list, $listKey . '-' . $listURLPartsPath['basename'], $contents);
                                        $listContents = $listResponse->body();

                                        preg_match_all('~^[^\#][^\\\]+(?=\\n)~imuU', $listContents, $chunks);
                                        $chunks = $chunks[0];

                                        foreach ($chunks as $chunk) {
                                            if (preg_match('#^https?#iuU', $chunk)) {
                                                $chunkURL = $chunk;
                                            } else {
                                                $chunkParts = pathinfo($chunk);

                                                if (array_key_exists('dirname', $chunkParts) && $chunkParts['dirname'] !== '.') {
                                                    $filesURLParts = parse_url($filesURL);

                                                    if (array_key_exists('path', $filesURLParts)) {
                                                        if (preg_match('#^/#iuU', $chunk)) {
                                                            $chunkURL = str_replace($filesURLParts['path'], '', $filesURL) . (strpos($chunk, DIRECTORY_SEPARATOR) === FALSE ? DIRECTORY_SEPARATOR : '') . $chunk;
                                                        } else {
                                                            $chunkURL = $filesURL . DIRECTORY_SEPARATOR . $chunk;
                                                        }
                                                    }
                                                } else {
                                                    if ($site->url === 'https://www.pornhub.com') {
                                                        $urlToPut = preg_replace('#/[^/]+\.m3u8.+$#', '', $listURL);
                                                    } else {
                                                        $urlToPut = $filesURL;
                                                    }

                                                    $chunkURL = $urlToPut . (strpos($chunk, DIRECTORY_SEPARATOR) === FALSE ? DIRECTORY_SEPARATOR : '') . $chunk;
                                                }
                                            }

                                            $chunkURLParts = parse_url($chunkURL);
                                            $chunkURLPartsPath = pathinfo($chunkURLParts['path']);

                                            if (!$chunkType) {
                                                $chunkType = $chunkURLPartsPath['extension'];
                                            }

                                            if (!is_null($proxy)) {
                                                $cCmd = 'curl --proxy "' . $proxy . '" "' . $chunkURL . '" -k >> ' . Storage::disk('public')->path($filesPath . DIRECTORY_SEPARATOR . $listKey . '-' . $chunkURLPartsPath['basename']);
                                            } else {
                                                $cCmd = 'curl "' . $chunkURL . '" >> ' . Storage::disk('public')->path($filesPath . DIRECTORY_SEPARATOR . $listKey . '-' . $chunkURLPartsPath['basename']);
                                            }

                                            $chunkPaths[] = Storage::disk('public')->path($filesPath . DIRECTORY_SEPARATOR . $listKey . '-' . $chunkURLPartsPath['basename']);

                                            $chunkExecResult[] = ShellCommand::execute($cCmd);
                                            $listContents = str_replace($chunk, $listKey . '-' . $chunkURLPartsPath['basename'], $listContents);
                                        }

                                        $chunkExecResult = array_unique($chunkExecResult);

                                        if (count($chunkExecResult) == 1 && $chunkExecResult[0] == 0) {
                                            if ($chunkType == 'm4s') {
                                                if (preg_match('@(?<=#EXT-X-MAP:URI=[\'"])[^\'"]+(?=[\'"])@iuU', $listContents, $mp4GlueURL)) {
                                                    $mp4GlueURL = $mp4GlueURL[0];
                                                } else {
                                                    $mp4GlueURL = '';
                                                }

                                                if ($mp4GlueURL) {
                                                    $mp4GlueURLOrig = $mp4GlueURL;

                                                    if (!preg_match('#^https?#iuU', $mp4GlueURL)) {
                                                        $mp4GlueURLParts = pathinfo($mp4GlueURL);

                                                        if (array_key_exists('dirname', $mp4GlueURLParts) && $mp4GlueURLParts['dirname'] !== '.') {
                                                            $filesURLParts = parse_url($filesURL);

                                                            if (array_key_exists('path', $filesURLParts)) {
                                                                if (preg_match('#^/#iuU', $mp4GlueURL)) {
                                                                    $mp4GlueURL = str_replace($filesURLParts['path'], '', $filesURL) . (strpos($mp4GlueURL, DIRECTORY_SEPARATOR) === FALSE ? DIRECTORY_SEPARATOR : '') . $mp4GlueURL;
                                                                } else {
                                                                    $mp4GlueURL = $filesURL . DIRECTORY_SEPARATOR . $mp4GlueURL;
                                                                }
                                                            }
                                                        } else {
                                                            if ($site->url === 'https://www.pornhub.com') {
                                                                $urlToPut = preg_replace('#/[^/]+\.m3u8.+$#', '', $listURL);
                                                            } else {
                                                                $urlToPut = $filesURL;
                                                            }

                                                            $mp4GlueURL = $urlToPut . (!preg_match('#' . DIRECTORY_SEPARATOR . '$#iu', $mp4GlueURL) ? DIRECTORY_SEPARATOR : '') . $mp4GlueURL;
                                                        }
                                                    }

                                                    $mp4GlueURLParts = parse_url($mp4GlueURL);
                                                    $mp4GlueURLPartsPath = pathinfo($mp4GlueURLParts['path']);

                                                    if (!is_null($proxy)) {
                                                        $cCmd = 'curl --proxy "' . $proxy . '" "' . $mp4GlueURL . '" -k >> ' . Storage::disk('public')->path($filesPath . DIRECTORY_SEPARATOR . $listKey . '-' . $mp4GlueURLParts['basename']);
                                                    } else {
                                                        $cCmd = 'curl "' . $mp4GlueURL . '" >> ' . Storage::disk('public')->path($filesPath . DIRECTORY_SEPARATOR . $listKey . '-' . $mp4GlueURLPartsPath['basename']);
                                                    }

                                                    ShellCommand::execute($cCmd);
                                                    $listContents = str_replace($mp4GlueURLOrig, $listKey . '-' . $mp4GlueURLPartsPath['basename'], $listContents);
                                                }
                                            }

                                            Storage::disk('public')->put($filesPath . DIRECTORY_SEPARATOR . $listKey . '-' . $listURLPartsPath['basename'], preg_replace('#\?.+$#imuU', '', $listContents), 'public');
                                            $mp4s[array_key_last($mp4s)] = $filesPath . DIRECTORY_SEPARATOR . $listKey . '-' . $listURLPartsPath['basename'];

                                            if ($chunkType == 'm4s') {
                                                preg_match_all('@((?<=#EXT-X-MAP:URI=[\'"])[^\'"]+(?=[\'"]))|(^[^#\s]+$)@simu', $listContents, $sourcesList, PREG_PATTERN_ORDER);
                                                $sourcesList = $sourcesList[0];

                                                foreach ($sourcesList as $num => $source) {
                                                    $sourcesList[$num] = Storage::disk('public')->path($filesPath . DIRECTORY_SEPARATOR . $source);
                                                }

                                                $sourcesList = implode(' ', $sourcesList);
                                                $mp4cmd = 'cat ' . $sourcesList . ' >> ' . Storage::disk('public')->path(str_replace('m3u8', 'mp4', $filesPath . DIRECTORY_SEPARATOR . $listKey . '-' . $listURLPartsPath['basename']));
                                                ShellCommand::execute($mp4cmd);

                                                foreach ($chunks as $chunk) {
                                                    if (preg_match('#^https?#iuU', $chunk)) {
                                                        $chunkURL = $chunk;
                                                    } else {
                                                        $chunkParts = pathinfo($chunk);

                                                        if (array_key_exists('dirname', $chunkParts) && $chunkParts['dirname'] !== '.') {
                                                            $filesURLParts = parse_url($filesURL);

                                                            if (array_key_exists('path', $filesURLParts)) {
                                                                if (preg_match('#^/#iuU', $chunk)) {
                                                                    $chunkURL = str_replace($filesURLParts['path'], '', $filesURL) . (strpos($chunk, DIRECTORY_SEPARATOR) === FALSE ? DIRECTORY_SEPARATOR : '') . $chunk;
                                                                } else {
                                                                    $chunkURL = $filesURL . DIRECTORY_SEPARATOR . $chunk;
                                                                }
                                                            }
                                                        } else {
                                                            if ($site->url === 'https://www.pornhub.com') {
                                                                $urlToPut = preg_replace('#/[^/]+\.m3u8.+$#', '', $listURL);
                                                            } else {
                                                                $urlToPut = $filesURL;
                                                            }

                                                            $chunkURL = $urlToPut . (strpos($chunk, DIRECTORY_SEPARATOR) === FALSE ? DIRECTORY_SEPARATOR : '') . $chunk;
                                                        }
                                                    }

                                                    $chunkURLParts = parse_url($chunkURL);
                                                    $chunkURLPartsPath = pathinfo($chunkURLParts['path']);

                                                    Storage::disk('public')->delete($filesPath . DIRECTORY_SEPARATOR . $listKey . '-' . $chunkURLPartsPath['basename']);
                                                }

                                                Storage::disk('public')->delete($filesPath . DIRECTORY_SEPARATOR . $listKey . '-' . $mp4GlueURLPartsPath['basename']);

                                                Storage::disk('public')->delete($filesPath . DIRECTORY_SEPARATOR . $listKey . '-' . $listURLPartsPath['basename']);

                                                $hlsCmd = 'ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -i ' . Storage::disk('public')->path(str_replace('m3u8', 'mp4', $filesPath . DIRECTORY_SEPARATOR . $listKey . '-' . $listURLPartsPath['basename'])) . ' -profile:v baseline -level 3.0 -start_number 0 -hls_time 10 -hls_list_size 0 -f hls ' . Storage::disk('public')->path($filesPath . DIRECTORY_SEPARATOR . $listKey . '-' . $listURLPartsPath['basename']);

                                                while($isConverting = Redis::get('isConverting')) {
                                                    sleep(30);
                                                }

                                                Redis::setex('isConverting', 5400, 1);
                                                ShellCommand::execute($hlsCmd);
                                                Redis::del('isConverting');

                                                if (!Storage::disk('public')->exists($filesPath . DIRECTORY_SEPARATOR . $listKey . '-' . $listURLPartsPath['basename'])) {
                                                    dd($site->url . $urlTail[0], Storage::disk('public')->path($filesPath . DIRECTORY_SEPARATOR . $listKey . '-' . $listURLPartsPath['basename']), 'line 724');
                                                }

                                                $hlsContents = Storage::disk('public')->get($filesPath . DIRECTORY_SEPARATOR . $listKey . '-' . $listURLPartsPath['basename']);

                                                preg_match_all('@^[^#\s]+$@simu', $hlsContents, $chunkPaths, PREG_PATTERN_ORDER);
                                                $chunkPaths = $chunkPaths[0];

                                                foreach ($chunkPaths as $chunkKey => $chunkPath) {
                                                    $chunkPaths[$chunkKey] = Storage::disk('public')->path($filesPath . DIRECTORY_SEPARATOR . $chunkPath);
                                                }
                                            }
                                        } else {
                                            foreach ($chunks as $chunk) {
                                                Storage::disk('public')->delete($filesPath . DIRECTORY_SEPARATOR . $listKey . '-' . $chunkURLPartsPath['basename']);
                                            }
                                            dd('Incomplete chunks');

                                            preg_replace('~\n^#.+$\n' . str_replace('.', '\.', $listKey . '-' . $listURLPartsPath['basename']) . '.*$~imuU', '', $contents);
                                        }
                                    } else {
                                        preg_replace('~\n^#.+$\n' . str_replace('.', '\.', $listKey . '-' . $listURLPartsPath['basename']) . '.*$~imuU', '', $contents);
                                    }
                                }

                                foreach ($chunkPaths as $chunkPath) {
                                    $cpCmd = 'ffprobe -i ' . $chunkPath;
                                    $cpExecResult = ShellCommand::execute($cpCmd, TRUE, TRUE);

                                    if (strpos($cpExecResult, 'Invalid data found when processing input') !== FALSE || strpos($cpExecResult, 'No such file or directory') !== FALSE) {
                                        $errorsNum++;
                                    }
                                }

                                if ($errorsNum > 0) {
                                    exit;
                                }

                                if ($errorsNum === 0) {
                                    Storage::disk('public')->put($filePath, $contents, 'public');
                                    $duration = getDuration('public/' . $filePath);

                                    if ($duration === '0:00') {
                                        Storage::disk('public')->deleteDirectory($zeroDirectory);

                                        $logString['videoStatus'] = 1;
                                        $logString['ourVideoURL'] = '';
                                    } else {
                                        Storage::disk('public')->makeDirectory($zeroDirectory . DIRECTORY_SEPARATOR . 'html');
                                        Storage::disk('public')->put($zeroDirectory . DIRECTORY_SEPARATOR . 'html/original.html', $response, 'public');

                                        $resolution .= 'p';

                                        foreach ($mp4s as $key => $mp4) {
                                            if (strpos($mp4, $filesPath) === FALSE) {
                                                unset($mp4s[$key]);
                                            } elseif (!Storage::exists(Storage::path('public/' . str_replace('m3u8', 'mp4', $mp4)))) {
                                                $mp4cmd = 'ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -i ' . Storage::path('public/') . $mp4 . ' -bsf:a aac_adtstoasc -vcodec copy -c copy -crf 50 ' . Storage::path('public/' . str_replace('m3u8', 'mp4', $mp4));

                                                while($isConverting = Redis::get('isConverting')) {
                                                    sleep(30);
                                                }

                                                Redis::setex('isConverting', 5400, 1);
                                                ShellCommand::execute($mp4cmd);
                                                Redis::del('isConverting');
                                            }
                                        }

                                        if (count($resolutions) != count($mp4s)) {
                                            dd($site->url . $urlTail[0], $resolutions, $mp4s, $contents);
                                        }

                                        $resFiles = array_combine($resolutions, $mp4s);

                                        $framesPath = str_replace(config('filesystems.disks.public.url'), '', pathinfo($mp4, PATHINFO_DIRNAME) . DIRECTORY_SEPARATOR . 'frames');
                                        $thumbPath = str_replace(config('filesystems.disks.public.url'), '', pathinfo($mp4, PATHINFO_DIRNAME) . DIRECTORY_SEPARATOR . 'thumbs');

                                        Storage::disk('public')->makeDirectory($framesPath);
                                        Storage::disk('public')->makeDirectory($thumbPath);

                                        /*
                                        $durationInSeconds =  FFMpeg::fromDisk('public')
                                            ->open($resFiles[(int)$resolution])
                                            ->getDurationInSeconds();
                                        */
                                        $durationInSeconds = round((float)ShellCommand::execute('ffprobe -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 ' . Storage::disk('public')->path($resFiles[(int)$resolution]), TRUE));

                                        if ($durationInSeconds >= 600) {
                                            $interval = 10;
                                        } else {
                                            $interval = 5;
                                        }

                                        $frameDimensions = $this->dimensions[(int)$resolution];

                                        FFMpeg::fromDisk('public')
                                            ->open($resFiles[(int)$resolution])
                                            ->exportFramesByInterval($interval, $frameDimensions['width'], $frameDimensions['height'])
                                            ->toDisk('public')
                                            ->save($framesPath . DIRECTORY_SEPARATOR . '%05d.jpg');

                                        list($realWidth, $realHeight) = getimagesize(Storage::disk('public')->path($framesPath . DIRECTORY_SEPARATOR . '00001.jpg'));

                                        $sizeError = 0;

                                        if ($realWidth < $frameDimensions['width'] && $realHeight < $frameDimensions['height'])
                                            $sizeError = 1;

                                        $realFramesCount = count(Storage::disk('public')->files($framesPath));
                                        $predictedFramesCount = floor($durationInSeconds / $interval);

                                        if ($realFramesCount != $predictedFramesCount || $sizeError) {
                                            foreach (Storage::disk('public')->files($framesPath) as $file)
                                                Storage::disk('public')->delete($file);

                                            while($isConverting = Redis::get('isConverting')) {
                                                sleep(30);
                                            }

                                            Redis::setex('isConverting', 5400, 1);
                                            ShellCommand::execute('ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -i ' . Storage::disk('public')->path(str_replace('m3u8', 'mp4', $mp4)) . ' -r 1/' . $interval . ' ' . Storage::disk('public')->path($framesPath) . '/%05d.jpg');
                                            Redis::del('isConverting');
                                        }

                                        $filterSeconds = [];

                                        foreach (range(0.1, 0.9, 0.08888888) as $multiplier)
                                            $filterSeconds[] = $durationInSeconds * $multiplier;

                                        if (Storage::disk('public')->exists(preg_replace('#\.mp4$#u', '.m3u8', $resFiles[(int)$resolution]))) {
                                            $content = Storage::disk('public')->get(preg_replace('#\.mp4$#u', '.m3u8', $resFiles[(int)$resolution]));

                                            preg_match_all('/(?<=#EXTINF:)\d+(\.\d+)?/i', $content, $times, PREG_PATTERN_ORDER);
                                            $times = $times[0];

                                            if (count($times) >= 12) {
                                                preg_match_all('/^.+..ts$/im', $content, $files, PREG_PATTERN_ORDER);
                                                $files = $files[0];

                                                $workTimes = [0 => 0.000];
                                                $startMoment = $workTimes[0];

                                                foreach ($times as $time) {
                                                    $startMoment += $time;
                                                    $workTimes[] = $startMoment;
                                                }

                                                unset($workTimes[array_key_last($workTimes)]);

                                                $files = array_combine($workTimes, $files);

                                                foreach ($filterSeconds as $key => $second) {
                                                    $timeToProcess = $this->closestNum($second, $workTimes);
                                                    $fileToProcess = pathinfo($mp4, PATHINFO_DIRNAME) . DIRECTORY_SEPARATOR . $files[(string)$timeToProcess];
                                                    $sizeError = 0;

                                                    try {
                                                        FFMpeg::fromDisk('public')
                                                            ->open($fileToProcess)
                                                            ->getFrameFromSeconds(0)
                                                            ->export()
                                                            ->toDisk('public')
                                                            ->save($thumbPath . DIRECTORY_SEPARATOR . ($key + 1) . '.jpg');
                                                    } catch (\FFMpeg\Exception\RuntimeException $runtimeException) {

                                                        while($isConverting = Redis::get('isConverting')) {
                                                            sleep(30);
                                                        }

                                                        Redis::setex('isConverting', 5400, 1);
                                                        ShellCommand::execute('ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -i ' . Storage::disk('public')->path($fileToProcess) . ' -ss 00:00:00 -frames:v 1 -update true ' . Storage::disk('public')->path($thumbPath . DIRECTORY_SEPARATOR . ($key + 1) . '.jpg'), true);
                                                        Redis::del('isConverting');
                                                    }

                                                    $imagePath = Storage::disk('public')->path($thumbPath . DIRECTORY_SEPARATOR . ($key + 1) . '.jpg');
                                                    $imagePath = str_replace(config('filesystems.disks.public.url') . DIRECTORY_SEPARATOR, '', $imagePath);

                                                    if (!Storage::exists($thumbPath . DIRECTORY_SEPARATOR . ($key + 1) . '.jpg') && !Storage::disk('public')->exists($thumbPath . DIRECTORY_SEPARATOR . ($key + 1) . '.jpg')) {
                                                        dump(
                                                            Storage::exists($thumbPath . DIRECTORY_SEPARATOR . ($key + 1) . '.jpg'),
                                                            $imagePath,
                                                            Storage::disk('public')->exists($thumbPath . DIRECTORY_SEPARATOR . ($key + 1) . '.jpg'),
                                                            'Line 924'
                                                        );
                                                    }

                                                    list($realWidth, $realHeight) = getimagesize($imagePath);

                                                    if ($realWidth < $frameDimensions['width'] && $realHeight < $frameDimensions['height'])
                                                        $sizeError = 1;

                                                    if ($sizeError) {
                                                        Storage::disk('public')->delete($thumbPath . DIRECTORY_SEPARATOR . ($key + 1) . '.jpg');

                                                        while($isConverting = Redis::get('isConverting')) {
                                                            sleep(30);
                                                        }

                                                        Redis::setex('isConverting', 5400, 1);
                                                        ShellCommand::execute('ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -i ' . Storage::disk('public')->path($fileToProcess) . ' -ss 00:00:00 -frames:v 1 -update true ' . Storage::disk('public')->path($thumbPath . DIRECTORY_SEPARATOR . ($key + 1) . '.jpg'));
                                                        Redis::del('isConverting');
                                                    }

                                                    $thumbExtension = 'jpg';
                                                    $thumbRest = $thumbPath . DIRECTORY_SEPARATOR . ($key + 1);

                                                    $img = Image::make(Storage::disk('public')->path($thumbPath . DIRECTORY_SEPARATOR . ($key + 1) . '.jpg'));
                                                    $img
                                                        ->resize(145, 80, function (Constraint $constraint) {
                                                            $constraint->aspectRatio();
                                                        })
                                                        ->stream();

                                                    Storage::disk('public')->put($thumbRest . '_145x80.' . $thumbExtension, $img, 'public');

                                                    $img = Image::make(Storage::disk('public')->path($thumbPath . DIRECTORY_SEPARATOR . ($key + 1) . '.jpg'));
                                                    $img
                                                        ->resize(255, 145, function (Constraint $constraint) {
                                                            $constraint->aspectRatio();
                                                        })
                                                        ->stream();

                                                    Storage::disk('public')->put($thumbRest . '_255x145.' . $thumbExtension, $img, 'public');

                                                    $img = Image::make(Storage::disk('public')->path($thumbPath . DIRECTORY_SEPARATOR . ($key + 1) . '.jpg'));
                                                    $img
                                                        ->resize(205, 100, function (Constraint $constraint) {
                                                            $constraint->aspectRatio();
                                                        })
                                                        ->stream();

                                                    Storage::disk('public')->put($thumbRest . '_205x100.' . $thumbExtension, $img, 'public');

                                                    $img = Image::make(Storage::disk('public')->path($thumbPath . DIRECTORY_SEPARATOR . ($key + 1) . '.jpg'));
                                                    $img
                                                        ->resize(440, 246, function (Constraint $constraint) {
                                                            $constraint->aspectRatio();
                                                        })
                                                        ->stream();

                                                    Storage::disk('public')->put($thumbRest . '_440x246.' . $thumbExtension, $img, 'public');

                                                }
                                            } else {
                                                while($isConverting = Redis::get('isConverting')) {
                                                    sleep(30);
                                                }

                                                Redis::setex('isConverting', 5400, 1);
                                                FFMpeg::fromDisk('public')
                                                    ->open($resFiles[(int)$resolution])
                                                    ->each($filterSeconds, function ($ffmpeg, $second, $key) use ($thumbPath) {
                                                        $ffmpeg
                                                            ->getFrameFromSeconds($second)
                                                            ->export()
                                                            ->toDisk('public')
                                                            ->save($thumbPath . DIRECTORY_SEPARATOR . ($key + 1) . '.jpg');
                                                    });
                                                Redis::del('isConverting');

                                                if (!Storage::exists($thumbPath . DIRECTORY_SEPARATOR . '1.jpg')) {
                                                    dump($site->url . $urlTail[0]);
                                                }

                                                list($realWidth, $realHeight) = getimagesize(Storage::disk('public')->path($thumbPath . DIRECTORY_SEPARATOR . '1.jpg'));

                                                $sizeError = 0;

                                                if ($realWidth < $frameDimensions['width'] && $realHeight < $frameDimensions['height'])
                                                    $sizeError = 1;

                                                if (count(Storage::disk('public')->files($thumbPath)) < 10 || $sizeError) {
                                                    foreach (Storage::disk('public')->files($thumbPath) as $file)
                                                        Storage::disk('public')->delete($file);


                                                    foreach ($filterSeconds as $key => $second) {
                                                        while($isConverting = Redis::get('isConverting')) {
                                                            sleep(30);
                                                        }

                                                        Redis::setex('isConverting', 5400, 1);
                                                        ShellCommand::execute('ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -i ' . Storage::disk('public')->path($resFiles[(int)$resolution]) . ' -ss ' . date('H:i:s', $second) . ' -frames:v 1 -update true ' . Storage::disk('public')->path($thumbPath . DIRECTORY_SEPARATOR . ($key + 1) . '.jpg'));
                                                        Redis::del('isConverting');
                                                    }
                                                }

                                                $thumbsArray = Storage::disk('public')->files($thumbPath);

                                                foreach ($thumbsArray as $thumb) {
                                                    $thumbExtension = pathinfo($thumb, PATHINFO_EXTENSION);
                                                    $thumbRest = str_replace('.' . $thumbExtension, '', $thumb);

                                                    $img = Image::make(Storage::disk('public')->path($thumb));
                                                    $img
                                                        ->resize(145, 80, function (Constraint $constraint) {
                                                            $constraint->aspectRatio();
                                                        })
                                                        ->stream();

                                                    Storage::disk('public')->put($thumbRest . '_145x80.' . $thumbExtension, $img, 'public');

                                                    $img = Image::make(Storage::disk('public')->path($thumb));
                                                    $img
                                                        ->resize(255, 145, function (Constraint $constraint) {
                                                            $constraint->aspectRatio();
                                                        })
                                                        ->stream();

                                                    Storage::disk('public')->put($thumbRest . '_255x145.' . $thumbExtension, $img, 'public');

                                                    $img = Image::make(Storage::disk('public')->path($thumb));
                                                    $img
                                                        ->resize(205, 100, function (Constraint $constraint) {
                                                            $constraint->aspectRatio();
                                                        })
                                                        ->stream();

                                                    Storage::disk('public')->put($thumbRest . '_205x100.' . $thumbExtension, $img, 'public');

                                                    $img = Image::make(Storage::disk('public')->path($thumb));
                                                    $img
                                                        ->resize(440, 246, function (Constraint $constraint) {
                                                            $constraint->aspectRatio();
                                                        })
                                                        ->stream();

                                                    Storage::disk('public')->put($thumbRest . '_440x246.' . $thumbExtension, $img, 'public');
                                                }
                                            }
                                        }

                                        $filterSeconds = [];

                                        foreach (range(0.1, 0.9, 0.1) as $multiplier)
                                            $filterSeconds[] = $durationInSeconds * $multiplier;

                                        $livePreviewPath = pathinfo($resFiles[(int)$resolution], PATHINFO_DIRNAME);

                                        $livePreviewDimensions = $this->dimensions[(int)$resolution];
                                        $scale = $livePreviewDimensions['width'] > $livePreviewDimensions['height'] ? 426 : 240;
                                        $partsPaths = $storagePartsPaths = [];

                                        $content = Storage::disk('public')->get(preg_replace('#\.mp4$#u', '.m3u8', $resFiles[(int)$resolution]));

                                        preg_match_all('/(?<=#EXTINF:)\d+(\.\d+)?/i', $content, $times, PREG_PATTERN_ORDER);
                                        $times = $times[0];

                                        if (count($times) >= 11) {
                                            preg_match_all('/^.+.ts$/im', $content, $files, PREG_PATTERN_ORDER);
                                            $files = $files[0];

                                            $workTimes = [0 => 0.000];
                                            $startMoment = $workTimes[0];

                                            foreach ($times as $time) {
                                                $startMoment += $time;
                                                $workTimes[] = $startMoment;
                                            }

                                            unset($workTimes[array_key_last($workTimes)]);

                                            $files = array_combine($workTimes, $files);

                                            foreach ($filterSeconds as $second) {
                                                $timeToProcess = $this->closestNum($second, $workTimes);
                                                $fileToProcess = $livePreviewPath . DIRECTORY_SEPARATOR . $files[(string)$timeToProcess];

                                                $cmd = 'ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -hide_banner -i ' . Storage::disk('public')->path($fileToProcess) . ' -t 2 -c copy -an ' . Storage::disk('public')->path($livePreviewPath . '/temp' . $second . '.ts');

                                                while($isConverting = Redis::get('isConverting')) {
                                                    sleep(30);
                                                }

                                                Redis::setex('isConverting', 5400, 1);
                                                $res = ShellCommand::execute($cmd);
                                                Redis::del('isConverting');

                                                $partsPaths[] = $livePreviewPath . '/temp' . $second . '.ts';
                                                $storagePartsPaths[] = Storage::disk('public')->path($livePreviewPath . '/temp' . $second . '.ts');
                                            }

                                            $cmd = 'ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -hide_banner -y -i "concat:' . implode('|', $storagePartsPaths) . '" -filter:v scale=' . $scale . ':-1 -async 1 -an ' . Storage::disk('public')->path($livePreviewPath . '/live_preview.mp4');

                                            while($isConverting = Redis::get('isConverting')) {
                                                sleep(30);
                                            }

                                            Redis::setex('isConverting', 5400, 1);
                                            $res = ShellCommand::execute($cmd);
                                            Redis::del('isConverting');
                                        } else {
                                            foreach ($filterSeconds as $second) {
                                                $cmd = 'ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -hide_banner -i ' . Storage::disk('public')->path($resFiles[(int)$resolution]) . ' -ss "' . date('H:i:s', $second) . '" -t 3 -c copy -async 1 -an ' . Storage::disk('public')->path($livePreviewPath . '/temp' . $second . '.ts');

                                                while($isConverting = Redis::get('isConverting')) {
                                                    sleep(30);
                                                }

                                                Redis::setex('isConverting', 5400, 1);
                                                $res = ShellCommand::execute($cmd);
                                                Redis::del('isConverting');

                                                $partsPaths[] = $livePreviewPath . '/temp' . $second . '.ts';
                                                $storagePartsPaths[] = Storage::disk('public')->path($livePreviewPath . '/temp' . $second . '.ts');
                                            }

                                            $cmd = 'ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -hide_banner -y -i "concat:' . implode('|', $storagePartsPaths) . '" -filter:v scale=' . $scale . ':-1 -async 1 -an ' . Storage::disk('public')->path($livePreviewPath . '/live_preview.mp4');

                                            while($isConverting = Redis::get('isConverting')) {
                                                sleep(30);
                                            }

                                            Redis::setex('isConverting', 5400, 1);
                                            $res = ShellCommand::execute($cmd);
                                            Redis::del('isConverting');
                                        }

                                        if (Storage::disk('public')->exists('videos' . DIRECTORY_SEPARATOR . $site->id . DIRECTORY_SEPARATOR . 'temp.m3u8')) {
                                            Storage::disk('public')->delete('videos' . DIRECTORY_SEPARATOR . $site->id . DIRECTORY_SEPARATOR . 'temp.m3u8');
                                        }

                                        Storage::disk('public')->delete($partsPaths);

                                        $dur4Filter = explode(':', $duration);
                                        unset($dur4Filter[(count($dur4Filter) -1)]);

                                        if (count($dur4Filter) === 2)
                                            $dur4Filter[0] *= 60;

                                        $dur4Filter = array_sum($dur4Filter);

                                        $filterDuration = Durations::where('minimal', '<=', $dur4Filter)
                                            ->where('maximal', '>', $dur4Filter)
                                            ->pluck('id')
                                            ->toArray();

                                        $video = new Videos();

                                        preg_match($titlePattern, $response, $title);

                                        $title = html_entity_decode(preg_replace($titleCleanPattern, ' ', trim(strip_tags($title[0]))));

                                        $video->parsed_from = trim($site->url . $urlTail[0]);
                                        $video->title = $title;
                                        $video->slug = Str::slug($video->title);

                                        if (!preg_match('/[a-z]/iu', $video->slug))
                                            $video->slug = Str::slug($video->title, '-', 'zh');

                                        $video->meta_title = $title;
                                        $video->meta_description = $title;
                                        $video->meta_keywords = $title;
                                        $video->resolution = $resolution;
                                        $video->duration = $duration;
                                        $video->filter_duration = $filterDuration[0];
                                        $video->user_id = $userId;
                                        $video->save();

                                        $video->slug = trim($video->slug, " \t\n\r\0\x0B-");
                                        $video->slug = preg_replace('#-{2,}#iu', '#-#', $video->slug);

                                        $video->slug .= '-' . $video->id;

                                        if (preg_match('#^-?\d+$#iu', $video->slug)) {
                                            if (strpos($video->slug, '-') !== FALSE) {
                                                $video->slug = 'untitled' . $video->slug;
                                            } else {
                                                $video->slug = 'untitled-' . $video->slug;
                                            }
                                        }

                                        $video->save();

                                        $video->playlist = str_replace('/0/', DIRECTORY_SEPARATOR . $video->id . DIRECTORY_SEPARATOR, $filePath);

                                        $parsingPath = preg_replace($falseExtensionPattern, '', $videoURLs['setThumbUrl']);
                                        $videoURLParts = parse_url($parsingPath);
                                        $pathParts = pathinfo($videoURLParts['path']);
                                        $filePath = $zeroDirectory . DIRECTORY_SEPARATOR . uniqid() . '.' . $pathParts['extension'];

                                        $previewPosterSource = $thumbPath . DIRECTORY_SEPARATOR . '2.jpg';

                                        Storage::disk('public')->copy($previewPosterSource, $filePath);

                                        $video->preview = str_replace('/0/', DIRECTORY_SEPARATOR . $video->id . DIRECTORY_SEPARATOR, $filePath);

                                        $parsingPath = preg_replace($falseExtensionPattern, '', $videoURLs['setThumbUrl169']);
                                        $videoURLParts = parse_url($parsingPath);
                                        $pathParts = pathinfo($videoURLParts['path']);
                                        $filePath = $zeroDirectory . DIRECTORY_SEPARATOR . uniqid() . '.' . $pathParts['extension'];

                                        Storage::disk('public')->copy($previewPosterSource, $filePath);

                                        $video->poster = str_replace('/0/', DIRECTORY_SEPARATOR . $video->id . DIRECTORY_SEPARATOR, $filePath);

                                        $video->save();

                                        Storage::disk('public')->rename($zeroDirectory, $directory . DIRECTORY_SEPARATOR . $video->id);

                                        $videoId = $video->id;

                                        $logString['videoStatus'] = 0;
                                        $logString['ourVideoURL'] = env('APP_URL') . implode(DIRECTORY_SEPARATOR , ['', 'video', $video->slug]);
                                    }
                                } else {
                                    Storage::disk('public')->deleteDirectory($zeroDirectory);

                                    $logString['videoStatus'] = 1;
                                    $logString['ourVideoURL'] = '';
                                }

                            } else {
                                $logString['videoStatus'] = 'Max. original video resolution is ' . $resolution . 'p and less than 360p. Skipped.';
                                $logString['ourVideoURL'] = '';
                            }
                        } else {
                            $logString['videoStatus'] = 3;
                            $logString['ourVideoURL'] = '';
                        }
                    } else {
                        if (isset($row, $row->id)) {
                            $videoId = $row->id;
                            $logString['videoStatus'] = 4;
                            $logString['ourVideoURL'] = env('APP_URL') . implode(DIRECTORY_SEPARATOR , ['', 'video', $row->slug]);
                        }
                    }

                    if ($videoId !== 0) {
                        $directory = implode(DIRECTORY_SEPARATOR, ['videos', $site->id, $userId, $page, $videoId]);

                        preg_match($categoriesPattern, $response, $categories);

                        if (array_key_exists(0, $categories)){
                            $categories = explode(',', $categories[0]);

                            foreach ($categories as $category_name) {
                                $category_name = str_replace('-', ' ', str_replace('_', ' ', ucfirst($category_name)));

                                $row = Categories::whereRaw('LOWER(category_name) = ?', [mb_strtolower(trim($category_name))])
                                    ->first();

                                if (!empty($row)) {
                                    $categoryId = $row->id;

                                    if ($row->hidden == 1) {
                                        $row->hidden = 0;
                                        $row->save();
                                    }

                                    $videoCategory = new CategoryVideo();
                                    $cvRow = CategoryVideo::where([
                                        ['category_id', '=', (int)$categoryId],
                                        ['video_id', '=', (int)$videoId],
                                    ])
                                        ->first();

                                    if (empty($cvRow)) {
                                        $videoCategory->category_id = (int)$categoryId;
                                        $videoCategory->video_id = $videoId;
                                        $videoCategory->timestamps = false;
                                        $videoCategory->save();
                                    }
                                }
                            }
                        }

                        switch ($site->url) {
                            case 'https://xhamster.com':
                            case 'https://www.redtube.com':
                            case 'https://www.youporn.com':
                                preg_match_all($tagsPattern, $response, $tags);
                                break;
                            default:
                                preg_match($tagsPattern, $response, $tags);
                                break;
                        }

                        if (!empty($tags)) {
                            switch ($site->url) {
                                case 'https://www.xvideos.com':
                                case 'https://www.xnxx.com':
                                    $tags = strip_tags($tags[0], '<li><a>');

                                    if ($site->url === 'https://www.xnxx.com')
                                        $tags = preg_replace($tagsCleanString, '', $tags);

                                    $tags = preg_replace($tagsSplitPattern, $tagsReplaceString, $tags);
                                    $tags = mb_strtolower(str_replace([' ', '&nbsp;'], ['-', ''], trim(html_entity_decode(strip_tags($tags)), " \t\n\r\0\x0B-")), 'UTF-8');
                                    $tags = strip_tags($tags);
                                    $tags = explode('|', $tags);

                                    if ($site->url === 'https://www.xvideos.com')
                                        $tags = array_slice($tags, 2, count($tags) - 4);
                                    break;
                                case 'https://www.pornhub.com':
                                    $tags = $tags[0];
                                    $tags = explode(',', $tags);
                                    break;
                                case 'https://spankbang.com':
                                    $tags = $tags[0];
                                    $tags = strip_tags($tags);
                                    $tags = explode("\n", $tags);
                                    break;
                                case 'https://xhamster.com':
                                case 'https://www.redtube.com':
                                case 'https://www.youporn.com':
                                    $tags = $tags[0];

                                    foreach ($tags as $tagKey => $tag)
                                        $tags[$tagKey] = mb_strtolower(str_replace([' ', '&nbsp;'], ['-', ''], trim(html_entity_decode(strip_tags($tag)), " \t\n\r\0\x0B-")), 'UTF-8');
                                    break;
                            }

                            foreach ($tags as $tag) {
                                $tagModel = new Tags();
                                $row = Tags::where('tag', '=',  trim(html_entity_decode(str_replace('&nbsp;', '', $tag)), " \t\n\r\0\x0B-"))
                                    ->first();

                                if (empty($row)) {
                                    $tagModel->tag = trim(html_entity_decode(str_replace('&nbsp;', '', $tag)), " \t\n\r\0\x0B-");
                                    $tagModel->save();

                                    $tagModel->slug = $tagModel->tag . '-' . $tagModel->id;
                                    $tagModel->save();
                                    $tagId = $tagModel->id;
                                } else {
                                    $tagId = $row['id'];
                                }

                                $videoTag = new TagVideo();
                                $row = TagVideo::where([
                                    ['tag_id', '=', (int)$tagId],
                                    ['video_id', '=', (int)$videoId],
                                ])
                                    ->first();

                                if (empty($row)) {
                                    $videoTag->tag_id = (int)$tagId;
                                    $videoTag->video_id = $videoId;
                                    $videoTag->timestamps = false;
                                    $videoTag->save();
                                }
                            }
                        }

                        switch ($site->url) {
                            case 'https://www.xvideos.com':
                                preg_match_all('%<li[^<>]+class=[\'"]model[\'"][^<>]*><a[^<>]+><span[^<>]+class=[\'"]name[\'"]>[^<>\'"]+</span><span[^<>]+class=[\'"]icon-f icf-check-circle icf-white-fill verified[\'"][^<>]+>%siU', $response, $userNick, PREG_PATTERN_ORDER);
                                $userNick = $userNick[0];

                                if (!empty($userNick)) {
                                    $userNick = $userNick[0];

                                    preg_match_all('/(?<=href=[\'"])[^<>\'"]+(?=[\'"])/siU', $userNick, $userURL, PREG_PATTERN_ORDER);
                                    $userURL = $userURL[0][0];

                                    try {
                                        $usersURLResponse = Http::get($site->url . $userURL);

                                        if ($usersURLResponse->status() == 200) {
                                            $usersURLHtmlForParsing = $usersURLResponse->body();
                                            $worthToProcess = TRUE;
                                        }
                                    } catch (RequestException $requestException) {
                                        $cmd = 'lynx -source -accept_all_cookies "' . $site->url . $userURL . '"';
                                        $usersURLResponse = ShellCommand::execute($cmd, TRUE);

                                        if ($usersURLResponse !== (int)$usersURLResponse && $usersURLResponse !== 0) {
                                            $usersURLHtmlForParsing = $usersURLResponse;
                                            $worthToProcess = TRUE;
                                        }
                                    }

                                    if ($worthToProcess === TRUE) {
                                        $avatarContent = $filename = $userNicks = '';
                                        $userAvatarPattern = '%(?<=src=[\'"])https?://[^\'"]+(?=[\'"]\s+onerror=[\'"]this\.src=)%iuU';
                                        $userNickPattern = '%(?<=<strong class="text-danger">)[^<>]+(?=</strong>)%iuU';
                                        $userNickPattern2 = '%(?<=<h2 class=[\'"]page-title[\'"]>)[^<>]+(?=<span class=[\'"]sub[\'"]>)%iuU';
                                        $emailDomain = 'transferred.' . preg_replace('#https?://#u', '', env('APP_URL'));

                                        $role_id = Role::where('name', '=', 'creator')
                                            ->pluck('id')
                                            ->toArray();

                                        $role_id = $role_id[0];

                                        $usersAvatarsPath = 'users' . DIRECTORY_SEPARATOR . date('FY') . DIRECTORY_SEPARATOR;

                                        preg_match_all($userAvatarPattern, $usersURLHtmlForParsing, $avatarURLs);
                                        $avatarURL = array_unique($avatarURLs[0]);

                                        if (!empty($avatarURL)) {
                                            $avatarURL = $avatarURL[0];

                                            try {
                                                $avatarURLResponse = Http::get($avatarURL);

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

                                        preg_match_all($userNickPattern, $usersURLHtmlForParsing, $userNicks);

                                        if (isset($userNicks[0][0])) {
                                            $userNicks = $userNicks[0][0];
                                        } else {
                                            preg_match_all($userNickPattern2, $usersURLHtmlForParsing, $userNicks);

                                            if (isset($userNicks[0][0]))
                                                $userNicks = $userNicks[0][0];
                                        }

                                        if ($userNicks) {
                                            $user = User::where('name', '=', trim($userNicks))
                                                ->pluck('id')
                                                ->toArray();

                                            if (empty($user)) {
                                                $user = new User();
                                                $user->name = trim($userNicks);
                                                $user->username = str_replace(' ', '_', trim($userNicks));
                                                $user->role_id = $role_id;
                                                $user->email = preg_replace('#[^a-z0-9]+#iu', '-', mb_strtolower($userNicks)) . '@' . $emailDomain;
                                                $user->password = Hash::make(preg_replace('#[^a-z0-9]+#iu', '-', mb_strtolower($userNicks)) . '@' . $emailDomain);
                                                $user->site_id = $site->id;

                                                if ($filename)
                                                    $user->avatar = $filename;

                                                $user->saveOrFail();

                                                $user->slug = Str::slug($user->username);

                                                if (!preg_match('/[a-z]/iu', $user->slug))
                                                    $user->slug = Str::slug($user->username, '-', 'zh');

                                                $user->saveOrFail();

                                                $userId = $user->id;
                                                $user->slug .= '-' . $user->id;

                                                $user->saveOrFail();
                                            } else {
                                                $userId = $user[0];
                                            }

                                            $vuRow = VideosUsers::where([
                                                ['user_id', '=', (int)$userId],
                                                ['video_id', '=', (int)$videoId],
                                            ])
                                                ->first();

                                            if (empty($vuRow)) {
                                                $videoUser = new VideosUsers();

                                                $videoUser->video_id = $videoId;
                                                $videoUser->user_id = $userId;
                                                $videoUser->saveOrFail();
                                            }
                                        }
                                    }
                                }
                                break;
                            case 'https://xhamster.com':
                                preg_match_all('%<li class=[\'"]item-8199e[\'"]>.+</li>%isuU', $response, $preUsers, PREG_PATTERN_ORDER);
                                $preUsers = $preUsers[0];
                                unset($preUsers[0]);

                                foreach ($preUsers as $preUser) {
                                    preg_match('%<i class=[\'"]((xh-icon channel)|(xh-icon creator-amateur))[\'"]></i>%iU', $preUser, $verifyMarker);

                                    if (array_key_exists(0, $verifyMarker)) {
                                        preg_match_all('/(?<=href=[\'"])[^<>\'"]+(?=[\'"])/siU', $preUser, $userURL, PREG_PATTERN_ORDER);
                                        $userURL = $userURL[0][0];

                                        try {
                                            $usersURLResponse = Http::get($userURL);

                                            if ($usersURLResponse->status() == 200) {
                                                $usersURLHtmlForParsing = $usersURLResponse->body();
                                                $worthToProcess = TRUE;
                                            }
                                        } catch (RequestException $requestException) {
                                            $cmd = 'lynx -source -accept_all_cookies "' . $site->url . $userURL . '"';
                                            $usersURLResponse = ShellCommand::execute($cmd, TRUE);

                                            if ($usersURLResponse !== (int)$usersURLResponse && $usersURLResponse !== 0) {
                                                $usersURLHtmlForParsing = $usersURLResponse;
                                                $worthToProcess = TRUE;
                                            }
                                        }

                                        if ($worthToProcess === TRUE) {
                                            $avatarContent = $filename = $userNicks = '';
                                            $userAvatarPattern = '%(?<=<div class=[\'"]landing-info__logo-image[\'"] style=[\'"]background-image: url\(\')[^\'"]+(?=[\'"]\);[\'"]></div>)%iuU';
                                            $userNickPattern = '%<h1[^<>]+>[^<>]+</h1>%iuU';
                                            $emailDomain = preg_replace('#https?://#u', '', env('APP_URL'));

                                            $role_id = Role::where('name', '=', 'creator')
                                                ->pluck('id')
                                                ->toArray();

                                            $role_id = $role_id[0];

                                            $usersAvatarsPath = 'users' . DIRECTORY_SEPARATOR . date('FY') . DIRECTORY_SEPARATOR;

                                            preg_match_all($userAvatarPattern, $usersURLHtmlForParsing, $avatarURLs);
                                            $avatarURL = array_unique($avatarURLs[0]);
                                            $avatarURL = $avatarURL[0];

                                            try {
                                                $avatarURLResponse = Http::get($avatarURL);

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

                                            preg_match_all($userNickPattern, $usersURLHtmlForParsing, $userNicks);

                                            if (isset($userNicks[0][0]))
                                                $userNicks = trim(strip_tags($userNicks[0][0]));

                                            if ($userNicks) {
                                                $user = User::where('name', '=', trim($userNicks))
                                                    ->pluck('id')
                                                    ->toArray();

                                                if (empty($user)) {
                                                    $user = new User();
                                                    $user->name = trim($userNicks);
                                                    $user->username = str_replace(' ', '_', trim($userNicks));
                                                    $user->role_id = $role_id;
                                                    $user->email = preg_replace('#[^a-z0-9]+#iu', '-', mb_strtolower($userNicks)) . '@' . $emailDomain;
                                                    $user->password = Hash::make(preg_replace('#[^a-z0-9]+#iu', '-', mb_strtolower($userNicks)) . '@' . $emailDomain);
                                                    $user->site_id = $site->id;

                                                    if ($filename)
                                                        $user->avatar = $filename;

                                                    $user->saveOrFail();

                                                    $user->slug = Str::slug($user->username);

                                                    if (!preg_match('/[a-z]/iu', $user->slug))
                                                        $user->slug = Str::slug($user->username, '-', 'zh');

                                                    $user->saveOrFail();

                                                    $userId = $user->id;
                                                    $user->slug .= '-' . $user->id;

                                                    $user->saveOrFail();
                                                } else {
                                                    $userId = $user[0];
                                                }

                                                $vuRow = VideosUsers::where([
                                                    ['user_id', '=', (int)$userId],
                                                    ['video_id', '=', (int)$videoId],
                                                ])
                                                    ->first();

                                                if (empty($vuRow)) {
                                                    $videoUser = new VideosUsers();

                                                    $videoUser->video_id = $videoId;
                                                    $videoUser->user_id = $userId;
                                                    $videoUser->saveOrFail();
                                                }
                                            }
                                        }
                                    }
                                    if (!empty($userNick)) {
                                        $userNick = $userNick[0];
                                    }
                                }
                                break;
                        }

                        if ($createVTTS === 1) {
                            if (array_key_exists('videoLabels', $videoURLs)) {
                                $startMonent = '00:00:00.000';
                                $VTTText = "WEBVTT";

                                if (!empty($videoURLs['videoLabels'])) {
                                    $videoLabels = explode(',', $videoURLs['videoLabels']);
                                    foreach ($videoLabels as $videoLabel) {
                                        $videoLabel = explode(':', $videoLabel);
                                        $currentMoment = date('H:i:s.v', $videoLabel[1]);
                                        $VTTText .= "\n\n" . $startMonent . " --> " . $currentMoment . "\n" . $videoLabel[0];
                                        $startMonent = $currentMoment;
                                    }

                                    Storage::disk('public')->put($directory . '/vtts/captions.vtt', $VTTText, 'public');
                                }

                            }

                            $framesPath = str_replace('/0/', DIRECTORY_SEPARATOR . $videoId . DIRECTORY_SEPARATOR, $framesPath);
                            $framesArray = Storage::disk('public')->files($framesPath);

                            sort($framesArray, SORT_NATURAL);

                            list($width, $height) = getimagesize(Storage::disk('public')->path($framesArray[0]));

                            $startMonent = '00:00:00.000';
                            $currentSecond = $interval;
                            $VTTText = "WEBVTT";

                            foreach ($framesArray as $frame) {
                                $frameExtension = pathinfo($frame, PATHINFO_EXTENSION);
                                $frameRest = str_replace('.' . $frameExtension, '', $frame);

                                $img = Image::make(Storage::disk('public')->path($frame));
                                $img
                                    ->resize(($width >= $height ? 100 : 56), ($width < $height ? 56 : 100), function (Constraint $constraint) {
                                        $constraint->aspectRatio();
                                    })
                                    ->stream();

                                Storage::disk('public')->put($frameRest . '_100x56.' . $frameExtension, $img, 'public');

                                $img = Image::make(Storage::disk('public')->path($frame));
                                $img
                                    ->resize(($width >= $height ? 150 : 85), ($width < $height ? 85 : 150), function (Constraint $constraint) {
                                        $constraint->aspectRatio();
                                    })
                                    ->stream();

                                Storage::disk('public')->put($frameRest . '_150x85.' . $frameExtension, $img, 'public');

                                $img = Image::make(Storage::disk('public')->path($frame));
                                $img
                                    ->resize(($width >= $height ? 50 : 30), ($width < $height ? 30 : 50), function (Constraint $constraint) {
                                        $constraint->aspectRatio();
                                    })
                                    ->stream();

                                Storage::disk('public')->put($frameRest . '_50x30.' . $frameExtension, $img, 'public');

                                $img = Image::make(Storage::disk('public')->path($frame));
                                $img
                                    ->resize(($width >= $height ? 440 : 246), ($width < $height ? 246 : 440), function (Constraint $constraint) {
                                        $constraint->aspectRatio();
                                    })
                                    ->stream();

                                Storage::disk('public')->put($frameRest . '_440x246.' . $frameExtension, $img, 'public');

                                $currentMoment = date('H:i:s.v', $currentSecond);
                                $VTTText .= "\n\n" . $startMonent . " --> " . $currentMoment . "\n" .  preg_replace('%^videos%imu', '/videos', preg_replace('%^.*(?=/videos)%imu', '', $frameRest . '_100x56.' . $frameExtension)) . '#xywh=0,0,100,56';
                                $startMonent = $currentMoment;
                                $currentSecond += $interval;
                            }

                            Storage::disk('public')->put($directory . '/vtts/metadata.vtt', $VTTText, 'public');
                        }
                    }
                } else {
                    if (empty($videoURLs)) {
                        $logString['videoStatus'] = 3;
                        $logString['ourVideoURL'] = '';
                    }

                    if ($time->y > (int)setting('site.max_video_age')) {
                        $logString['videoStatus'] = 'Video was originally uploaded at ' . $uploadDate . ', ' . $time->y . ' years ago. Skipped.';
                        $logString['ourVideoURL'] = '';
                    }
                }
            } else {
                $logString['videoStatus'] = 5;
                $logString['ourVideoURL'] = '';
            }

            if (in_array($site->url, ['https://www.xvideos.com', 'https://www.xnxx.com'])) {
                if ($stepCount % $step === 0) {
                    $stepCount = 1;
                } else {
                    $stepCount++;
                }
            }

            Storage::disk('public')->append($logFilePath, implode('^', $logString));
            unset($logString['videoStatus'], $logString['ourVideoURL']);
        }
    }

    public function getShorts($siteId, $videosInfo, $rootTagId, $page, $proxy = NULL)
    {
        if (ini_get('memory_limit') != -1 && ini_get('memory_limit') <= '256M')
            ini_set('memory_limit', '256M');

        $site = ShortsSites::find($siteId);
        $dataForSave = [];

        foreach ($videosInfo as $item) {
            $site = ShortsSites::find($siteId);

            if ($site->enabled === 0) {
                exit;
            }

            $worthToProcess = TRUE;

            if (!array_key_exists('link', $item)) {
                var_dump($item);
                continue;
            }

            switch ($site->url) {
                default:
                    if ($worthToProcess === TRUE) {
                        $slug = '';
                        if (!array_key_exists('title', $item)) {
                            $item['title'] = '&nbsp;';
                        }

                        if ($item['title'] === '&nbsp;') {
                            $slug = 'untitled';
                        } else {
                            $slug = Str::slug($item['title']);

                            if (!preg_match('/[a-z]/iu', $slug))
                                $slug = Str::slug($item['title'], '-', 'zh');
                        }

                        $dataForSave[] = [
                            'title' => $item['title'],
                            'slug' => $slug,
                            'description' => $item['title'],
                            'link' => $item['link'],
                            'parsed_from' => array_key_exists('parsed_from', $item) ? $item['parsed_from'] : $item['link'],
                            'screen' => $item['screen'],
                            'tags' => array_key_exists('tags', $item) ? $item['tags'] : []
                        ];
                    }
                    break;
            }
        }

        if ($site->url == 'https://tik.porn') {
            $step = rand(1, count($dataForSave));
            $stepCount = 1;
        }

        foreach ($dataForSave as $key => $item) {
            if ($site->url == 'https://tik.porn') {
                if ($stepCount % $step === 0) {
                    sleep(rand(600, 1200));
                }
            }

            $deleteVideo = 0;
            $site = ShortsSites::find($siteId);

            if ($site->enabled === 0)
                exit;

            $row = Reels::where('parsed_from', '=', trim($item['parsed_from']))
                ->first();

            if ($site->url == 'https://xxxtik.com' && !$row) {
                $oldHosts = [
                    'cdn.xxxtik.com',
                    ];

                $newHost = 'xcdn.tv/cdn';

                foreach ($oldHosts as $oldHost) {
                    $row = Reels::where('parsed_from', '=', trim(str_replace($newHost, $oldHost, $item['parsed_from'])))
                        ->first();

                    if ($row) {
                        break;
                    }
                }
            }

            $videoId = 0;

            if (!$row) {
                $options = [
                    'curl' => [
                        CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_1,
                    ]
                ];

                $headers = [
                    'Referer' => $site->url,
                ];

                if (!is_null($proxy)) {
                    $options = array_merge($options, [
                        'proxy' => $proxy,
                        'verify' => FALSE,
                    ]);
                }

                try {
                    $videoResponse = Http::withOptions($options)
                        ->withHeaders($headers)
                        ->get(trim($item['link']));
                } catch (RequestException $e) {
                    $videoResponse = NULL;
                }

                if (isset($videoContent))
                    unset($videoContent);

                if ($videoResponse instanceof Response && $videoResponse->status() == 200) {
                    $videoContent = $videoResponse->body();
                } else {
                    $cmd = 'lynx -source -accept_all_cookies "' . trim($item['link']) . '"';
                    $videoResponse = ShellCommand::execute($cmd, TRUE);

                    if ($videoResponse !== (int)$videoResponse && $videoResponse !== 0) {
                        $videoContent = $videoResponse;
                    }
                }

                if (isset($videoContent) && $videoContent) {
                    $posterResponse = Http::withHeaders($headers)
                        ->withOptions($options)
                        //->retry(3, 100)
                        ->get(trim($item['screen']));

                    if (isset($posterContent))
                        unset($posterContent);

                    if ($posterResponse instanceof Response && $posterResponse->status() == 200) {
                        $posterContent = $posterResponse->body();
                    } else {
                        $cmd = 'lynx -source -accept_all_cookies "' . trim($item['screen']) . '"';
                        $posterResponse = ShellCommand::execute($cmd, TRUE);

                        if ($posterResponse !== (int)$posterResponse && $posterResponse !== 0) {
                            $posterContent = $posterResponse;
                        }
                    }

                    if (isset($posterContent) && $posterContent) {
                        $video = new Reels();

                        $title = trim($item['title']) === '&nbsp;' ? trim($item['title']) : htmlspecialchars(trim($item['title']), ENT_QUOTES);

                        $video->parsed_from = trim($item['parsed_from']);
                        $video->title = $title;
                        $video->slug = $item['slug'];
                        $video->reel_path = '';
                        $video->preview = '';
                        $video->save();

                        $video->slug = trim($video->slug, " \t\n\r\0\x0B-");
                        $video->slug = preg_replace('#-{2,}#iu', '#-#', $video->slug);

                        $video->slug .= '-' . $video->id;

                        if (preg_match('#^-?\d+$#iu', $video->slug)) {
                            if (strpos($video->slug, '-') !== FALSE) {
                                $video->slug = 'untitled' . $video->slug;
                            } else {
                                $video->slug = 'untitled-' . $video->slug;
                            }
                        }

                        $video->save();

                        $directory = implode(DIRECTORY_SEPARATOR, ['reels', $site->id, date('Y/m/d/H/i/s'), $rootTagId, $page, $video->id]);
                        Storage::disk('public')->makeDirectory($directory);

                        $videoFileName = uniqid();
                        $posterFileName = uniqid();

                        $videoURLParts = parse_url($video->parsed_from);
                        $pathParts = pathinfo($videoURLParts['path']);

                        if (!array_key_exists('extension', $pathParts)) {
                            if (preg_match('/([-\w]+\.)+m((3u8)|(p4))/i', $video->parsed_from, $pathParts['extension'])) {
                                $pathParts['extension'] = $pathParts['extension'][0];
                            } else {
                                dump($video->parsed_from, $videoURLParts, $pathParts);
                            }
                         }

                        $videoPath = $directory . DIRECTORY_SEPARATOR . $videoFileName . '.' . ($pathParts['extension'] === 'm3u8' ? 'mp4' : $pathParts['extension']);

                        $posterURLParts = parse_url($item['screen']);
                        $pathParts = pathinfo($posterURLParts['path']);
                        $posterPath = $directory . DIRECTORY_SEPARATOR . $posterFileName . '.' . $pathParts['extension'];

                        if (strpos(trim($item['link']), '.m3u8') !== false) {
                            if ($site->url === 'https://fikfap.com') {
                                $resolutionPattern = '#(?<=RESOLUTION=)\d+(?=x)#uU';
                            } else {
                                $resolutionPattern = '#(?<=x)\d+$#muU';
                            }

                            preg_match_all($resolutionPattern, $videoContent, $resolutions);

                            if (!empty($resolutions)) {
                                $resolutions = $resolutions[0];

                                foreach ($resolutions as $key => $resolution) {
                                    if (!in_array($resolution, $this->resolutions)) {
                                        $resolutions[$key] = $this->closestNum($resolution, $this->resolutions);
                                    }
                                }

                                $resolution = (int)max($resolutions);

                                $realVideoResponse = Http::withHeaders($headers)
                                    ->withOptions($options)
                                    ->retry(3, 100)
                                    ->get(trim($item['link']));

                                if (isset($videoContent))
                                    unset($videoContent);

                                if ($realVideoResponse instanceof Response && $realVideoResponse->status() == 200) {
                                    $videoContent = $realVideoResponse->body();
                                } else {
                                    $cmd = 'lynx -source -accept_all_cookies "' . trim($item['link']) . '"';
                                    $realVideoResponse = ShellCommand::execute($cmd, TRUE);

                                    if ($realVideoResponse !== (int)$realVideoResponse && $realVideoResponse !== 0) {
                                        $videoContent = $realVideoResponse;
                                    }
                                }
                            } else {
                                unset($resolutions);
                            }

                            if (isset($videoContent) && $videoContent) {
                                $filesURL = implode(DIRECTORY_SEPARATOR,  explode(DIRECTORY_SEPARATOR, trim($item['link']), -1));

                                if (isset($resolution)) {
                                    preg_match('~^' . $resolution . '.+m3u8~imuU', $videoContent, $realVideo);

                                    if (!empty($realVideo)) {
                                        $realVideo = $realVideo[0];
                                    } else {
                                        preg_match_all('~^[^#]+\.m3u8$~imuU', $videoContent, $realVideo, PREG_PATTERN_ORDER);
                                        $realVideo = $realVideo[0][array_key_last($realVideo[0])];
                                    }

                                    $realVideoResponse = Http::withHeaders($headers)
                                        ->withOptions($options)
                                        ->retry(3, 100)
                                        ->get($filesURL . DIRECTORY_SEPARATOR . $realVideo);

                                    if (isset($videoContent))
                                        unset($videoContent);

                                    if ($realVideoResponse instanceof Response && $realVideoResponse->status() == 200) {
                                        $videoContent = $realVideoResponse->body();
                                    } else {
                                        $cmd = 'lynx -source -accept_all_cookies "' . $filesURL . DIRECTORY_SEPARATOR . $realVideo . '"';
                                        $realVideoResponse = ShellCommand::execute($cmd, TRUE);

                                        if ($realVideoResponse !== (int)$realVideoResponse && $realVideoResponse !== 0) {
                                            $videoContent = $realVideoResponse;
                                        }
                                    }

                                    $filesURL = implode(DIRECTORY_SEPARATOR,  explode(DIRECTORY_SEPARATOR, trim($filesURL . DIRECTORY_SEPARATOR . $realVideo), -1));
                                }

                                if (isset($videoContent) && $videoContent) {
                                    preg_match_all('~^[^\#][^\\\]+(?=\\n)~imuU', $videoContent, $chunks);
                                    $chunks = $chunks[0];
                                    $chunkPaths = [];
                                    $chunkType = '';

                                    foreach ($chunks as $chunk) {
                                        if (preg_match('#^https?#iuU', $chunk)) {
                                            $chunkURL = $chunk;
                                        } else {
                                            $chunkParts = pathinfo($chunk);

                                            if (array_key_exists('dirname', $chunkParts) && $chunkParts['dirname'] !== '.') {
                                                $filesURLParts = parse_url($filesURL);

                                                if (array_key_exists('path', $filesURLParts)) {
                                                    if (preg_match('#^/#iuU', $chunk)) {
                                                        $chunkURL = str_replace($filesURLParts['path'], '', $filesURL) . (strpos($chunk, DIRECTORY_SEPARATOR) === FALSE ? DIRECTORY_SEPARATOR : '') . $chunk;
                                                    } else {
                                                        $chunkURL = $filesURL . DIRECTORY_SEPARATOR . $chunk;
                                                    }
                                                }
                                            } else {
                                                $chunkURL = $filesURL . (strpos($chunk, DIRECTORY_SEPARATOR) === FALSE ? DIRECTORY_SEPARATOR : '') . $chunk;
                                            }
                                        }

                                        $chunkURLParts = parse_url($chunkURL);
                                        $chunkURLPartsPath = pathinfo($chunkURLParts['path']);

                                        if (!$chunkType) {
                                            $chunkType = $chunkURLPartsPath['extension'];
                                        }

                                        if (!is_null($proxy)) {
                                            $cCmd = 'curl --proxy "' . $proxy . '" --header "Referer: https://fikfap.com/" " ' . $chunkURL . '" -k >> ' . Storage::disk('public')->path($directory . DIRECTORY_SEPARATOR . $chunkURLPartsPath['basename']);
                                        } else {
                                            $cCmd = 'curl --header "Referer: https://fikfap.com/" "' . $chunkURL . '" >> ' . Storage::disk('public')->path($directory . DIRECTORY_SEPARATOR . $chunkURLPartsPath['basename']);
                                        }

                                        $chunkPaths[] = $directory . DIRECTORY_SEPARATOR . $chunkURLPartsPath['basename'];

                                        $chunkExecResult[] = ShellCommand::execute($cCmd);
                                    }

                                    Storage::disk('public')->put($directory . '/playlist.m3u8', $videoContent, 'public');

                                    $chunkExecResult = array_unique($chunkExecResult);

                                    if (count($chunkExecResult) == 1 && $chunkExecResult[0] == 0) {
                                        if ($chunkType == 'm4s') {
                                            if (preg_match('@(?<=#EXT-X-MAP:URI=[\'"])[^\'"]+(?=[\'"])@iuU', $videoContent, $mp4GlueURL)) {
                                                $mp4GlueURL = $mp4GlueURL[0];
                                            } else {
                                                $mp4GlueURL = '';
                                            }

                                            if ($mp4GlueURL) {
                                                $mp4GlueURLOrig = $mp4GlueURL;

                                                if (!preg_match('#^https?#iuU', $mp4GlueURL)) {
                                                    $mp4GlueURLParts = pathinfo($mp4GlueURL);

                                                    if (array_key_exists('dirname', $mp4GlueURLParts) && $mp4GlueURLParts['dirname'] !== '.') {
                                                        $filesURLParts = parse_url($filesURL);

                                                        if (array_key_exists('path', $filesURLParts)) {
                                                            if (preg_match('#^/#iuU', $mp4GlueURL)) {
                                                                $mp4GlueURL = str_replace($filesURLParts['path'], '', $filesURL) . (strpos($mp4GlueURL, DIRECTORY_SEPARATOR) === FALSE ? DIRECTORY_SEPARATOR : '') . $mp4GlueURL;
                                                            } else {
                                                                $mp4GlueURL = $filesURL . DIRECTORY_SEPARATOR . $mp4GlueURL;
                                                            }
                                                        }
                                                    } else {
                                                        /*if ($site->url === 'https://www.pornhub.com') {
                                                            $urlToPut = preg_replace('#/[^/]+\.m3u8.+$#', '', $listURL);
                                                        } else {*/
                                                            $urlToPut = $filesURL;
                                                        //}

                                                        $mp4GlueURL = $urlToPut . (!preg_match('#' . DIRECTORY_SEPARATOR . '$#iu', $mp4GlueURL) ? DIRECTORY_SEPARATOR : '') . $mp4GlueURL;
                                                    }
                                                }

                                                $mp4GlueURLParts = parse_url($mp4GlueURL);
                                                $mp4GlueURLPartsPath = pathinfo($mp4GlueURLParts['path']);

                                                if (!is_null($proxy)) {
                                                    $cCmd = 'curl --proxy "' . $proxy . '" "' . $mp4GlueURL . '" -k >> ' . Storage::disk('public')->path($directory . DIRECTORY_SEPARATOR . $mp4GlueURLParts['basename']);
                                                } else {
                                                    $cCmd = 'curl "' . $mp4GlueURL . '" >> ' . Storage::disk('public')->path($directory . DIRECTORY_SEPARATOR . $mp4GlueURLPartsPath['basename']);
                                                }

                                                ShellCommand::execute($cCmd);
                                                $videoContent = str_replace($mp4GlueURLOrig, $mp4GlueURLPartsPath['basename'], $videoContent);

                                                if (strpos($videoContent, '403 Forbidden') === FALSE) {
                                                    $deleteVideo = 1;
                                                }
                                            }
                                        }

                                        foreach ($chunks as $chunk) {
                                            Storage::disk('public')->delete($directory . DIRECTORY_SEPARATOR . $chunkURLPartsPath['basename']);
                                        }
                                    }

                                    $mp4cmd = 'ffmpeg -filter_threads ' . env('FFMPEG_THREADS_MAX', 1) . ' -i ' . Storage::disk('public')->path($directory . '/playlist.m3u8') . ' -bsf:a aac_adtstoasc -vcodec copy -c copy -crf 50 ' . Storage::disk('public')->path($directory . DIRECTORY_SEPARATOR . $videoFileName . '.mp4');

                                    while($isConverting = Redis::get('isConverting')) {
                                        sleep(30);
                                    }

                                    Redis::setex('isConverting', 5400, 1);
                                    ShellCommand::execute($mp4cmd);
                                    Redis::del('isConverting');

                                    $chunkPaths[] = $directory . '/playlist.m3u8';

                                    Storage::disk('public')->delete($chunkPaths);
                                } else {
                                    exit;
                                }
                            } else {
                                exit;
                            }
                        } else {
                            Storage::disk('public')->put($videoPath, $videoContent, 'public');
                        }

                        Storage::disk('public')->put($posterPath, $posterContent, 'public');

                        $video->reel_path = $videoPath;
                        $video->preview = $posterPath;
                        $video->save();

                        if (!$video->reel_path || !$video->preview || $deleteVideo == 1) {
                            $video->delete();
                            Storage::disk('public')->delete($directory);
                        } else {
                            $videoId = $video->id;
                        }
                    }
                }
            } else {
                $videoId = $row->id;
            }

            if ($videoId !== 0) {
                if (!empty($item['tags'])) {
                    foreach ($item['tags'] as $tag) {
                        $tagModel = new Tags();
                        $row = Tags::where('tag', '=', mb_strtolower(str_replace([' ', '&nbsp;'], ['-', ''], trim(html_entity_decode($tag['tag']), " \t\n\r\0\x0B-")), 'UTF-8'))
                            ->first();

                        if (empty($row)) {
                            $tagModel->tag =mb_strtolower(str_replace([' ', '&nbsp;'], ['-', ''], trim(html_entity_decode($tag['tag']), " \t\n\r\0\x0B-")), 'UTF-8');
                            $tagModel->save();

                            $tagModel->slug = $tagModel->tag . '-' . $tagModel->id;
                            $tagModel->save();
                            $tagId = $tagModel->id;
                        } else {
                            $tagId = $row['id'];

                            $shownTag = Tags::find($tagId);
                            $shownTag->hidden = 0;
                            $shownTag->save();
                        }

                        $videoTag = new TagReel();
                        $row = TagReel::where([
                            ['tag_id', '=', (int)$tagId],
                            ['reel_id', '=', (int)$videoId],
                        ])
                            ->first();

                        if (empty($row)) {
                            $videoTag->tag_id = (int)$tagId;
                            $videoTag->reel_id = $videoId;
                            $videoTag->timestamps = false;
                            $videoTag->save();
                        }
                    }
                }
            }

            if ($site->url == 'https://tik.porn') {
                if ($stepCount % $step === 0) {
                    $stepCount = 1;
                } else {
                    $stepCount++;
                }
            }
        }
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

    public function getProxies()
    {
        $response = Http::get('https://free-proxy-list.net/');

        if ($response->status() == 200) {
            $proxies = [];

            preg_match('#<tbody[^<>]*>.*</tbody>#iuU', $response->body(), $match);
            preg_match_all('#(?<=<tr>).*(?=</tr>)#iuU', $match[0], $elements, PREG_PATTERN_ORDER);
            $elements = $elements[0];

            foreach ($elements as $key => $element) {
                $element = preg_replace('#>\s*<#iuU', '>|<', $element);
                $element = explode('|', strip_tags($element));

                if ($element[6] === 'yes')
                    $proxies[] = 'https://' . $element[0] . ':' . $element[1];
            }

            return $proxies;
        }
    }
}
