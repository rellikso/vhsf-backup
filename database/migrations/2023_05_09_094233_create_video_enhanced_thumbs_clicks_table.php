<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVideoEnhancedThumbsClicksTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('videos_enhanced_thumbs_clicks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('video_id');
            $table->integer('thumb_id');

            $table
                ->unsignedBigInteger('clicks')
                ->default(0);

            $table->timestamps();
        });

        Schema::table('videos_enhanced_thumbs_clicks', function (Blueprint $table) {
            $table->index('video_id', 'videos_enhanced_thumbs_clicks_video_id_field_index');
            $table->index('thumb_id', 'videos_enhanced_thumbs_clicks_thumb_id_field_index');
            $table->unique(['video_id', 'thumb_id'], 'videos_enhanced_thumbs_clicks_video_id_thumb_id_fields_index');
        });

        Schema::table('videos_enhanced_thumbs_clicks', function (Blueprint $table) {
            $table->foreign('video_id', 'videos_enhanced_thumbs_clicks_video_id_videos_foreign')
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
        Schema::dropIfExists('videos_enhanced_thumbs_clicks');
    }
}
