<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RemoveSparkbangAndRedtubeFromSitesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::table('sites')
            ->where('url', '=', 'https://www.redtube.com')
            ->delete();

        DB::table('sites')
            ->where('url', '=', 'https://spankbang.com')
            ->delete();
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::table('sites')->insert(
            array(
                'url' => 'https://spankbang.com',
                'path' => 'categories',
            )
        );

        DB::table('sites')->insert(
            array(
                'url' => 'https://www.redtube.com',
                'path' => 'categories',
            )
        );
    }
}
