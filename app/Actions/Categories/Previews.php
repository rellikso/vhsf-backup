<?php

namespace App\Actions\Categories;

use Illuminate\Support\Facades\Storage;

class Previews
{
    /**
     * Get real preview for latest and unique video_id for each category_id. The video_id is unique among all other video_id
     * 
     * @param array $categoriesIds
     * @return array $realPreviews
     */
    public static function GetRealPreviews(array $categoriesIds): array
    {
        $realPreviews = \DB::select(\DB::raw('
              WITH base AS (
                 SELECT *
                 FROM category_videos
                 WHERE category_id IN (' . implode(',', $categoriesIds) . ')
              ),
              freq AS (
                  SELECT category_id, video_id
                  FROM base
                  GROUP BY video_id
              ),
              cfreq AS (
                  SELECT category_id AS categories_id, MAX(video_id) AS videos_id
                  FROM freq
                  GROUP BY category_id
              )
              SELECT videos.preview, f.videos_id, f.categories_id
              FROM cfreq f
              LEFT JOIN videos ON videos.id = f.videos_id
              WHERE videos.public = 1
       '));
        $realPreviews = array_map(function ($item) {
            return (array)$item;
        }, $realPreviews);

        foreach ($realPreviews as &$preview) {
            $previewsPath = pathinfo($preview['preview'], PATHINFO_DIRNAME);
            $previewsPath = $previewsPath . DIRECTORY_SEPARATOR . 'thumbs';

            $thumbnails = [];

            if (Storage::disk('public')->exists($previewsPath)) {
                $thumbnails = Storage::disk('public')->files($previewsPath);

                foreach ($thumbnails as $num => $thumbnail) {
                    if (strpos($thumbnail, '255x145') === false && preg_match('%/\d+_\d+x\d+\.%su', $thumbnail))
                        unset($thumbnails[$num]);
                }

                $tempThumbnails = $thumbnails;

                foreach ($thumbnails as $num => $thumbnail) {
                    if (!preg_match('%/\d+_\d+x\d+\.%su', $thumbnail))
                        unset($thumbnails[$num]);
                }

                if (empty($thumbnails))
                    $thumbnails = $tempThumbnails;

                unset($tempThumbnails);

                if (!empty($thumbnails)) {
                    sort($thumbnails, SORT_NATURAL);
                    $preview['preview'] = $thumbnails[array_rand($thumbnails)];
                }
            }
        }
        unset($preview);

        return $realPreviews;
    }

}
