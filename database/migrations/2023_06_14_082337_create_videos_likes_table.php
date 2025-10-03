<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVideosLikesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('videos_likes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('video_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
        });

        Schema::table('videos_likes', function (Blueprint $table) {
            $table->index('video_id', 'video_id_field_index');
            $table->index('user_id', 'user_id_field_index');
            $table->index(['video_id', 'user_id'], 'video_id_user_id_fields_index');
        });

        Schema::table('videos_likes', function (Blueprint $table) {
            $table->foreign('video_id', 'videos_likes_video_id_videos_foreign')
                ->references('id')
                ->on('videos')
                ->cascadeOnDelete();

            $table->foreign('user_id', 'videos_likes_user_id_users_foreign')
                ->references('id')
                ->on('users')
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
        Schema::dropIfExists('videos_likes');
    }
}
