<?php

namespace App\Http\Controllers;

use App\Models\Categories;
use App\Models\Domains;
use App\Models\Reels;
use App\Models\Tags;
use App\Models\User;
use App\Models\Videos;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use App\Actions\Users\SetRoles;

class DomainsController extends Controller
{
    public function index($slug = null)
    {
        $data = $candidateKeywords = [];

        $data['domainURL'] = urlencode(request()->getSchemeAndHttpHost());
        $data['pageTitle'] = ucfirst(request()->getHttpHost());

        $currentDomain = Domains::where([
            ['domain', 'like', '%' . request()->getHttpHost()],
            ['hidden', '=', 0],
        ])
            ->firstOrFail();


        if ($currentDomain->category_id) {
            $model = 'App\\Models\\Categories';
            $pivotModel = 'App\\Models\\CategoryVideo';
            $attribute = 'category_id';
            $pivotTable = 'category_videos';
            $reelsPivotTable = 'category_reels';
            $startField = 'category_name';
        } elseif ($currentDomain->tag_id) {
            $model = 'App\\Models\\Tags';
            $pivotModel = 'App\\Models\\TagVideo';
            $attribute = 'tag_id';
            $pivotTable = 'tag_videos';
            $reelsPivotTable = 'tag_reels';
            $startField = 'tag';
        }

        $instance = $model::find($currentDomain->$attribute);

        if ($slug) {
            $candidates = [];

            $candidates['video'] = Videos::where([
                'public' => 1,
                'slug' => $slug
            ])
                ->first();

            if (is_null($candidates['video'])) {
                unset($candidates['video']);
            }

            $candidates['reel'] = Reels::where([
                'public' => 1,
                'slug' => $slug
            ])
                ->first();

            if (is_null($candidates['reel'])) {
                unset($candidates['reel']);
            }

            $candidates['category'] = Categories::where([
                'hidden' => 0
            ])
                ->where(function ($query) use ($slug) {
                    $query
                        ->where([
                            'category_slug' => $slug
                        ])
                        ->orWhere([
                            'seo_slug' => $slug
                        ]);
                })
                ->first();

            if (is_null($candidates['category'])) {
                unset($candidates['category']);
            }

            $candidates['tag'] = Tags::where([
                'hidden' => 0,
                'slug' => $slug
            ])
                ->first();

            if (is_null($candidates['tag'])) {
                unset($candidates['tag']);
            }

            SetRoles::SetRolesSession();

            $roles = Session::get('roles');

            $candidates['author'] = User::where([
                'slug' => $slug
            ])
                ->whereIn('role_id', $roles)
                ->first();

            if (is_null($candidates['author'])) {
                unset($candidates['author']);
            }

            if (empty($candidates)) {
                abort(404);
            }

            $candidatesKeys = array_keys($candidates);

            foreach ($candidatesKeys as $candidatesKey) {
                switch ($candidatesKey) {
                    case 'video':
                        $instancePresence = $pivotModel::where([
                            'video_id' => $candidates[$candidatesKey]->id,
                            $attribute => $candidates[$candidatesKey]->id
                        ])
                            ->count();

                        if (!$instancePresence) {
                            $candidateKeywords[] = $candidates[$candidatesKey]->meta_keywords;
                        }
                        break;
                    case 'category':
                    case 'tag':
                    case 'author':
                        $candidateKeywords[] = $candidates[$candidatesKey]->videos()
                            ->where([
                                'public' => 1
                            ])
                            ->pluck('videos.meta_keywords')
                            ->toArray();
                        break;
                }
            }
        }

        foreach ($candidateKeywords as $keyword => $candidateKeyword) {
            $candidateKeywords[$keyword] = implode(',', $candidateKeyword);
        }

        $keywords = $instance->videos()
            ->where([
                'public' => 1
            ])
            ->pluck('videos.meta_keywords')
            ->toArray();

        $keywords = array_merge($keywords, $candidateKeywords);

        $keywords = array_unique(preg_split('/[,\s]+/', strtolower(implode(' ', $keywords))));

        foreach ($keywords as $key => $word) {
            if (strlen($word) < 3) {
                unset($keywords[$key]);
            }
        }

        $preTags = Tags::where(function ($query) use ($keywords) {
            foreach ($keywords as $key => $word) {
                if ($key === array_key_first($keywords)) {
                    $query
                        ->where('tag', 'LIKE', '%' . $word . '%');
                } else {
                    $query
                        ->orWhere('tag', 'LIKE', '%' . $word . '%');
                }
            }
        })
            ->where([
                'hidden' => 0
            ])
            ->join('tag_videos', 'tag_videos.tag_id', '=', 'tags.id')
            ->distinct()
            ->orderBy('tag');

        $data['tags'] = $preTags
            ->get(['tags.*']);

        $data['tagIds'] = $preTags
            ->pluck('tags.id')
            ->toArray();

        $videoData = Videos::where([
            'hidden' => 0
        ])
            ->whereIn('tag_id', $data['tagIds'])
            ->join('tag_videos', 'tag_videos.video_id', '=', 'videos.id')
            ->inRandomOrder()
            ->limit(6)
            ->distinct()
            ->get('videos.*')
            ->toArray();

        $extraTablesUserIds = [];

        foreach ($videoData as $videoDatum) {
            if ($videoDatum['user_id']) {
                $extraTablesUserIds[] = $videoDatum['user_id'];
            }
        }

        $extraTablesUserIds = array_unique($extraTablesUserIds);

        $videoUserData = User::whereIn('users.id', $extraTablesUserIds)
            ->get(['users.id as user_id', 'users.name as user_name', 'slug as user_slug'])
            ->toArray();

        foreach ($videoUserData as $videoUserDatum) {
            $key = $videoUserDatum['user_id'];
            unset($videoUserDatum['user_id'], $videoUserDatum['role_id']);
            $videoUserDataRelated[$key] = $videoUserDatum;
        }

        foreach ($videoData as $key => $value) {
            if (Storage::disk('public')->exists($videoData[$key]['playlist']) && Storage::disk('public')->exists($videoData[$key]['preview'])) {
                preg_match_all('/^\d.+\./imu', Storage::disk('public')->get($videoData[$key]['playlist']), $mp4base, PREG_PATTERN_ORDER);
                $mp4base = $mp4base[0];
                $allMp4sExist = TRUE;
                $videosPath = pathinfo($videoData[$key]['playlist'], PATHINFO_DIRNAME);

                foreach ($mp4base as $mp4) {
                    if (!Storage::disk('public')->exists($videosPath . DIRECTORY_SEPARATOR . $mp4 . 'mp4')) {
                        $allMp4sExist = FALSE;
                    }
                }

                if ($allMp4sExist === TRUE) {
                    if (array_key_exists($videoData[$key]['user_id'], $videoUserDataRelated)) {
                        $videoData[$key] = array_merge($videoData[$key], $videoUserDataRelated[$videoData[$key]['user_id']]);
                    } else {
                        $videoData[$key]['user_name'] = $videoData[$key]['user_slug'] = NULL;
                    }

                    preg_match_all('/(?<=x)\d+/siu', Storage::disk('public')->get($videoData[$key]['playlist']), $mp4baseKeys, PREG_PATTERN_ORDER);
                    $mp4baseKeys = $mp4baseKeys[0];

                    foreach ($mp4baseKeys as $baseKey => $mp4baseKey) {
                        if ((int)$mp4baseKey <= 200)
                            unset($mp4baseKeys[$baseKey]);
                    }

                    foreach ($mp4baseKeys as $baseKey => $mp4baseKey) {
                        if (!array_key_exists($baseKey, $mp4base))
                            unset($mp4baseKeys[$baseKey]);
                    }

                    $minResolution = min($mp4baseKeys);
                    $resolutionKey = array_search($minResolution, $mp4baseKeys);

                    if (Storage::disk('public')->exists($videosPath . DIRECTORY_SEPARATOR . 'live_preview.mp4') && (($videoData[$key]['filter_duration'] == 1 && $videoData[$key]['duration'] > '0:20') || $videoData[$key]['filter_duration'] > 1)) {
                        $content = Storage::disk('public')->get($videosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'm3u8');

                        preg_match_all('/(?<=#EXTINF:)\d+(\.\d+)?/i', $content, $times, PREG_PATTERN_ORDER);
                        $times = $times[0];

                        if (count($times) >= 11) {
                            $videoData[$key]['live_preview'] = $videosPath . DIRECTORY_SEPARATOR . 'live_preview.mp4';
                        } else {
                            $videoData[$key]['live_preview'] = $videosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                        }
                    } else {
                        $videoData[$key]['live_preview'] = $videosPath . DIRECTORY_SEPARATOR . $mp4base[$resolutionKey] . 'mp4';
                    }
                } else {
                    unset($videoData[$key]);
                }
            } else {
                unset($videoData[$key]);
            }
        }

        $data['videosToShow'] = $videoData;

        return view('domains.index', $data);
    }
}
