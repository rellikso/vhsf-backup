<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddChannelsPornstarsAndUsersUrlsToSitesTablePart2 extends Migration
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
                ->where('url', '=', 'https://xhamster.com')
                ->update([
                    'channels_path' => 'channels',
                    'pornstars_path' => 'pornstars',
                    'profiles_path' => 'creators',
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
                ->where('url', '=', 'https://xhamster.com')
                ->update([
                    'channels_path' => '',
                    'pornstars_path' => '',
                    'profiles_path' => '',
                ]);
        });
    }
}
