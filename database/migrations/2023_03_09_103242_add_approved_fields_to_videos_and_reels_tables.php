<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddApprovedFieldsToVideosAndReelsTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('videos', function (Blueprint $table) {
            $table
                ->boolean('approved')
                ->after('hidden')
                ->default(TRUE);
        });

        Schema::table('reels', function (Blueprint $table) {
            $table
                ->boolean('approved')
                ->after('hidden')
                ->default(TRUE);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('reels', function (Blueprint $table) {
            $table->dropColumn(['approved']);
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn(['approved']);
        });
    }
}
