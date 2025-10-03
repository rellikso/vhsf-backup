<?php

namespace App\Actions\Users;

use App\Models\Categories;
use App\Models\CategoryUser;
use App\Models\Tags;
use App\Models\TagUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;

class GetUserPreferences
{
    /**
     * Get user preferences categories and tags from Redis (main way), request cookies or DB
     * Set/update preferences categories and tags in Redis
     * 
     * @param int|null $user_id
     * @param \Illuminate\Http\Request $request
     * @return array $preferences
     */
  
    public static function CategoriesTagsSetInRedis(int|null $user_id, Request $request): array
    {
        $preferences = [
            'categories' => [],
            'tags' => [],
        ];

        if ($request->hasCookie('preferences') === FALSE && isset($_COOKIE['preferences']))
            cookieDestroy('preferences');

        if($cachedPreferences = Redis::get('preferences_' . $user_id)) {
            Redis::expire($cachedPreferences, setting('site.redis_cache_ttl'));
            $preferences = json_decode($cachedPreferences, TRUE);
        } else {
            if (!$user_id && $request->hasCookie('preferences') !== FALSE) {
                $preferences = json_decode($request->cookie('preferences'), TRUE);
                // Если юзер известный, выгребаем его предпочтения по категориям и тагам из БД
            } else if ($user_id) {
                $preferences['categories'] = CategoryUser::where('user_id', '=', $user_id)
                    ->pluck('category_id')
                    ->toArray();

                $preferences['tags'] = TagUser::where('user_id', '=', $user_id)
                    ->pluck('tag_id')
                    ->toArray();
            }

            if (!empty($preferences['categories'])) {
                $prefCats = Categories::where('hidden', '=', 0)
                    ->whereIn('id', $preferences['categories'])
                    ->pluck('id')
                    ->toArray();

                $preferences['categories'] = $prefCats;
            }

            if (!empty($preferences['tags'])) {
                $prefTags = Tags::where('hidden', '=', 0)
                    ->whereIn('id', $preferences['tags'])
                    ->pluck('id')
                    ->toArray();

                $preferences['tags'] = $prefTags;
            }

            if ($user_id) {
                Redis::setex('preferences_' . $user_id, setting('site.redis_cache_ttl'), json_encode($preferences));
            }
        }

        return $preferences;
    }
}
