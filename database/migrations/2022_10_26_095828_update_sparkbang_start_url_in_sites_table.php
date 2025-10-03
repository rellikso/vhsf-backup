<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateSparkbangStartUrlInSitesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('sites', function (Blueprint $table) {
            DB::table('sites')
                ->where('url', '=', 'https://spankbang.com')
                ->update([
                    'path' => 'tags',
                ]);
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
                ->where('url', '=', 'https://spankbang.com')
                ->update([
                    'path' => 'categories',
                ]);
        });
    }
}
