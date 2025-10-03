<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPornhubToSitesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::table('sites')->insert(
            array(
                'url' => 'https://www.pornhub.com',
                'path' => 'categories',
            )
        );
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::table('sites')
            ->where('url', '=', 'https://www.pornhub.com')
            ->delete();
    }
}
