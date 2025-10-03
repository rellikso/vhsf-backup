<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddLikesPercentFieldToVideosAndReelsTables extends Migration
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
                ->unsignedBigInteger('likes_percent')
                ->after('views')
                ->default(0);
        });

        Schema::table('reels', function (Blueprint $table) {
            $table
                ->unsignedBigInteger('likes_percent')
                ->after('views')
                ->default(0);
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->index('likes_percent', 'likes_percent');
        });

        Schema::table('reels', function (Blueprint $table) {
            $table->index('likes_percent', 'likes_percent');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropIndex('likes_percent');
        });

        Schema::table('reels', function (Blueprint $table) {
            $table->dropIndex('likes_percent');
        });

        Schema::table('videos', function (Blueprint $table) {
            $table
                ->dropColumn(['likes_percent']);
        });

        Schema::table('reels', function (Blueprint $table) {
            $table
                ->dropColumn(['likes_percent']);
        });
    }
}
