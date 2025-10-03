@php
    use App\Models\CategoriesAggregate;
    use App\Models\CategoriesAggregateReels;
    use App\Models\Reels;
    use App\Models\TagsAggregate;
    use App\Models\Videos;
    use Illuminate\Support\Facades\Redis;

    // The execution of this component takes at least 0.5 seconds

    if (!isset($categoriesList)) {
          $categoriesList = categoriesList(request(), 0, '', 0, FALSE, 'category_name', FALSE);
    }

    $videosCount = getVideosTotal();
    $reelsCount = getReelsTotal();

    if (!isset($type))
        $type = '';

    if (!isset($id))
        $id = 0;

    $leftSideRequest = request()->toArray();
    $created_at = 'all_time';

    if (array_key_exists('created_at', $leftSideRequest))
        $created_at = $leftSideRequest['created_at'];

    if ($id && $type == 'categories') {
        if ($videoIntervalCounts = Redis::get('videoIntervalCounts_' . $id . '_' . $type)) {
            Redis::expire('videoIntervalCounts_' . $id . '_' . $type, setting('site.redis_cache_ttl'));
            $videoIntervalCounts = json_decode($videoIntervalCounts, true);
        } else {
            $videoIntervalCounts = CategoriesAggregate::groupBy('creation_interval')
                ->where('category_id', '=', $id)
                ->selectRaw('creation_interval, SUM(`videos_number`) as videos_number');
    
            if (array_key_exists('duration', $leftSideRequest)) {
                $videoIntervalCounts = $videoIntervalCounts
                    ->whereIn('duration_id', $leftSideRequest['duration']);
            }
    
            if (array_key_exists('resolution', $leftSideRequest)) {
                $videoIntervalCounts = $videoIntervalCounts
                    ->where('resolution', '=', $leftSideRequest['resolution']);
            }
    
            $videoIntervalCounts = $videoIntervalCounts
                ->orderByRaw("FIELD(creation_interval, 'hour', 'today', 'week', 'month', 'year', 'all_time') ASC")
                ->pluck('videos_number', 'creation_interval')
                ->toArray();

            Redis::setex(
                'videoIntervalCounts_' . $id . '_' . $type,
                setting('site.redis_cache_ttl'),
                json_encode($videoIntervalCounts)
                );
        }

        if ($reelIntervalCounts = Redis::get('reelIntervalCounts_' . $id . '_' . $type)) {
            Redis::expire('reelIntervalCounts_' . $id . '_' . $type, setting('site.redis_cache_ttl'));
            $reelIntervalCounts = json_decode($reelIntervalCounts, true);
        } else {
            $reelIntervalCounts = CategoriesAggregateReels::groupBy('creation_interval')
                ->where('category_id', '=', $id)
                ->selectRaw('creation_interval, SUM(`reels_number`) as reels_number')
                ->orderByRaw("FIELD(creation_interval, 'hour', 'today', 'week', 'month', 'year', 'all_time') ASC")
                ->pluck('reels_number', 'creation_interval')
                ->toArray();

            Redis::setex(
                'reelIntervalCounts_' . $id . '_' . $type,
                setting('site.redis_cache_ttl'),
                json_encode($reelIntervalCounts)
                );
        }

        if (isset($videoData, $reelData)) {
            foreach ($videoIntervalCounts as $key => $videoIntervalCount) {
                $videoIntervalCounts[$key] += isset($reelIntervalCounts[$key]) ? $reelIntervalCounts[$key] : 0;
            }
        } elseif (isset($videoData)) {
            unset($reelIntervalCounts);
        } elseif (isset($reelData)) {
            $videoIntervalCounts = $reelIntervalCounts;
        }

        foreach ($videoIntervalCounts as $key => $videoInterval) {
            unset($videoIntervalCounts[$key]);
            $videoIntervalCounts[$key]['videos_number'] = $videoInterval;
        }

        if ($videoDurationCounts = Redis::get('videoDurationCounts_' . $id . '_' . $type)) {
            Redis::expire('videoDurationCounts_' . $id . '_' . $type, setting('site.redis_cache_ttl'));
            $videoDurationCounts = json_decode($videoDurationCounts, true);
        } else {
            $videoDurationCounts = CategoriesAggregate::groupBy('duration_id')
                ->join('durations', 'durations.id', '=', 'duration_id')
                ->where('category_id', '=', $id)
                ->where('creation_interval', '=', $created_at)
                ->selectRaw('durations.id, durations.title, SUM(`videos_number`) as videos_number');
    
            if (array_key_exists('resolution', $leftSideRequest)) {
                $videoDurationCounts = $videoDurationCounts
                    ->where('resolution', '=', $leftSideRequest['resolution']);
            }
    
            $videoDurationCounts = $videoDurationCounts
                ->orderBy('durations.minimal', 'ASC')
                ->get()
                ->toArray();

            Redis::setex(
                'videoDurationCounts_' . $id . '_' . $type,
                setting('site.redis_cache_ttl'),
                json_encode($videoDurationCounts)
                );
        }

        if ($videoResolutionCounts = Redis::get('videoResolutionCounts_' . $id . '_' . $type)) {
            Redis::expire('videoResolutionCounts_' . $id . '_' . $type, setting('site.redis_cache_ttl'));
            $videoResolutionCounts = json_decode($videoResolutionCounts, true);
        } else {
            $videoResolutionCounts = CategoriesAggregate::groupBy('resolution')
                ->where('category_id', '=', $id)
                ->where('creation_interval', '=', $created_at)
                ->selectRaw('resolution, SUM(`videos_number`) as videos_number');
    
            if (array_key_exists('duration', $leftSideRequest)) {
                $videoResolutionCounts = $videoResolutionCounts
                    ->whereIn('duration_id', $leftSideRequest['duration']);
            }
    
            $videoResolutionCounts = $videoResolutionCounts
                ->orderByRaw('CONVERT(resolution, UNSIGNED) ASC')
                ->pluck('videos_number', 'resolution')
                ->toArray();

            Redis::setex(
                'videoResolutionCounts_' . $id . '_' . $type,
                setting('site.redis_cache_ttl'),
                json_encode($videoResolutionCounts)
                );
        }
    } elseif ($id && $type == 'tags') {
        if ($videoIntervalCounts = Redis::get('videoIntervalCounts_' . $id . '_' . $type)) {
            Redis::expire('videoIntervalCounts_' . $id . '_' . $type, setting('site.redis_cache_ttl'));
            $videoIntervalCounts = json_decode($videoIntervalCounts, true);
        } else {
            $videoIntervalCounts = TagsAggregate::groupBy('creation_interval')
                ->where('tag_id', '=', $id)
                ->selectRaw('creation_interval, SUM(`videos_number`) as videos_number');
    
            if (array_key_exists('duration', $leftSideRequest)) {
                $videoIntervalCounts = $videoIntervalCounts
                    ->whereIn('duration_id', $leftSideRequest['duration']);
            }
    
            if (array_key_exists('resolution', $leftSideRequest)) {
                $videoIntervalCounts = $videoIntervalCounts
                    ->where('resolution', '=', $leftSideRequest['resolution']);
            }
    
            $videoIntervalCounts = $videoIntervalCounts
                ->orderByRaw("FIELD(creation_interval, 'hour', 'today', 'week', 'month', 'year', 'all_time') ASC")
                ->pluck('videos_number', 'creation_interval')
                ->toArray();
    
            foreach ($videoIntervalCounts as $key => $videoInterval) {
                unset($videoIntervalCounts[$key]);
                $videoIntervalCounts[$key]['videos_number'] = $videoInterval;
            }

            Redis::setex(
                'videoIntervalCounts_' . $id . '_' . $type,
                setting('site.redis_cache_ttl'),
                json_encode($videoIntervalCounts)
                );
        }

        if ($videoDurationCounts = Redis::get('videoDurationCounts_' . $id . '_' . $type)) {
            Redis::expire('videoDurationCounts_' . $id . '_' . $type, setting('site.redis_cache_ttl'));
            $videoDurationCounts = json_decode($videoDurationCounts, true);
        } else {
            $videoDurationCounts = TagsAggregate::groupBy('duration_id')
                ->join('durations', 'durations.id', '=', 'duration_id')
                ->where('tag_id', '=', $id)
                ->selectRaw('durations.id, durations.title, SUM(`videos_number`) as videos_number');
    
            $videoDurationCounts = $videoDurationCounts
                ->where('creation_interval', '=', $created_at);
    
            if (array_key_exists('resolution', $leftSideRequest)) {
                $videoDurationCounts = $videoDurationCounts
                    ->where('resolution', '=', $leftSideRequest['resolution']);
            }
    
            $videoDurationCounts = $videoDurationCounts
                ->orderBy('durations.minimal', 'ASC')
                ->get()
                ->toArray();

            Redis::setex(
                'videoDurationCounts_' . $id . '_' . $type,
                setting('site.redis_cache_ttl'),
                json_encode($videoDurationCounts)
                );
        }

        if ($videoResolutionCounts = Redis::get('videoResolutionCounts_' . $id . '_' . $type)) {
            Redis::expire('videoResolutionCounts_' . $id . '_' . $type, setting('site.redis_cache_ttl'));
            $videoResolutionCounts = json_decode($videoResolutionCounts, true);
        } else {
            $videoResolutionCounts = TagsAggregate::groupBy('resolution')
                ->where('tag_id', '=', $id)
                ->where('creation_interval', '=', $created_at)
                ->selectRaw('resolution, SUM(`videos_number`) as videos_number');
    
            if (array_key_exists('duration', $leftSideRequest)) {
                $videoResolutionCounts = $videoResolutionCounts
                    ->whereIn('duration_id', $leftSideRequest['duration']);
            }
    
            $videoResolutionCounts = $videoResolutionCounts
                ->orderByRaw('CONVERT(resolution, UNSIGNED) ASC')
                ->pluck('videos_number', 'resolution')
                ->toArray();

            Redis::setex(
                'videoResolutionCounts_' . $id . '_' . $type,
                setting('site.redis_cache_ttl'),
                json_encode($videoResolutionCounts)
                );
        }
    } elseif (!$id && !$type) {
        // Left side section filter Period (here videoInterval) (only for mobile):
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
        
        if (isset($videoData)) {
            $cachedVarNameParts .= '_videoData';
        } elseif (isset($reelData)) {
            $cachedVarNameParts .= '_reelData';
        }
        
        if (array_key_exists('q', $leftSideRequest)) {
            $cachedVarNameParts .= trim($leftSideRequest['q']);
        }

        if (array_key_exists('duration', $leftSideRequest)) {
            $cachedVarNameParts .= '_' . implode('_', $leftSideRequest['duration']);
        }

        if (array_key_exists('resolution', $leftSideRequest)) {
            $cachedVarNameParts .= trim($leftSideRequest['resolution']);
        }

        if ($videoIntervalCounts = Redis::get('videoIntervalCounts' . $cachedVarNameParts)) {
            Redis::expire('videoIntervalCounts' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
            $videoIntervalCounts = json_decode($videoIntervalCounts, true);
        } else {
            $videoIntervalCounts = [];
    
            if (array_key_exists('q', $leftSideRequest)) {
                $title = preg_split('/\s+/siu', trim($leftSideRequest['q']));
    
                foreach ($title as $key => $word) {
                    if (strlen($word) <= 3 && strtolower($word) !== 'sex')
                        unset($title[$key]);
                }
            }
    
            // If this foreach (queries inside) becomes too heavy, try using "UNION ALL":
            foreach ($intervalsDates as $key => $intervalsDate) {
                if (isset($videoData)) {
                    $videoInterval = Videos::where('hidden', '=', 0)
                        ->where('approved', '=', 1);
    
                    if (array_key_exists('duration', $leftSideRequest)) {
                        $videoInterval = $videoInterval
                            ->whereIn('filter_duration', $leftSideRequest['duration']);
                    }
    
                    if (array_key_exists('resolution', $leftSideRequest)) {
                        $videoInterval = $videoInterval
                            ->where('resolution', '=', $leftSideRequest['resolution']);
                    }
                } elseif (isset($reelData)) {
                    $videoInterval = Reels::where('hidden', '=', 0)
                        ->where('approved', '=', 1);
                }
    
                $videoInterval = $videoInterval
                    ->selectRaw("'" . $key . "' as creation_interval, COUNT(`id`) as videos_number");

                if($key !== 'all_time') {
                    $videoInterval = $videoInterval
                        ->where('created_at', '>=', $intervalsDate);
                }

                if (array_key_exists('q', $leftSideRequest) && isset($title) && $title) {
                    $videoInterval = $videoInterval
                        ->where(function ($query) use ($leftSideRequest, $title) {
                            $query
                                // Search by the whole phrase:
                                ->where('title', 'LIKE', '%' . $leftSideRequest['q'] . '%')
                                // Search by individual words from the phrase:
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
    
                $videoInterval = $videoInterval
                    /*->orderBy('created_at', 'DESC')*/
                    ->pluck('videos_number', 'creation_interval')
                    ->toArray();
    
                $videoIntervalCounts[$key]['videos_number'] = $videoInterval[$key];
            }

            Redis::setex(
                'videoIntervalCounts' . $cachedVarNameParts,
                setting('site.redis_cache_ttl'),
                json_encode($videoIntervalCounts)
                );
        }
        
        // Left side section filter Duration:
        if ($videoDurationCounts = Redis::get('videoDurationCounts' . $cachedVarNameParts)) {
            Redis::expire('videoDurationCounts' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
            $videoDurationCounts = json_decode($videoDurationCounts, true);
        } else {
            // The execution of this sql-query takes at least 0.1-0.2 seconds (without the q-subquery):
            $videoDurationCounts = Videos::where('hidden', '=', 0)
                ->where('approved', '=', 1)
                ->where('videos.created_at', '>=', $intervalsDates[$created_at])
                ->join('durations', 'durations.id', '=', 'filter_duration')
                ->selectRaw('durations.id, durations.title, COUNT(`videos`.`id`) as videos_number')
                ->groupBy('filter_duration');
    
            if (array_key_exists('q', $leftSideRequest) && isset($title) && $title) {
                $videoDurationCounts = $videoDurationCounts
                    ->where(function ($query) use ($leftSideRequest, $title) {
                        $query
                            ->where('videos.title', 'LIKE', '%' . $leftSideRequest['q'] . '%')
                            ->orWhere(function ($query2) use ($title) {
                                foreach ($title as $key => $word) {
                                    if ($key === array_key_first($title)) {
                                        $query2
                                            ->where('videos.title', 'LIKE', '%' . $word . '%');
                                    } else {
                                        $query2 = $query2
                                            ->orWhere('videos.title', 'LIKE', '%' . $word . '%');
                                    }
                                }
                            });
                    });
            }
    
            if (array_key_exists('resolution', $leftSideRequest)) {
                $videoDurationCounts = $videoDurationCounts
                    ->where('resolution', '=', $leftSideRequest['resolution']);
            }
    
            $videoDurationCounts = $videoDurationCounts
                ->orderBy('durations.minimal', 'ASC')
                ->get()
                ->toArray();

            Redis::setex(
                'videoDurationCounts' . $cachedVarNameParts,
                setting('site.redis_cache_ttl'),
                json_encode($videoDurationCounts)
                );
        }
        
        // Left side section filter Video quality (here Resolution):
        if ($videoResolutionCounts = Redis::get('videoResolutionCounts' . $cachedVarNameParts)) {
            Redis::expire('videoResolutionCounts' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
            $videoResolutionCounts = json_decode($videoResolutionCounts, true);
        } else {
            // The execution of this sql-query takes at least 0.2-0.3 seconds (without the q-subquery):
            $videoResolutionCounts = Videos::where('hidden', '=', 0)
                ->where('approved', '=', 1)
                ->where('videos.created_at', '>=', $intervalsDates[$created_at])
                ->selectRaw('resolution, COUNT(`id`) as videos_number')
                ->groupBy('resolution');
    
            if (array_key_exists('q', $leftSideRequest) && isset($title) && $title) {
                $videoResolutionCounts = $videoResolutionCounts
                    ->where(function ($query) use ($leftSideRequest, $title) {
                        $query
                            ->where('videos.title', 'LIKE', '%' . $leftSideRequest['q'] . '%')
                            ->orWhere(function ($query2) use ($title) {
                                foreach ($title as $key => $word) {
                                    if ($key === array_key_first($title)) {
                                        $query2
                                            ->where('videos.title', 'LIKE', '%' . $word . '%');
                                    } else {
                                        $query2 = $query2
                                            ->orWhere('videos.title', 'LIKE', '%' . $word . '%');
                                    }
                                }
                            });
                    });
            }
    
            if (array_key_exists('duration', $leftSideRequest)) {
                $videoResolutionCounts = $videoResolutionCounts
                    ->whereIn('filter_duration', $leftSideRequest['duration']);
            }
    
            $videoResolutionCounts = $videoResolutionCounts
                ->orderByRaw('CONVERT(resolution, UNSIGNED) ASC')
                ->pluck('videos_number', 'resolution')
                ->toArray();

            Redis::setex(
                'videoResolutionCounts' . $cachedVarNameParts,
                setting('site.redis_cache_ttl'),
                json_encode($videoResolutionCounts)
                );
        }
    }

    if (array_key_exists('hour', $videoIntervalCounts))
        unset($videoIntervalCounts['hour']);
        //$videoIntervalCounts['hour']['title'] = 'Last hour';

    if (array_key_exists('today', $videoIntervalCounts))
        $videoIntervalCounts['today']['title'] = 'Daily';

    if (array_key_exists('week', $videoIntervalCounts))
        $videoIntervalCounts['week']['title'] = 'Weekly';

    if (array_key_exists('month', $videoIntervalCounts))
        $videoIntervalCounts['month']['title'] = 'Monthly';

    if (array_key_exists('year', $videoIntervalCounts))
        $videoIntervalCounts['year']['title'] = 'Yearly';

    if (array_key_exists('all_time', $videoIntervalCounts))
        $videoIntervalCounts['all_time']['title'] = 'All time';

    $showResetFilters = 0;

    if ((array_key_exists('created_at', $leftSideRequest) && $leftSideRequest['created_at'] !== 'all_time') || (array_key_exists('orderby', $leftSideRequest) && $leftSideRequest['orderby'] !== 'created_at') || (array_key_exists('duration', $leftSideRequest)) || (array_key_exists('resolution', $leftSideRequest))) {
        $showResetFilters = 1;
    }

    foreach ($categoriesList as $category) {
        if($type == $category['type'] && $id == $category['id']) {
            $showResetFilters = 1;
        }
    }
@endphp

@if(!array_key_exists('nodetype', $leftSideRequest))
    <div class="videos-page__left">
        @endif
        @if($showResetFilters == 1)
            <button class="videos-page__reset videos-page__reset--desktop interactive-link--regular" type="button">Reset filters</button>
        @endif
        <div class="videos-page__mobile-scrollable">
            <div class="videos-page__mobile-left-top">
                <h2 class="videos-page__mobile-left-title">Filters</h2>
                <button class="videos-page__mobile-left-close">
                    <img class="videos-page__mobile-left-close--img" src="{{ staticAsset('/images/cross-small.svg') }}" alt="Cross icon button">
                </button>
            </div>
            <div class="videos-page__left-line videos-page__left-line--mobile"></div>
            <div class="videos-page__left-lists">
                <div class="videos-page__left-mobile">
                    <h2 class="videos-page__left-subtitle">Period</h2>
                    <ul class="videos-page__left-list videos-page__left-list--date">
                        @foreach($videoIntervalCounts as $key => $count)
                            {{--
                            @if($count['videos_number'])
                                <li class="videos-page__left-item">
                                    <label class="videos-page__left-input">
                                        <div class="videos-page__inputs-wrapper">
                                            <input class="videos-page__left-other" type="radio" name="created_at" value="{{ $key }}"
                                                @if((array_key_exists('created_at', $leftSideRequest) && $leftSideRequest['created_at'] === $key) ||(!array_key_exists('created_at', $leftSideRequest) && $key === 'all_time'))
                                                    checked
                                                @endif
                                            >
                                            <span class="videos-page__left-span">{{ $count['title'] }}</span>
                                        </div>
                                        <span class="videos-page__left-span">{{ $count['videos_number'] }}</span>
                                    </label>
                                </li>
                            @endif
                            --}}
                            <li class="videos-page__left-item">
                                <label class="videos-page__left-input">
                                    <div class="videos-page__inputs-wrapper">
                                        <input class="videos-page__left-other" type="radio" name="created_at"
                                               value="{{ $key }}"
                                               @if((array_key_exists('created_at', $leftSideRequest) && $leftSideRequest['created_at'] === $key) ||(!array_key_exists('created_at', $leftSideRequest) && $key === 'all_time'))
                                                   checked
                                                @endif
                                        >
                                        <span class="videos-page__left-span">{{ $count['title'] }}</span>
                                    </div>
                                    <span class="videos-page__left-span">{{ $count['videos_number'] }}</span>
                                </label>
                            </li>
                        @endforeach
                    </ul>
                    <div class="videos-page__left-line"></div>
                </div>
                @if (isset($videoData))
                    @if(!empty($videoDurationCounts))
                        <h2 class="videos-page__left-subtitle">Duration</h2>
                        <ul class="videos-page__left-list videos-page__left-list--duration">
                            @foreach($videoDurationCounts as $duration)
                                @if($duration['videos_number'])
                                    <li class="videos-page__left-item">
                                        <label class="videos-page__left-input">
                                            <div class="videos-page__inputs-wrapper">
                                                <input class="videos-page__left-other" type="checkbox" name="duration"
                                                       value="{{ $duration['id'] }}"
                                                       @if(array_key_exists('duration', $leftSideRequest) && array_search($duration['id'], $leftSideRequest['duration']) !== false)
                                                           checked
                                                        @endif
                                                >
                                                <span class="videos-page__left-span">{{ $duration['title'] }}</span>
                                            </div>
                                            <span class="videos-page__left-span">{{ $duration['videos_number'] }}</span>
                                        </label>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                        <div class="videos-page__left-line"></div>
                    @endif
                    @if (!empty($videoResolutionCounts))
                        <h2 class="videos-page__left-subtitle">Video quality</h2>
                        <ul class="videos-page__left-list videos-page__left-list--quality">
                            @foreach($videoResolutionCounts as $resolution => $count)
                                @if($count)
                                    <li class="videos-page__left-item">
                                        <label class="videos-page__left-input">
                                            <div class="videos-page__inputs-wrapper">
                                                <input class="videos-page__left-other" type="radio" name="resolution"
                                                       value="{{ $resolution }}"
                                                       @if(array_key_exists('resolution', $leftSideRequest) && $leftSideRequest['resolution'] == $resolution)
                                                           checked
                                                        @endif
                                                >
                                                @php
                                                    $resolutionOut = $resolution;

                                                    if ((int)$resolution > 1500) {
                                                            $resolutionOut = floor((int)$resolution / 500) . 'K';
                                                    }
                                                @endphp
                                                <span class="videos-page__left-span">{{ $resolutionOut }}</span>
                                            </div>
                                            <span class="videos-page__left-span">{{ $count }}</span>
                                        </label>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                        <div class="videos-page__left-line"></div>
                    @endif
                @endif
                <h2 class="videos-page__left-subtitle">Categories</h2>
                <div class="videos-page__left-filter">
                    <input type="text" id="catTagsListFilter" placeholder="Search" />
                    <img src="{{ staticAsset('/images/loupe-small.svg') }}" alt="Loupe icon">
                </div>
                <div id="categoriesFilteredItemsContainer">
                    <ul class="videos-page__left-list videos-page__left-list--categories" id="categoriesFilteredItems">
                        @foreach ($categoriesList as $category)
                            <li class="videos-page__left-item">
                                <a href="/{{$category['type']}}/{{$category['category_slug']}}"
                                   class="videos-page__left-input">
                                    <div class="videos-page__inputs-wrapper">
                                        <input class="videos-page__left-radio" type="radio" name="{{$category['type']}}"
                                               value="{{$category['id']}}"
                                               @if($type == $category['type'] && $id == $category['id'])
                                                   checked
                                                @endif
                                        >
                                        <div class="videos-page__radio-display"></div>
                                        <span class="videos-page__left-span videos-page__left-span--name">{!!str_replace('-', ' ', ucfirst($category['category_name']))!!}</span>
                                        <input class="videos-page__left-nodetype" type="hidden" name="nodetype"
                                               value="{{$category['type']}}">
                                        <input class="videos-page__left-slug" type="hidden" name="slug"
                                               value="{{$category['category_slug']}}">
                                    </div>
                                    @php
                                        if (isset($videoData, $reelData)) {
                                            $nodeCount = $category['videos_number'] + $category['reels_number'];
                                        } elseif (isset($videoData)) {
                                            $nodeCount = $category['videos_number'];
                                        } elseif (isset($reelData)) {
                                            $nodeCount = $category['reels_number'];
                                        }
                                    @endphp
                                    <span class="videos-page__left-span">{{ $nodeCount }}</span>
                                </a>
                            </li>
                        @endforeach
                        <li class="videos-page__left-item">
                            <a href="/categories/show" class="videos-page__left-input">
                                <div class="videos-page__inputs-wrapper">
                                    <input class="videos-page__left-radio" type="radio" name="categories" value="0"
                                           @if($type == '' && $id == 0)
                                               checked
                                            @endif
                                    >
                                    <span class="videos-page__left-span">All categories</span>
                                    <input class="videos-page__left-nodetype" type="hidden" name="nodetype" value="all">
                                    <div class="videos-page__radio-display"></div>
                                </div>
                                @php
                                    if (isset($videoData, $reelData)) {
                                        $nodeCount = $videosCount + $reelsCount;
                                    } elseif (isset($videoData)) {
                                        $nodeCount = $videosCount;
                                    } elseif (isset($reelData)) {
                                        $nodeCount = $reelsCount;
                                    }
                                @endphp
                                <span class="videos-page__left-span">{{ $nodeCount }}</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <div
                class="videos-page__mobile-left-bottom"
                @if($showResetFilters == 1)
                    style="justify-content: space-between;"
                @endif
        >
            @php
                if (isset($videoData, $reelData, $videoData['total'], $reelData['total'])) {
                    $nodeCount = $videoData['total'] + $reelData['total'];
                } elseif (isset($videoData)) {
                    $nodeCount = $videoData['total'];
                } elseif (isset($reelData)) {
                    $nodeCount = $reelData['total'];
                }
            @endphp
            @if($showResetFilters == 1)
                <button class="videos-page__reset interactive-link--regular" type="button">Reset filters</button>
            @endif
            <p>
                <span>{{ $nodeCount }}</span>
                @if($nodeCount == 1)
                    result
                @else
                    results
                @endif
            </p>
        </div>
        @if(!array_key_exists('nodetype', $leftSideRequest))
    </div>
@endif
