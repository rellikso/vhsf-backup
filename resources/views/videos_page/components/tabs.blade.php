@php
    use App\Models\CategoryReel;
    use App\Models\CategoryVideo;
    use App\Models\Reels;
    use App\Models\TagReel;
    use App\Models\TagVideo;
    use App\Models\Videos;
    use Illuminate\Support\Facades\Redis;
    
    if (!isset($type))
        $type = '';
    
    if (!isset($id))
        $id = 0;
    
    $tabRequest = request()->toArray();
    $created_at = 'all_time';
    
    if (array_key_exists('created_at', $tabRequest))
        $created_at = $tabRequest['created_at'];
    
    if (array_key_exists('q', $tabRequest)) {
        $title = preg_split('/\s+/siu', trim($tabRequest['q']));
    
        foreach ($title as $key => $word) {
            if (strlen($word) <= 3 && strtolower($word) !== 'sex')
                unset($title[$key]);
        }
    }
    
    $created_intervals = [
            'hour',
            'today',
            'week',
            'month',
            'year',
            'all_time',
        ];
    
    $intervalsDates = [];
    
    foreach ($created_intervals as $key) {
        switch ($key) {
          case 'hour':
              $intervalsDates[$key] = date('Y-m-d H:00:00');
              break;
          case 'today':
              $intervalsDates[$key] = date('Y-m-d 00:00:00');
              break;
          case 'week':
              $intervalsDates[$key] = date('Y-m-d 00:00:00', strtotime('this week monday'));
              break;
          case 'month':
              $intervalsDates[$key] = date('Y-m-01 00:00:00');
              break;
          case 'year':
              $intervalsDates[$key] = date('Y-01-01 00:00:00');
              break;
          case 'all_time':
              $intervalsDates[$key] = '1899-12-30 00:00:00';
              break;
        }
    }

    $cachedVarNameParts = '';
    
    if ($id) {
        $cachedVarNameParts .= $id;
    }
    
    if ($type) {
        $cachedVarNameParts .= $type;
    }
    
    if (array_key_exists('q', $tabRequest)) {
        $cachedVarNameParts .= trim($tabRequest['q']);
    }

    if (array_key_exists('duration', $tabRequest)) {
        $cachedVarNameParts .= '_' . implode('_', $tabRequest['duration']);
    }

    if (array_key_exists('resolution', $tabRequest)) {
        $cachedVarNameParts .= trim($tabRequest['resolution']);
    }
    
    if ($id && $type == 'categories') {
        $videosCount = new CategoryVideo();
        $reelsCount = new CategoryReel();
    } elseif ($id && $type == 'tags') {
        $videosCount = new TagVideo();
        $reelsCount = new TagReel();
    } elseif (!$id && !$type) {
        $videosCount = Videos::where('hidden', '=', 0)
            ->where('approved', '=', 1);
        $reelsCount = Reels::where('hidden', '=', 0)
            ->where('approved', '=', 1);
    }
    
    if (array_key_exists('resolution', $tabRequest)) {
        $videosCount = $videosCount
            ->where('resolution', '=', $tabRequest['resolution']);
    }
    
    if (array_key_exists('duration', $tabRequest)) {
        $videosCount = $videosCount
            ->whereIn('filter_duration', $tabRequest['duration']);
    }
    
    
    if (!$id && !$type) {
        $videosCount = $videosCount
            ->where('created_at', '>=', $intervalsDates[$created_at]);
        $reelsCount = $reelsCount
            ->where('created_at', '>=', $intervalsDates[$created_at]);
    
        if (array_key_exists('q', $tabRequest) && isset($title) && $title) {
            $videosCount = $videosCount
                    ->where(function ($query) use ($tabRequest, $title) {
                        $query
                            ->where('title', 'LIKE', '%' . $tabRequest['q'] . '%')
                            ->orWhere(function ($query2) use ($title) {
                                foreach ($title as $key => $word) {
                                    if ($key === array_key_first($title)) {
                                        $query2
                                            ->where('title', 'LIKE', '%' . $word . '%');
                                    } else {
                                        $query2 = $query2
                                            ->orWhere('title', 'LIKE', '%' . $word . '%');
                                    }
                                }
                            });
                    });
    
            $reelsCount = $reelsCount
                ->where(function ($query) use ($tabRequest, $title) {
                    $query
                        ->where('title', 'LIKE', '%' . $tabRequest['q'] . '%')
                        ->orWhere(function ($query2) use ($title) {
                            foreach ($title as $key => $word) {
                                if ($key === array_key_first($title)) {
                                    $query2
                                        ->where('title', 'LIKE', '%' . $word . '%');
                                } else {
                                    $query2 = $query2
                                        ->orWhere('title', 'LIKE', '%' . $word . '%');
                                }
                            }
                        });
                });
        }
    
        if ($videosCount = Redis::get('videosCount' . $cachedVarNameParts)) {
            Redis::expire('videosCount' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
        } else {
            if ($videosCount) {
                $videosCount = $videosCount
                    ->count();
            } else {
                $videosCount = 0;
            }

            Redis::setex('videosCount' . $cachedVarNameParts, setting('site.redis_cache_ttl'), $videosCount);
        }

        if ($reelsCount = Redis::get('reelsCount' . $cachedVarNameParts)) {
            Redis::expire('reelsCount' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
        } else {
            if ($reelsCount) {
                $reelsCount = $reelsCount
                    ->count();
            } else {
                $reelsCount = 0;
            }

            Redis::setex('reelsCount' . $cachedVarNameParts, setting('site.redis_cache_ttl'), $reelsCount);
        }
    } else {
        if ($type === 'categories') {
            $videosCount = $videosCount
                ->join('videos', 'category_videos.video_id', '=', 'videos.id')
                ->where('category_id', '=', $id);
    
            $reelsCount = $reelsCount
                ->join('reels', 'category_reels.reel_id', '=', 'reels.id')
                ->where('category_id', '=', $id);
        } elseif ($type === 'tags') {
            $videosCount = $videosCount
                ->join('videos', 'tag_videos.video_id', '=', 'videos.id')
                  ->where('tag_id', '=', $id);
    
            $reelsCount = $reelsCount
                ->join('reels', 'tag_reels.reel_id', '=', 'reels.id')
                ->where('tag_id', '=', $id);
        }
    
        $videosCount = $videosCount
            ->where('videos.hidden', '=', 0)
            ->where('videos.approved', '=', 1)
            ->where('videos.created_at', '>=', $intervalsDates[$created_at]);
    
        $reelsCount = $reelsCount
            ->where('reels.hidden', '=', 0)
            ->where('reels.approved', '=', 1)
            ->where('reels.created_at', '>=', $intervalsDates[$created_at]);
    
        if (array_key_exists('q', $tabRequest) && isset($title) && $title) {
            $videosCount = $videosCount
                ->where(function ($query) use ($tabRequest, $title) {
                    $query
                        ->where('title', 'LIKE', '%' . $tabRequest['q'] . '%')
                        ->orWhere(function ($query2) use ($title) {
                            foreach ($title as $key => $word) {
                                if ($key === array_key_first($title)) {
                                    $query2
                                        ->where('title', 'LIKE', '%' . $word . '%');
                                } else {
                                    $query2 = $query2
                                        ->orWhere('title', 'LIKE', '%' . $word . '%');
                                }
                            }
                        });
                });
    
            $reelsCount = $reelsCount
                ->where(function ($query) use ($tabRequest, $title) {
                    $query
                        ->where('title', 'LIKE', '%' . $tabRequest['q'] . '%')
                        ->orWhere(function ($query2) use ($title) {
                            foreach ($title as $key => $word) {
                                if ($key === array_key_first($title)) {
                                    $query2
                                        ->where('title', 'LIKE', '%' . $word . '%');
                                } else {
                                    $query2 = $query2
                                        ->orWhere('title', 'LIKE', '%' . $word . '%');
                                }
                            }
                        });
                });
        }
    
        if ($videosCount = Redis::get('videosCount' . $cachedVarNameParts)) {
            Redis::expire('videosCount' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
        } else {
            if ($videosCount) {
                $videosCount = $videosCount
                    ->count();
            } else {
                $videosCount = 0;
            }

            Redis::setex('videosCount' . $cachedVarNameParts, setting('site.redis_cache_ttl'), $videosCount);
        }

        if ($reelsCount = Redis::get('reelsCount' . $cachedVarNameParts)) {
            Redis::expire('reelsCount' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
        } else {
            if ($reelsCount) {
                $reelsCount = $reelsCount
                    ->count();
            } else {
                $reelsCount = 0;
            }

            Redis::setex('reelsCount' . $cachedVarNameParts, setting('site.redis_cache_ttl'), $reelsCount);
        }
    }
    
    $videosCount = viewsFormat((int)$videosCount);
    
    $reelsCount = viewsFormat((int)$reelsCount);
    
    $url = DIRECTORY_SEPARATOR . request()->path();
    
    $urlArr = preg_split('%/((video)|(reel))s%s', $url);
    
    if (count($urlArr) == 1) {
        if (preg_match('%/((((categorie)|(tag))s/[^/]+)|(search))%s', $url, $mainPart)) {
            $urlArr[0] = $mainPart[0];
            $urlArr[1] = str_replace($mainPart[0], '', $url);
        } else {
            $urlArr[] = '';
            $urlArr = array_reverse($urlArr);
        }
    }
    
    $activeTab = [];

    $arRequestPath = explode("/", request()->path());
    $arTabs = ['all', 'reels', 'videos'];
    foreach ($arTabs as $tab) {
        if (preg_match('%' . $tab . '%', $url)) {
            $activeTab[$tab] = ' videos-page__tab--active';
        } else {
            $activeTab[$tab] = ' interactive-link--regular';
        }
    }
    
    if (!array_intersect($arRequestPath, $arTabs))
           $activeTab['all'] = ' videos-page__tab--active';
@endphp

<div class="videos-page__tabs">
    <a class="videos-page__tab{{ $activeTab['all'] }}" href="{!! (!empty(implode('', $urlArr)) ? implode('', $urlArr) : DIRECTORY_SEPARATOR) !!}" id="all">All</a>
    <a class="videos-page__tab{{ $activeTab['reels'] }}" href="{!! implode('/reels', $urlArr) !!}" id="reels">Reels</a>
    <a class="videos-page__tab{{ $activeTab['videos'] }}" href="{!! implode('/videos', $urlArr) !!}" id="videos">Videos</a>
</div>
