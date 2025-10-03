<?php

namespace App\Actions\Sql;

class PrepareSql
{
    /**
     * Prepare SQL-query: videos created at by hour, today, week, month, year
     *
     * @param  string  $createdAt
     * @param  object  $videos
     * @return object
     */
    public static function VidiosCreatedAtDateTime(string $createdAt, object $videos)
    {
        switch ($createdAt) {
            case 'hour':
                $videos = $videos
                    ->whereRaw('DATE(NOW()) = DATE(`videos`.`created_at`)')
                    ->whereRaw('HOUR(NOW()) = HOUR(`videos`.`created_at`)');
            break;
            case 'today':
                $videos = $videos
                    ->whereRaw('DATE(`videos`.`created_at`) = CURDATE()');
            break;
            case 'week':
                $videos = $videos
                    ->whereRaw('YEARWEEK(`videos`.`created_at`, 1) = YEARWEEK(CURDATE(), 1)');
            break;
            case 'month':
                $videos = $videos
                    ->whereRaw('MONTH(`videos`.`created_at`) = MONTH(CURRENT_DATE())')
                    ->whereRaw('YEAR(`videos`.`created_at`) = YEAR(CURRENT_DATE())');
            break;
            case 'year':
                $videos = $videos
                    ->whereRaw('YEAR(`videos`.`created_at`) = YEAR(CURRENT_DATE())');
            break;
        }

        return $videos;
    }

}