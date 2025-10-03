<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIndicesToTagVideosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('tag_videos', function (Blueprint $table) {
            $table->index('tag_id', 'tag_id_field_index');
            $table->index('video_id', 'video_id_field_index');
            $table->index(['tag_id', 'video_id'], 'tag_id_video_id_fields_index');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('tag_videos', function (Blueprint $table) {
            $table->dropIndex('tag_id_video_id_fields_index');
            $table->dropIndex('video_id_field_index');
            $table->dropIndex('tag_id_field_index');
        });
    }
}
