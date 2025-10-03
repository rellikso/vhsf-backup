<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class fillAggregateTables extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:fill_aggregate_tables';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fills aggregate tables';

    protected $created_intervals = [
        'hour',
        'today',
        'week',
        'month',
        'year',
        'all_time',
    ];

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
     *
     * @return int
     */
    public function handle()
    {
        $intervalsDates = [];

        foreach ($this->created_intervals as $key) {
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

        Schema::dropIfExists('c_a');
        DB::statement('CREATE TABLE c_a LIKE categories_aggregates');

        foreach ($intervalsDates as $key => $intervalsDate) {
            DB::statement('
              INSERT
                INTO
                c_a (category_id,
                creation_interval,
                duration_id,
                resolution,
                videos_number)
              SELECT
                category_id,
                "' . $key . '" creation_interval,
                filter_duration,
                resolution,
                count(*) cnt
              FROM
                category_videos cv
              LEFT JOIN videos v ON
                cv.video_id = v.id
              WHERE
                v.hidden = 0
                AND v.created_at >= "' . $intervalsDate . '"
              GROUP BY
                category_id,
                creation_interval,
                filter_duration,
                resolution
              HAVING
                cnt > 0
                ');
        }

        Schema::dropIfExists('categories_aggregates');
        Schema::rename('c_a', 'categories_aggregates');

        Schema::dropIfExists('c_a_r');
        DB::statement('CREATE TABLE c_a_r LIKE categories_aggregates_reels');

        foreach ($intervalsDates as $key => $intervalsDate) {
            DB::statement('
              INSERT
                INTO
                c_a_r (category_id,
                creation_interval,
                reels_number)
              SELECT
                category_id,
                "' . $key . '" creation_interval,
                count(*) cnt
              FROM
                category_reels cr
              LEFT JOIN reels r ON
                cr.reel_id = r.id
              WHERE
                r.hidden = 0
                AND r.created_at >= "' . $intervalsDate . '"
              GROUP BY
                category_id,
                creation_interval
              HAVING
                cnt > 0
                ');
        }

        Schema::dropIfExists('categories_aggregates_reels');
        Schema::rename('c_a_r', 'categories_aggregates_reels');

        Schema::dropIfExists('t_a');
        DB::statement('CREATE TABLE t_a LIKE tags_aggregates');

        foreach ($intervalsDates as $key => $intervalsDate) {
            DB::statement('
              INSERT
                INTO
                t_a (tag_id,
                creation_interval,
                duration_id,
                resolution,
                videos_number)
              SELECT
                tag_id,
                "' . $key . '" creation_interval,
                filter_duration,
                resolution,
                count(*) cnt
              FROM
                tag_videos tv
              LEFT JOIN videos v ON
                tv.video_id = v.id
              WHERE
                v.hidden = 0
                AND v.created_at >= "' . $intervalsDate . '"
              GROUP BY
                tag_id,
                creation_interval,
                filter_duration,
                resolution
              HAVING
                cnt > 0
                ');
        }

        Schema::dropIfExists('tags_aggregates');
        Schema::rename('t_a', 'tags_aggregates');

        Schema::dropIfExists('t_a_r');
        DB::statement('CREATE TABLE t_a_r LIKE tags_aggregates_reels');

        foreach ($intervalsDates as $key => $intervalsDate) {
            DB::statement('
              INSERT
                INTO
                t_a_r (tag_id,
                creation_interval,
                reels_number)
              SELECT
                tag_id,
                "' . $key . '" creation_interval,
                count(*) cnt
              FROM
                tag_reels tr
              LEFT JOIN reels r ON
                tr.reel_id = r.id
              WHERE
                r.hidden = 0
                AND r.created_at >= "' . $intervalsDate . '"
              GROUP BY
                tag_id,
                creation_interval
              HAVING
                cnt > 0
                ');
        }

        Schema::dropIfExists('tags_aggregates_reels');
        Schema::rename('t_a_r', 'tags_aggregates_reels');
    }
}
