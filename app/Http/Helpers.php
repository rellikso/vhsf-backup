<?php

use App\Models\Categories;
use App\Models\CategoryVideo;
use App\Models\Tags;
use App\Models\Reels;
use App\Models\Videos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use App\Actions\Categories as ActionsCategories;

if (!function_exists('categoriesList')) {
  function categoriesList (Request $request, $id = 0, $type = '', $limit = 0, $shuffle = FALSE, $orderBy = 'category_name', $needRealPreviews = TRUE) {
      $sortOrder = $orderBy == 'category_name' ? 'asc' : 'desc';
      $cachedVarNameParts = 'categoryData_';

      if (!is_null($request->filter) && strlen($request->filter) > 2) {
        $title = preg_split('/\s+/siu', trim($request->filter));

        foreach ($title as $key => $word) {
          if (strlen($word) <= 2)
            unset($title[$key]);
        }

        $cachedVarNameParts .= $request->filter;

          if($categoryData = Redis::get($cachedVarNameParts)) {
              Redis::expire($cachedVarNameParts, setting('site.redis_cache_ttl'));
              $categoryData = json_decode($categoryData, TRUE);
          } else {
              $categoryData = Categories::where('hidden', '=', 0)
                  ->select(['id', 'category_name', 'category_slug', 'seo_slug', DB::raw('\'categories\' AS type'), 'videos_number', 'reels_number'])
                  ->where('category_name', 'LIKE', "%{$request->filter}%")
                  ->where(function ($query) use ($title) {
                      foreach ($title as $key => $word) {
                          if ($key === array_key_first($title)) {
                              $query
                                  ->where('category_name', 'LIKE', '%' . $word . '%');
                          } else {
                              $query = $query
                                  ->orWhere('category_name', 'LIKE', '%' . $word . '%');
                          }
                      }
                  })
                  ->orderBy($orderBy, $sortOrder);

              if ($orderBy != 'category_name') {
                  $categoryData = $categoryData
                      ->orderBy('category_name', 'asc');
              }

              $categoryData = $categoryData
                  ->get()
                  ->toArray();

              foreach ($categoryData as $key => $value) {
                  if ($value['seo_slug']) {
                      $categoryData[$key]['category_slug'] = $value['seo_slug'];
                  }

                  unset($categoryData[$key]['seo_slug']);
              }

              Redis::setex($cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($categoryData));
          }

        /*$tagData = Tags::where('hidden', '=', 0)
            ->select(['id', DB::raw('tag AS category_name'), DB::raw('slug AS category_slug'), DB::raw('\'tags\' AS type'), 'videos_number', 'reels_number'])
            ->where('tag', 'LIKE', '%' . str_replace(' ', '-', $request->filter) . '%')
            ->orWhere(function ($query) use ($title) {
                foreach ($title as $key => $word) {
                    if ($key === array_key_first($title)) {
                        $query
                            ->where('tag', 'LIKE', '%' . $word . '%');
                    } else {
                        $query = $query
                            ->orWhere('tag', 'LIKE', '%' . $word . '%');
                    }
                }
            })
            ->orderBy('tag', 'ASC')
            ->get()
            ->toArray();

        $categoryData = array_merge($categoryData, $tagData);*/
      } else {
          if (!$request->has('initiator')) {
              $initiator = 'catTagsListFilter';
          } else {
              $initiator = $request->initiator;
          }

          switch ($initiator) {
              case 'catTagsListFilter':
                  $addSelected = TRUE;

                  if ($limit == 0) {
                      $limit = 100;
                  }

                  $cachedVarNameParts .= $limit;

                  if($categoryData = Redis::get($cachedVarNameParts)) {
                      Redis::expire($cachedVarNameParts, setting('site.redis_cache_ttl'));
                      $categoryData = json_decode($categoryData, TRUE);
                  } else {
                      $categoryData = Categories::where('hidden', '=', 0)
                          ->select(['id', 'category_name', 'category_slug', 'seo_slug', DB::raw('\'categories\' AS type'), 'videos_number', 'reels_number']);

                      if ($shuffle == TRUE) {
                          if($categoryCandidates = Redis::get('categoryCandidates_' . $limit)) {
                              Redis::expire('categoryCandidates', setting('site.redis_cache_ttl'));
                              $categoryCandidates = json_decode($categoryCandidates, TRUE);
                          } else {
                              $categoryCandidates = Categories::where('hidden', '=', 0)
                                  ->pluck('id')
                                  ->toArray();

                              shuffle($categoryCandidates);
                              $categoryCandidates = array_slice($categoryCandidates, 0, $limit);

                              Redis::setex('categoryCandidates_' . $limit, setting('site.redis_cache_ttl'), json_encode($categoryCandidates));
                          }

                          $categoryData = $categoryData
                              ->whereIn('id', $categoryCandidates)
                              ->orderByRaw('FIELD(`id`, ' . implode(',', $categoryCandidates) . ') DESC');
                      } else {
                          $categoryData = $categoryData
                              ->orderBy($orderBy, $sortOrder);

                          if ($orderBy != 'category_name') {
                              $categoryData = $categoryData
                                  ->orderBy('category_name', 'asc');
                          }

                          $categoryData = $categoryData
                              ->limit($limit);
                      }

                      $categoryData = $categoryData
                          ->get()
                          ->toArray();

                      foreach ($categoryData as $key => $value) {
                          if ($value['seo_slug']) {
                              $categoryData[$key]['category_slug'] = $value['seo_slug'];
                          }

                          unset($categoryData[$key]['seo_slug']);
                      }

                      Redis::setex($cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($categoryData));
                  }

                  if ($id && $type) {
                      $cachedVarNameParts .= '_' . $id . '_' . $type;
                  }

                  if ($id && $type == 'categories') {
                      foreach ($categoryData as $datum) {
                          if ($id == $datum['id']) {
                              $addSelected = FALSE;
                              break;
                          }
                      }

                      if ($addSelected === TRUE) {
                          if($addedCategory = Redis::get('addedCategory_' . $id)) {
                              Redis::expire('addedCategory_' . $id, setting('site.redis_cache_ttl'));
                              $addedCategory = json_decode($addedCategory, TRUE);
                          } else {
                              $addedCategory = Categories::where('id', '=', $id)
                                  ->select(['id', 'category_name', 'category_slug', 'seo_slug', DB::raw('\'categories\' AS type'), 'videos_number', 'reels_number'])
                                  ->get()
                                  ->toArray();

                              foreach ($addedCategory as $key => $value) {
                                  if ($value['seo_slug']) {
                                      $addedCategory[$key]['category_slug'] = $value['seo_slug'];
                                  }

                                  unset($addedCategory[$key]['seo_slug']);
                              }

                              Redis::setex('addedCategory_' . $id, setting('site.redis_cache_ttl'), json_encode($addedCategory));
                          }

                          $categoryData[] = $addedCategory[0];
                      }
                  }

                  if ($id && $type == 'tags' && $addSelected === TRUE) {
                      if($addedTag = Redis::get('addedTag_' . $id)) {
                          Redis::expire('addedTag_' . $id, setting('site.redis_cache_ttl'));
                          $addedTag = json_decode($addedTag, TRUE);
                      } else {
                          $addedTag = Tags::where('id', '=', $id)
                              ->select(['id', DB::raw('tag AS category_name'), DB::raw('slug AS category_slug'), DB::raw('\'tags\' AS type'), 'videos_number', 'reels_number'])
                              ->get()
                              ->toArray();

                          Redis::setex('addedTag_' . $id, setting('site.redis_cache_ttl'), json_encode($addedTag));
                      }

                      $categoryData[] = $addedTag[0];
                  }

                  $idsForPreviews = $previews = $exclVideoIds = [];

                  foreach($categoryData as $cat)
                      $idsForPreviews[] = $cat['id'];

                  if($realPreviews = Redis::get('realPreviews_' . $cachedVarNameParts)) {
                      Redis::expire('realPreviews_' . $cachedVarNameParts, setting('site.redis_cache_ttl'));
                      $realPreviews = json_decode($realPreviews, TRUE);
                  } // This is a very heavy sgl-query (GetRealPreviews()) and takes a long time (1-1.5 sec). If this data is not used on the page, it is better to avoid it:
                  elseif ($needRealPreviews === TRUE) {

                      $realPreviews = ActionsCategories\Previews::GetRealPreviews($idsForPreviews);

                      Redis::setex('realPreviews_' . $cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($realPreviews));
                  }

                  if($realPreviews) {
                      foreach ($realPreviews as $preview) {
                          $key = array_search($preview['categories_id'], $idsForPreviews);

                          if (!empty($preview['preview']))
                              $categoryData[$key]['preview'] = Storage::disk('public')->url($preview['preview']);
                      }
                  }

                  /*$tagData = Tags::where('hidden', '=', 0)
                      ->select(['id', DB::raw('tag AS category_name'), DB::raw('slug AS category_slug'), DB::raw('\'tags\' AS type'), 'videos_number', 'reels_number'])
                      ->orderBy('tag', 'ASC')
                      ->limit($limit)
                      ->get()
                      ->toArray();

                  if ($id && $type == 'tags') {
                      foreach ($tagData as $datum) {
                          if ($id == $datum['id']) {
                              $addSelected = FALSE;
                              break;
                          }
                      }

                      if ($addSelected === TRUE) {
                          $added = Tags::where('id', '=', $id)
                              ->select(['id', DB::raw('tag AS category_name'), DB::raw('slug AS category_slug'), DB::raw('\'tags\' AS type'), 'videos_number', 'reels_number'])
                              ->get()
                              ->toArray();

                          $tagData[] = $added[0];
                      }
                  }

                  $categoryData = array_merge($categoryData, $tagData);*/
                  break;
              case 'allCatTagsListFilter':
                  $categoryData = [];
                  break;
              case 'getJSON':
                  if($categoryData = Redis::get($cachedVarNameParts)) {
                      Redis::expire($cachedVarNameParts, setting('site.redis_cache_ttl'));
                      $categoryData = json_decode($categoryData, TRUE);
                  } else {
                      $categoryData = Categories::where('hidden', '=', 0)
                          ->orderBy('category_name', 'ASC')
                          ->pluck('category_name', 'id')
                          ->toArray();

                      Redis::setex($cachedVarNameParts, setting('site.redis_cache_ttl'), json_encode($categoryData));
                  }

                  echo json_encode($categoryData);exit;
                  break;
          }
      }

      return $categoryData;
  }
}

