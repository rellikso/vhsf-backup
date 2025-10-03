<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFikfapComToShortsSites extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::table('shorts_sites')->insert(
            [
                'url' => 'https://fikfap.com',
            ]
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
            ->where('url', '=', 'https://fikfap.com')
            ->delete();
    }
}
