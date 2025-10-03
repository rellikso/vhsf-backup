<?php

namespace App\Console\Commands;

use App\Classes\GetVideos;
use App\Classes\ShellCommand;
use App\Models\ExcludedUsers;
use App\Models\ShortsSites;
use App\Models\Tags;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException as IRequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class grab_shorts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:grab_shorts {site}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Grabbing shorts.';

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
        $url = $siteURL = $this->argument('site');

        $site = ShortsSites::where('url', '=', trim($siteURL))
            ->first();

        if ($site->enabled === 0)
            exit;

        if (!empty($site->path))
            $url .= DIRECTORY_SEPARATOR . $site->path;

        switch ($site->url) {
            case 'https://tik.porn':
                $site = ShortsSites::where('url', '=', trim($siteURL))
                    ->first();

                if ($site->enabled === 0)
                    exit;

                $url = str_replace('{{{tikporn_param}}}', setting('admin.tikporn_param'), $url);

                try {
                    $response = Http::withOptions([
                        'curl' => [
                            CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_1,
                        ]
                    ])
                        //->retry(3, 100)
                        ->get($url);
                } catch (RequestException $e) {
                    $response = NULL;
                }

                $tagsForParsing = [];

                if ($response instanceof Response && $response->status() == 200) {
                    $tagsData = json_decode($response->body(), TRUE);

                    foreach ($tagsData['pageProps']['profiles']['data'] as $tag) {
                        $row = Tags::where('tag', '=', $tag['slug'])
                            ->first();

                        if (empty($row)) {
                            $tagModel = new Tags();
                            $tagModel->tag = $tag['slug'];
                            $tagModel->hidden = 1;
                            $tagModel->save();

                            $tagsForParsing[$tagModel->id] = $tagModel->tag;
                        } else {
                            $tagsForParsing[$row->id] = $row->tag;
                        }
                    }

                    foreach (range(2, $tagsData['pageProps']['profiles']['pagination']['totalPages']) as $page) {
                        try {
                            $response = Http::withOptions([
                                'curl' => [
                                    CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_1,
                                ]
                            ])
                                ->retry(3, 100)
                                ->get(str_replace('tags.json', 'tags/page/' . $page . '.json', $url));
                        } catch (RequestException $e) {
                            $response = NULL;
                        }

                        if ($response instanceof Response && $response->status() == 200) {
                            $tagsData = json_decode($response->body(), TRUE);

                            foreach ($tagsData['pageProps']['profiles']['data'] as $tag) {
                                $row = Tags::where('tag', '=', $tag['slug'])
                                    ->first();

                                if (empty($row)) {
                                    $tagModel = new Tags();
                                    $tagModel->tag = $tag['slug'];
                                    $tagModel->hidden = 1;
                                    $tagModel->save();

                                    $tagsForParsing[$tagModel->id] = $tagModel->tag;
                                } else {
                                    $tagsForParsing[$row->id] = $row->tag;
                                }
                            }
                        }
                    }
                } else if ($response->status() == 404) {
                    echo "Try to update TikPorn path parameter in Admin Settings!\n";
                    exit;
                }
                break;
            case 'https://pin.porn':
                $site = ShortsSites::where('url', '=', trim($siteURL))
                    ->first();

                if ($site->enabled === 0)
                    exit;

                $startParam = 1;
                $channels = [];

                try {
                    $response = Http::withOptions([
                        'curl' => [
                            CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_1,
                        ]
                    ])
                        //->retry(3, 100)
                        ->get($site->url . '/api/tagsList/?ipp=350&from_tag=' . $startParam . '&section=');
                } catch (RequestException $e) {
                    $response = NULL;
                }

                if ($response instanceof Response && $response->status() == 200) {
                    $tagsData = json_decode($response->body(), TRUE);
                } else {
                    $cmd = 'lynx -source -accept_all_cookies "' . $site->url . '/api/tagsList/?ipp=350&from_tag=' . $startParam . '&section=' . '"';
                    $response = ShellCommand::execute($cmd, TRUE);

                    if ($response !== (int)$response && $response !== 0) {
                        $tagsData = json_decode($response, TRUE);
                    }
                }

                if (is_array($tagsData) && array_key_exists('data', $tagsData) && array_key_exists('tags', $tagsData['data'][0]) && array_key_exists('page_last', $tagsData)) {
                    foreach ($tagsData['data'] as $tagsDatum) {
                        foreach ($tagsDatum['tags'] as $tag) {
                            $row = Tags::where('tag', '=', str_replace(' ', '-', trim(mb_strtolower($tag['title']))))
                                ->first();

                            if (empty($row)) {
                                $tagModel = new Tags();
                                $tagModel->tag = str_replace(' ', '-', trim(mb_strtolower($tag['title'])));
                                $tagModel->hidden = 1;
                                $tagModel->save();

                                $tagModel->slug = $tagModel->tag . '-' . $tagModel->id;
                                $tagModel->save();
                            }
                        }
                    }

                    foreach (range($startParam + 1, $tagsData['page_last']) as $page) {
                        try {
                            $response = Http::withOptions([
                                'curl' => [
                                    CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_1,
                                ]
                            ])
                                //->retry(3, 100)
                                ->get($site->url . '/api/tagsList/?ipp=350&from_tag=' . $page . '&section=');
                        } catch (RequestException $e) {
                            $response = NULL;
                        }

                        if ($response instanceof Response && $response->status() == 200) {
                            $tagsData = json_decode($response->body(), TRUE);
                        } else {
                            $cmd = 'lynx -source -accept_all_cookies "' . $site->url . '/api/tagsList/?ipp=350&from_tag=' . $startParam . '&section=' . '"';
                            $response = ShellCommand::execute($cmd, TRUE);

                            if ($response !== (int)$response && $response !== 0) {
                                $tagsData = json_decode($response, TRUE);
                            }
                        }

                        if (is_array($tagsData) && array_key_exists('data', $tagsData) && array_key_exists('tags', $tagsData['data'][0]) && array_key_exists('page_last', $tagsData)) {

                            foreach ($tagsData['data'] as $tagsDatum) {
                                foreach ($tagsDatum['tags'] as $tag) {
                                    $row = Tags::where('tag', '=', str_replace(' ', '-', trim(mb_strtolower($tag['title']))))
                                        ->first();

                                    if (empty($row)) {
                                        $tagModel = new Tags();
                                        $tagModel->tag = str_replace(' ', '-', trim(mb_strtolower($tag['title'])));
                                        $tagModel->hidden = 1;
                                        $tagModel->save();

                                        $tagModel->slug = $tagModel->tag . '-' . $tagModel->id;
                                        $tagModel->save();
                                    }
                                }
                            }
                        }
                    }
                }
                break;
            case 'https://fikfap.com':
                $site = ShortsSites::where('url', '=', trim($siteURL))
                    ->first();

                if ($site->enabled === 0)
                    exit;

                $step = 5;

                $url = str_replace('://', '://api.', $url);

                try {
                    try {
                        $response = Http::withHeaders([
                            'Authorization-Anonymous' => setting('admin.fikfap_auth_key'),
                            'Accept-Encoding' => 'gzip, deflate'
                        ])
                            ->retry(3, 100)
                            ->get($url . '/hashtags', [
                                'includePostSamples' => 'true'
                            ]);
                    } catch (ConnectionException $e) {
                        $response = NULL;
                    }
                } catch (RequestException $e) {
                    $response = NULL;
                }

                if ($response instanceof Response && $response->status() == 200) {
                    $tagsData = json_decode($response->body(), TRUE);

                    foreach ($tagsData['hashtags'] as $tagsDatum) {
                        $tag = $tagsDatum['label'];
                        preg_match_all('/[A-Z](?=[a-z])/', trim($tag), $capitals, PREG_PATTERN_ORDER);
                        $capitals = $capitals[0];

                        if (!empty($capitals)) {
                            unset($capitals[0]);

                            foreach ($capitals as $capital)
                                $tag = str_replace($capital, '-' . $capital, $tag);

                            $tag = ltrim(mb_strtolower($tag), '-');
                        }

                        $row = Tags::where('tag', '=', str_replace(' ', '-', trim(mb_strtolower($tag))))
                            ->first();

                        if (empty($row)) {
                            $tagModel = new Tags();
                            $tagModel->tag = str_replace(' ', '-', trim(mb_strtolower($tag)));
                            $tagModel->hidden = 1;
                            $tagModel->save();

                            $tagModel->slug = $tagModel->tag . '-' . $tagModel->id;
                            $tagModel->save();
                        }
                    }
                }
                break;
            case 'https://onlytik.com':
                $site = ShortsSites::where('url', '=', trim($siteURL))
                    ->first();

                if ($site->enabled === 0)
                    exit;

                $startParam = $tagId = 0;
                $step = 10;
                break;
            case 'https://xxxtik.com':
                $site = ShortsSites::where('url', '=', trim($siteURL))
                    ->first();

                if ($site->enabled === 0)
                    exit;

                $startParam = $tagId = 0;
                $step = 50;
                $url = str_replace('://', '://api.', $url);
                break;
        }

        if ($site->url === 'https://tik.porn') {
            $site = ShortsSites::where('url', '=', trim($siteURL))
                ->first();

            if ($site->enabled === 0)
                exit;

            $page = 1;

            $mainGrab = new GetVideos();

            foreach ($tagsForParsing as $id => $tagForParsing) {
                try {
                    $response = Http::withOptions([
                        'curl' => [
                            CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_1,
                        ]
                    ])
                        //->retry(3, 100)
                        ->get(str_replace('tags.json', 'tag/' . $tagForParsing . '.json', $url));
                } catch (RequestException $e) {
                    $response = NULL;
                }

                if ($response instanceof Response && $response->status() == 200) {
                    $reelsData = json_decode($response->body(), TRUE);
                    $reelsData = $reelsData['pageProps']['videos'];

                    if (array_key_exists('data', $reelsData) && !empty($reelsData['data'])) {
                        $videosInfo = [];

                        foreach ($reelsData['data'] as $key => $value) {
                            $site = ShortsSites::where('url', '=', trim($siteURL))
                                ->first();

                            if ($site->enabled === 0)
                                exit;

                            $videosInfo[$key]['title'] = trim(str_replace(' | Tik.Porn', '', $value['metadata']['title']));
                            $videosInfo[$key]['link'] = $value['downloadLink'];
                            $videosInfo[$key]['screen'] = $value['poster'];

                            if (!empty($value['tags'])) {
                                foreach ($value['tags'] as $reelTag) {
                                    $videosInfo[$key]['tags'][]['tag'] = $reelTag['slug'];
                                }
                            } else {
                                $videosInfo[$key]['tags'] = [];
                            }
                        }

                        $mainGrab->getShorts($site->id, $videosInfo, $id, $page);

                        if ($reelsData['pagination']['totalPages'] > 1) {
                            foreach (range(2, $reelsData['pagination']['totalPages']) as $page) {
                                try {
                                    try {
                                        $response = Http::withOptions([
                                            'curl' => [
                                                CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_1,
                                            ]
                                        ])
                                            ->withHeaders([
                                                'Accept-Encoding' => 'gzip, deflate'
                                            ])
                                            ->get(str_replace('tags.json', 'tag/' . $tagForParsing . '/page/' . $page . '.json', $url));
                                    } catch (ConnectionException $e) {
                                        $response = NULL;
                                    }
                                } catch (RequestException $e) {
                                    $response = NULL;
                                }

                                if ($response instanceof Response && $response->status() == 200) {
                                    $reelsData = json_decode($response->body(), TRUE);

                                    if (is_array($reelsData) && array_key_exists('pageProps', $reelsData) && is_array($reelsData['pageProps']) && array_key_exists('videos', $reelsData['pageProps']) && $reelsData['pageProps']['videos']){
                                        $reelsData = $reelsData['pageProps']['videos'];

                                        if (array_key_exists('data', $reelsData) && !empty($reelsData['data'])) {
                                            $videosInfo = [];

                                            foreach ($reelsData['data'] as $key => $value) {
                                                $site = ShortsSites::where('url', '=', trim($siteURL))
                                                    ->first();

                                                if ($site->enabled === 0)
                                                    exit;

                                                $videosInfo[$key]['title'] = trim(str_replace(' | Tik.Porn', '', $value['metadata']['title']));
                                                $videosInfo[$key]['link'] = $value['downloadLink'];
                                                $videosInfo[$key]['screen'] = $value['poster'];

                                                if (!empty($value['tags'])) {
                                                    foreach ($value['tags'] as $tag) {
                                                        $videosInfo[$key]['tags'][]['tag'] = $tag['slug'];
                                                    }
                                                } else {
                                                    $videosInfo[$key]['tags'] = [];
                                                }
                                            }

                                            $mainGrab->getShorts($site->id, $videosInfo, $id, $page);
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        } else {
            $site = ShortsSites::where('url', '=', trim($siteURL))
                ->first();

            if ($site->enabled === 0)
                exit;

            switch ($site->url) {
                case 'https://onlytik.com':
                    $downloadURL = $url;
                    try {
                        $response = Http::withOptions([
                            'curl' => [
                                CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_1,
                            ]
                        ])
                            ->withHeaders([
                                'Accept-Encoding' => 'gzip, deflate'
                            ])
                            //->retry(3, 100)
                            ->post($downloadURL, [
                                'limit' => $step,
                                'offset' => $startParam

                            ]);
                    } catch (RequestException $e) {
                        $response = NULL;
                    }
                    break;
                case 'https://fikfap.com':
                    $downloadURL = $url . '/cached-high-quality/posts';
                    try {
                        $response = Http::withHeaders([
                            'Authorization-Anonymous' => setting('admin.fikfap_auth_key'),
                            'Accept-Encoding' => 'gzip, deflate'
                        ])
                            ->retry(3, 100)
                            ->get($downloadURL, [
                                'amount' => $step
                            ]);
                    } catch (IRequestException $e) {
                        $response = NULL;
                    }
                    break;
                default:
                    try {
                        $downloadURL = $url . $startParam;
                        $response = Http::withOptions([
                            'curl' => [
                                CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_1,
                            ]
                        ])
                            /*->withHeaders([
                                'Accept-Encoding' => 'gzip, deflate'
                            ])
                            ->retry(3, 100)*/
                            ->get($downloadURL);
                    } catch (RequestException $e) {
                        $response = NULL;
                    }
                    break;
            }

            if ($response instanceof Response && $response->status() == 200) {
                $responseJson = json_decode($response->body(), TRUE);
            } else {
                $cmd = 'lynx -source -accept_all_cookies "' . $downloadURL . '"';
                $response = ShellCommand::execute($cmd, TRUE);

                if ($response !== (int)$response && $response !== 0) {
                    $responseJson = json_decode($response, TRUE);
                }
            }

            if ($responseJson) {
                switch ($site->url) {
                    case 'https://pin.porn':
                        $site = ShortsSites::where('url', '=', trim($siteURL))
                            ->first();

                        if ($site->enabled === 0)
                            exit;

                        $channelsData = $responseJson;

                        foreach ($channelsData['data'] as $channelsDatum)
                            $channels[$channelsDatum['id']] = trim($channelsDatum['title']);

                        foreach (range($startParam + 1, $channelsData['page_last']) as $page) {
                            $site = ShortsSites::where('url', '=', trim($siteURL))
                                ->first();

                            if ($site->enabled === 0)
                                exit;

                            try {
                                $response = Http::withOptions([
                                    'curl' => [
                                        CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_1,
                                    ]
                                ])
                                    ->withHeaders([
                                        'Accept-Encoding' => 'gzip, deflate'
                                    ])
                                    //->retry(3, 100)
                                    ->get($url . $page);
                            } catch (IRequestException $e) {
                                $response = NULL;
                            }

                            if ($response instanceof Response && $response->status() == 200) {
                                $channelsData = json_decode($response->body(), TRUE);
                            } else {
                                $cmd = 'lynx -source -accept_all_cookies "' . $url . $page . '"';
                                $response = ShellCommand::execute($cmd, TRUE);

                                if ($response !== (int)$response && $response !== 0) {
                                    $channelsData = json_decode($response, TRUE);
                                }
                            }

                            if ($channelsData) {
                                foreach ($channelsData['data'] as $channelsDatum)
                                    $channels[$channelsDatum['id']] = trim($channelsDatum['title']);
                            }
                        }

                        if (!empty($channels)) {
                            foreach ($channels as $id => $channel) {
                                $site = ShortsSites::where('url', '=', trim($siteURL))
                                    ->first();

                                if ($site->enabled === 0)
                                    exit;

                                $tagModel = new Tags();
                                $row = Tags::where('tag', '=', str_replace(' ', '-', trim(mb_strtolower($channel))))
                                    ->first();

                                if (empty($row)) {
                                    $tagModel->tag = str_replace(' ', '-', trim(mb_strtolower($channel)));
                                    $tagModel->hidden = 1;
                                    $tagModel->save();

                                    $tagModel->slug = $tagModel->tag . '-' . $tagModel->id;
                                    $tagModel->save();
                                }
                            }
                        }

                        $mainGrab = new GetVideos();

                        $tagId = 0;

                        $url = 'https://pin.porn/api/videoInfo/?ipp=30&from_page=';

                        while (1) {
                            if ($site->enabled === 0)
                                exit;

                            try {
                                $response = Http::withOptions([
                                    'curl' => [
                                        CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_1,
                                    ]
                                ])
                                    /*->withHeaders([
                                        'Accept-Encoding' => 'gzip, deflate'
                                    ])
                                    ->retry(3, 100)*/
                                    ->get($url . $startParam);
                            } catch (RequestException $e) {
                                $response = NULL;
                            }

                            if ($response instanceof Response && $response->status() == 200) {
                                $videosInfo = json_decode($response->body(), TRUE);
                            } else {
                                $cmd = 'lynx -source -accept_all_cookies "' . $url . $startParam . '"';
                                $response = ShellCommand::execute($cmd, TRUE);

                                if ($response !== (int)$response && $response !== 0) {
                                    $videosInfo = json_decode($response, TRUE);
                                }
                            }

                            if (is_array($videosInfo) && array_key_exists('data', $videosInfo) && !empty($videosInfo['data'])) {
                                $mainGrab->getShorts($site->id, $videosInfo['data'], $tagId, $startParam);

                                $startParam++;
                            } else {
                                exit;
                            }
                        }

                        break;
                    case 'https://onlytik.com':
                        $site = ShortsSites::where('url', '=', trim($siteURL))
                            ->first();

                        if ($site->enabled === 0)
                            exit;

                        $page = $startParam + 1;

                        $videosInfo = $responseJson;

                        foreach ($videosInfo as $key => $value) {
                            $site = ShortsSites::where('url', '=', trim($siteURL))
                                ->first();

                            if ($site->enabled === 0)
                                exit;

                            $videosInfo[$key]['title'] = 'Untitled';
                            $videosInfo[$key]['link'] = $value['url'];
                            $videosInfo[$key]['screen'] = str_replace(['videos', '.mp4'], ['preview', '.jpg'], $value['url']);

                            preg_match_all('%(?<=#)[^#<]+(?=</)%si', $videosInfo[$key]['desc'], $tags, PREG_PATTERN_ORDER);
                            $tags = $tags[0];

                            if (!empty($tags)) {
                                foreach ($tags as $tag) {
                                    $videosInfo[$key]['tags'][]['tag'] = $tag;
                                }
                            } else {
                                $videosInfo[$key]['tags'] = [];
                            }
                        }

                        $mainGrab = new GetVideos();

                        $mainGrab->getShorts($site->id, $videosInfo, $tagId, $page);

                        $startParam = 0;

                        while (1) {
                            $site = ShortsSites::where('url', '=', trim($siteURL))
                                ->first();

                            if ($site->enabled === 0)
                                exit;

                            if ($page % 500 === 0)
                                $tagId++;

                            $page++;
                            $startParam += $step;

                            try {
                                $whileResponse = Http::withOptions([
                                    'curl' => [
                                        CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_1,
                                    ]
                                ])
                                    ->withHeaders([
                                        'Accept-Encoding' => 'gzip, deflate'
                                    ])
                                    ->post($url, [
                                        'limit' => $step,
                                        'offset' => $startParam

                                    ]);
                            } catch (RequestException $e) {
                                $whileResponse = NULL;
                            }

                            if ($whileResponse instanceof Response && $whileResponse->status() == 200) {
                                $site = ShortsSites::where('url', '=', trim($siteURL))
                                    ->first();

                                if ($site->enabled === 0)
                                    exit;

                                $videosInfo = json_decode($whileResponse->body(), TRUE);

                                foreach ($videosInfo as $key => $value) {
                                    $site = ShortsSites::where('url', '=', trim($siteURL))
                                        ->first();

                                    if ($site->enabled === 0)
                                        exit;

                                    $videosInfo[$key]['title'] = 'Untitled';
                                    $videosInfo[$key]['link'] = $value['url'];
                                    $videosInfo[$key]['screen'] = str_replace(['videos', '.mp4'], ['preview', '.jpg'], $value['url']);

                                    preg_match_all('%(?<=#)[^#<]+(?=</)%si', $videosInfo[$key]['desc'], $tags, PREG_PATTERN_ORDER);
                                    $tags = $tags[0];

                                    if (!empty($tags)) {
                                        foreach ($tags as $tag) {
                                            $videosInfo[$key]['tags'][]['tag'] = $tag;
                                        }
                                    } else {
                                        $videosInfo[$key]['tags'] = [];
                                    }
                                }

                                $mainGrab = new GetVideos();

                                $mainGrab->getShorts($site->id, $videosInfo, $tagId, $page);
                            }
                        }
                        break;
                    case 'https://fikfap.com':
                        $site = ShortsSites::where('url', '=', trim($siteURL))
                            ->first();

                        if ($site->enabled === 0)
                            exit;

                        $mainGrab = new GetVideos();

                        $page = 1;
                        $tagId = 0;

                        $videosInfo = $responseJson;

                        if (!is_null($videosInfo) && !empty($videosInfo)) {
                            foreach ($videosInfo as $key => $value) {
                                $site = ShortsSites::where('url', '=', trim($siteURL))
                                    ->first();

                                if ($site->enabled === 0)
                                    exit;

                                if (array_key_exists('videoStreamUrl', $value)) {
                                    $videosInfo[$key]['title'] = trim($videosInfo[$key]['label']);
                                    $videosInfo[$key]['link'] = $value['videoStreamUrl'];
                                    $videosInfo[$key]['screen'] = $value['thumbnailStreamUrl'];
                                    $videosInfo[$key]['parsed_from'] = 'https://vz-5d293dac-178.b-cdn.net/' . $value['bunnyVideoId'] . '/playlist.m3u8';

                                    $tagsArray = [];

                                    foreach ($videosInfo[$key]['hashtags'] as $key => $hashtag) {
                                        $tag = $hashtag['label'];
                                        preg_match_all('/[A-Z](?=[a-z])/', trim($tag), $capitals, PREG_PATTERN_ORDER);
                                        $capitals = $capitals[0];

                                        if (!empty($capitals)) {
                                            unset($capitals[0]);

                                            foreach ($capitals as $capital)
                                                $tag = str_replace($capital, '-' . $capital, $tag);
                                        }

                                        $tag = ltrim(mb_strtolower($tag), '-');
                                        $tagsArray[$key]['tag'] = $tag;
                                    }

                                    $videosInfo[$key]['tags'] = $tagsArray;
                                }
                            }

                            if (!is_null($videosInfo) && !empty($videosInfo)) {
                                $mainGrab->getShorts($site->id, $videosInfo, $tagId, $page);
                            }

                            $startParam = $videosInfo[array_key_last($videosInfo)]['postId'];
                            $step = 21;

                            while (1) {
                                $site = ShortsSites::where('url', '=', trim($siteURL))
                                    ->first();

                                if ($site->enabled === 0)
                                    exit;

                                try {
                                    try {
                                        $whileResponse = Http::withOptions([
                                            'curl' => [
                                                CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_1,
                                            ]
                                        ])
                                            ->withHeaders([
                                                'Authorization-Anonymous' => setting('admin.fikfap_auth_key'),
                                                'Accept-Encoding' => 'gzip, deflate'
                                            ])
                                            ->retry(3, 100)
                                            ->get($url . '/posts', [
                                                'amount' => $step,
                                                'afterId' => $startParam,
                                                'sort' => 'random'
                                            ]);
                                    } catch (ConnectionException $e) {
                                        $whileResponse = NULL;
                                    }
                                } catch (IRequestException $e) {
                                    $whileResponse = NULL;
                                }

                                if ($whileResponse instanceof Response && $whileResponse->status() == 200) {
                                    $videosInfo = json_decode($whileResponse->body(), TRUE);

                                    if (!is_null($videosInfo) && !empty($videosInfo)) {
                                        foreach ($videosInfo as $key => $value) {
                                            $site = ShortsSites::where('url', '=', trim($siteURL))
                                                ->first();

                                            if ($site->enabled === 0)
                                                exit;

                                            if (array_key_exists('videoStreamUrl', $value)) {
                                                $videosInfo[$key]['title'] = trim($value['label']);
                                                $videosInfo[$key]['link'] = $value['videoStreamUrl'];
                                                $videosInfo[$key]['screen'] = $value['thumbnailStreamUrl'];
                                                $videosInfo[$key]['parsed_from'] = 'https://vz-5d293dac-178.b-cdn.net/' . $value['bunnyVideoId'] . '/playlist.m3u8';

                                                $tagsArray = [];

                                                foreach ($videosInfo[$key]['hashtags'] as $key => $hashtag) {
                                                    $tag = $hashtag['label'];
                                                    preg_match_all('/[A-Z](?=[a-z])/', trim($tag), $capitals, PREG_PATTERN_ORDER);
                                                    $capitals = $capitals[0];

                                                    if (!empty($capitals)) {
                                                        unset($capitals[0]);

                                                        foreach ($capitals as $capital)
                                                            $tag = str_replace($capital, '-' . $capital, $tag);
                                                    }

                                                    $tag = ltrim(mb_strtolower($tag), '-');
                                                    $tagsArray[$key]['tag'] = $tag;
                                                }

                                                $videosInfo[$key]['tags'] = $tagsArray;
                                            } else {
                                                unset($videosInfo[$key]);
                                            }
                                        }

                                        if (!is_null($videosInfo) && !empty($videosInfo)) {
                                            $mainGrab->getShorts($site->id, $videosInfo, $tagId, $page);

                                            if ($page % 500 === 0)
                                                $tagId++;

                                            $page++;
                                        } else {
                                            exit;
                                        }
                                    } else {
                                        exit;
                                    }
                                }
                            }
                        }
                        break;
                    case 'https://xxxtik.com':
                        $site = ShortsSites::where('url', '=', trim($siteURL))
                            ->first();

                        if ($site->enabled === 0)
                            exit;

                        $page = $startParam + 1;
                        $videosInfo = [];

                        $receivedData = $responseJson;

                        if (array_key_exists('data', $receivedData) && !empty($receivedData['data'])) {
                            if (array_key_exists('posts', $receivedData['data']) && !empty($receivedData['data']['posts'])) {
                                $receivedData = $receivedData['data']['posts'];

                                foreach ($receivedData as $value) {
                                    foreach ($value['tags'] as $key => $tag)
                                        $value['tags'][$key]['tag'] = $tag['name'];

                                    $videosInfo[] = [
                                        'title' => 'Untitled',
                                        'link' => 'https://xcdn.tv/cdn/production/media/0312/' . $value['uid'] . '/master.m3u8',
                                        'screen' => 'https://xcdn.tv/cdn/production/media/0312/' . $value['uid'] . '/thumbnail.webp',
                                        'tags' => $value['tags']
                                    ];
                                }

                                $mainGrab = new GetVideos();

                                $mainGrab->getShorts($site->id, $videosInfo, $tagId, $page);

                                while (1) {
                                    $site = ShortsSites::where('url', '=', trim($siteURL))
                                        ->first();

                                    if ($site->enabled === 0)
                                        exit;

                                    if ($page % 10 === 0)
                                        $tagId++;

                                    $page++;
                                    $startParam += $step;
                                    $videosInfo = [];
                                    try {
                                        $whileResponse = Http::withOptions([
                                            'curl' => [
                                                CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_1,
                                            ]
                                        ])
                                            ->withHeaders([
                                                'Accept-Encoding' => 'gzip, deflate'
                                            ])
                                            ->get($url . $startParam);
                                    } catch (RequestException $e) {
                                        $whileResponse = NULL;
                                    }

                                    if ($whileResponse instanceof Response && $whileResponse->status() == 200) {
                                        $receivedData = json_decode($whileResponse->body(), TRUE);

                                        if (array_key_exists('data', $receivedData) && !empty($receivedData['data'])) {
                                            if (array_key_exists('posts', $receivedData['data']) && !empty($receivedData['data']['posts'])) {
                                                $receivedData = $receivedData['data']['posts'];

                                                foreach ($receivedData as $value) {
                                                    foreach ($value['tags'] as $key => $tag)
                                                        $value['tags'][$key]['tag'] = $tag['name'];

                                                    $videosInfo[] = [
                                                        'title' => 'Untitled',
                                                        'link' => 'https://xcdn.tv/cdn/production/media/0312/' . $value['uid'] . '/master.m3u8',
                                                        'screen' => 'https://xcdn.tv/cdn/production/media/0312/' . $value['uid'] . '/thumbnail.webp',
                                                        'tags' => $value['tags']
                                                    ];
                                                }

                                                $mainGrab = new GetVideos();

                                                $mainGrab->getShorts($site->id, $videosInfo, $tagId, $page);
                                            } else {
                                                exit;
                                            }
                                        } else {
                                            exit;
                                        }
                                    }
                                }
                            }
                        }
                        break;
                }
            }
        }
    }
}
