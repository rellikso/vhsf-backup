<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateShortsSitesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('shorts_sites', function (Blueprint $table) {
            $table->id();
            $table->string('url');

            $table
                ->tinyText('path')
                ->nullable();

            $table
                ->boolean('enabled')
                ->default(TRUE);
            $table->timestamps();
        });

        DB::table('shorts_sites')->insert(
            array(
                'url' => 'https://pin.porn',
                'path' => 'api/searchChannels/?section=&from_dvd=',
            )
        );

        DB::table('shorts_sites')->insert(
            array(
                'url' => 'https://onlytik.com',
                'path' => 'api/user?id=onlytik&offset=',
            )
        );

        DB::table('shorts_sites')->insert(
            array(
                'url' => 'https://xxxtik.com',
                'path' => 'post/feed/by-key?cursor=',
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
        Schema::dropIfExists('shorts_sites');
    }
}