if (!function_exists('getVideosTotal')) {
    function getVideosTotal () {
        if($videosCount = Redis::get('videosCount')) {
            Redis::expire('videosCount', setting('site.redis_cache_ttl'));
        } else {
            $videosCount = Videos::where('videos.public', '=', 1)
                ->count();
            
            Redis::setex('videosCount', setting('site.redis_cache_ttl'), $videosCount);
        }

        return $videosCount;
    }
}

if (!function_exists('getReelsTotal')) {
    function getReelsTotal () {
        if($reelsCount = Redis::get('reelsCount')) {
            Redis::expire('reelsCount', setting('site.redis_cache_ttl'));
        } else {
            $reelsCount = Reels::where('reels.public', '=', 1)
                ->count();

            Redis::setex('reelsCount', setting('site.redis_cache_ttl'), $reelsCount);
        }

        return $reelsCount;
    }
}

if (!function_exists('getDuration')) {
    function getDuration ($path) {
        $duration = '';

        try {
            $media = FFMpeg::open($path);
            $seconds = $media->getDurationInSeconds();
            $hours = floor($seconds / 3600);

            if ($hours > 0)
                $duration .= $hours . ':';

            $seconds -= $hours * 3600;
            $minutes = floor($seconds / 60);
            $duration .= ((!empty($duration) && $minutes < 10) ? '0' . $minutes : $minutes) . ':';
            $seconds -= $minutes * 60;
            $duration .= ($seconds < 10) ? '0' . $seconds : $seconds;
        } catch (Exception $e) {
            $duration = '0:00';
        }

        return $duration;
    }
}

