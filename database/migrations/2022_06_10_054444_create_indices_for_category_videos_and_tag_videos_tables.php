<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIndicesForCategoryVideosAndTagVideosTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('category_videos', function (Blueprint $table) {
            $table->index(['category_id', 'video_id'], 'category_video');
        });

        Schema::table('tag_videos', function (Blueprint $table) {
            $table->index(['tag_id', 'video_id'], 'tag_video');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('category_videos', function (Blueprint $table) {
            $table->dropIndex('category_video');
        });

        Schema::table('tag_videos', function (Blueprint $table) {
            $table->dropIndex('tag_video');
        });
    }
}
