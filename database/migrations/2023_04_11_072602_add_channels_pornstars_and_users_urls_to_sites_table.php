<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddChannelsPornstarsAndUsersUrlsToSitesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('sites', function (Blueprint $table) {
            $table
                ->string('channels_path')
                ->after('path')
                ->nullable();

            $table
                ->string('pornstars_path')
                ->after('channels_path')
                ->nullable();

            $table
                ->string('profiles_path')
                ->after('pornstars_path')
                ->nullable();
        });

        DB::table('sites')
            ->where('url', '=', 'https://www.xvideos.com')
            ->update([
              'channels_path' => 'channels-index',
              'pornstars_path' => 'pornstars-index/from/worldwide/ever',
              'profiles_path' => 'profileslist',
            ]);

        DB::table('sites')
            ->where('url', '=', 'https://www.pornhub.com')
            ->update([
              'channels_path' => 'channels?o=rk',
              'pornstars_path' => 'pornstars?o=t',
              'profiles_path' => 'user/search',
            ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('sites', function (Blueprint $table) {
            $table
                ->dropColumn(['profiles_path']);

            $table
                ->dropColumn(['pornstars_path']);

            $table
                ->dropColumn(['channels_path']);
        });
    }
}