if (!function_exists('viewsFormat')) {
    function viewsFormat($views) {
        if ($views >= 1000000000) {
            $views = number_format(round(($views / 1000000000), 1), 1) . 'B';
        } else if ($views >= 1000000) {
            $views = round(($views / 1000), 1);

            if ($views >= 1000) {
                $views = number_format(round(($views / 1000), 1), 1) . 'B';
            } else {
                $views = number_format($views, 1) . 'M';
            }
        } else if ($views >= 1000) {
            $views = round(($views / 1000), 1);

            if ($views >= 1000) {
                $views = number_format(round(($views / 1000), 1), 1) . 'M';
            } else {
                $views = number_format($views, 1) . 'K';
            }
        }

        return $views;
    }
}

if (!function_exists('createdAtFormat')) {
    function createdAtFormat($createdAt, $now) {
        $createdAt = date_create($createdAt);
        $interval = date_diff($createdAt, $now);
        $createdAgo = [];

        $createdAgo['years'] = ($interval->y == 0 ? '' : ($interval->y . ($interval->y == 1 ? ' year' : ' years')));
        $createdAgo['months'] = ($interval->m == 0 ? '' : ($interval->m . ($interval->m == 1 ? ' month' : ' months')));
        $createdAgo['days'] = ($interval->d == 0 ? '' : ($interval->d . ($interval->d == 1 ? ' day' : ' days')));

        foreach ($createdAgo as $interval => $value) {
            if (empty($value)) {
                unset($createdAgo[$interval]);
            }
        }

        $createdAgo = implode(' ', $createdAgo);

        if (empty($createdAgo)) {
            $createdAgo = 'today';
        } else {
            $createdAgo .= ' ago';
        }

        return $createdAgo;
    }
}

