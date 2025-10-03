<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVideosCaptionsClicksTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('videos_captions_clicks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('video_id');
            $table->string('caption');
            $table->integer('second');

            $table
                ->unsignedBigInteger('clicks')
                ->default(0);

            $table->timestamps();
        });

        Schema::table('videos_captions_clicks', function (Blueprint $table) {
            $table->index('video_id', 'videos_captions_clicks_video_id_field_index');
            $table->index('caption', 'videos_captions_clicks_caption_field_index');
            $table->unique(['video_id', 'caption'], 'videos_enhanced_thumbs_clicks_video_id_caption_fields_index');
        });

        Schema::table('videos_captions_clicks', function (Blueprint $table) {
            $table->foreign('video_id', 'videos_captions_clicks_video_id_videos_foreign')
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
        Schema::dropIfExists('videos_captions_clicks');
    }
}
