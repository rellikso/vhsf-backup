<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ModifyingCategoryVideoAndTagsTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('category_videos', function (Blueprint $table) {
            $table->unsignedBigInteger('category_id')->change();
            $table->unsignedBigInteger('video_id')->change();
        });

        Schema::table('tag_videos', function (Blueprint $table) {
            $table->unsignedBigInteger('tag_id')->change();
            $table->unsignedBigInteger('video_id')->change();
        });

        Schema::table('category_videos', function (Blueprint $table) {
            $table->foreign('category_id')
                ->references('id')
                ->on('categories')
                ->cascadeOnDelete();

            $table->foreign('video_id')
                ->references('id')
                ->on('videos')
                ->cascadeOnDelete();
        });

        Schema::table('tag_videos', function (Blueprint $table) {
            $table->foreign('tag_id')
                ->references('id')
                ->on('tags')
                ->cascadeOnDelete();

            $table->foreign('video_id')
                ->references('id')
                ->on('videos')
                ->cascadeOnDelete();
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
            $table->dropForeign('category_videos_category_id_foreign');
            $table->dropForeign('category_videos_video_id_foreign');
        });

        Schema::table('tag_videos', function (Blueprint $table) {
            $table->dropForeign('tag_videos_tag_id_foreign');
            $table->dropForeign('tag_videos_video_id_foreign');
        });

        Schema::table('category_videos', function (Blueprint $table) {
            $table->integer('category_id')->change();
            $table->integer('video_id')->change();
        });

        Schema::table('tag_videos', function (Blueprint $table) {
            $table->integer('tag_id')->change();
            $table->integer('video_id')->change();
        });
    }
}