if (!function_exists('cookieDestroy')) {
    function cookieDestroy($name) {
        setcookie($name, '', time() - 3600, DIRECTORY_SEPARATOR, parse_url(env('APP_URL'), PHP_URL_HOST));
    }
}

if (!function_exists('staticAsset')) {
    function staticAsset($path, $secure = true) {
        return app('url')->assetFrom(env('ASSETS_URL', env('APP_URL') . '/assets'), $path, $secure);
    }
}

if (!function_exists('convertToISO8601')) {
    /**
     * Convert video duration in ISO 8601 format like PT00H56M39S
     *
     * @param string $timeString Duration string
     * @return string Duration in ISO 8601 format
     */
    function convertToISO8601(string $timeString): string {

        $timeParts = explode(':', $timeString);

        $hours = '00';
        $minutes = '00';
        $seconds = '00';

        if (count($timeParts) === 3) {
            $hours = (int)$timeParts[0];
            $minutes = (int)$timeParts[1];
            $seconds = (int)$timeParts[2];
        } elseif (count($timeParts) === 2) {
            $minutes = (int)$timeParts[0];
            $seconds = (int)$timeParts[1];
        } elseif (count($timeParts) === 1) {
            $seconds = (int)$timeParts[0];
        }

        $formatISO8601 = 'PT%02sH%02sM%02sS';
        $iso8601Duration = sprintf($formatISO8601, $hours, $minutes, $seconds);

        return $iso8601Duration;
    }
}

if (!function_exists('durationInSeconds')) {
    /**
     * Return duration in seconds
     *
     * @param string $timeString Duration string
     * @return string Duration in seconds
     */
    function durationInSeconds(string $timeString): string {

        $timeParts = explode(':', $timeString);

        if (count($timeParts) === 3) {
            return $durationInSeconds = ((int)$timeParts[0] * 60 * 60) + ((int)$timeParts[1] * 60) + (int)$timeParts[2];
        } elseif (count($timeParts) === 2) {
            return $durationInSeconds = ((int)$timeParts[0] * 60)  + (int)$timeParts[1];
        } elseif (count($timeParts) === 1) {
            return $durationInSeconds = (int)$timeParts[0];
        }

        throw new InvalidArgumentException("Invalid duration format: $timeString");
    }
}
