<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTikPornToShortsSites extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::table('shorts_sites')->insert(
            array(
                'url' => 'https://tik.porn',
                'path' => '_next/data/JOb-q1UEwbdd9SltURmPh/tags.json',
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
        DB::table('shorts_sites')
            ->where('url', '=', 'https://tik.porn')
            ->delete();
    }
}
