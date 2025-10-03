<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateConstraintForFilesVideosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('files_videos', function (Blueprint $table) {
            $table->unsignedBigInteger('file_id')->change();
            $table->unsignedBigInteger('video_id')->change();
        });

        Schema::table('files_videos', function (Blueprint $table) {
            $table->foreign('file_id')
                ->references('id')
                ->on('files')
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
        Schema::table('files_videos', function (Blueprint $table) {
            $table->dropForeign('files_videos_file_id_foreign');
            $table->dropForeign('files_videos_video_id_foreign');
        });

        Schema::table('files_videos', function (Blueprint $table) {
            $table->integer('file_id')->change();
            $table->integer('video_id')->change();
        });
    }
}
