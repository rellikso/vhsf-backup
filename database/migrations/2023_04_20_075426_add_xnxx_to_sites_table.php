<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddXnxxToSitesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('sites', function (Blueprint $table) {
            DB::table('sites')->insert(
                array(
                    'url' => 'https://www.xnxx.com',
                    'pornstars_path' => 'pornstars',
                )
            );
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('sites', function (Blueprint $table) {
            DB::table('sites')
                ->where('url', '=', 'https://www.xnxx.com')
                ->delete();
        });
    }
}
