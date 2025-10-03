<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropFilesVideosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::dropIfExists('files_videos');

        Schema::table('files', function (Blueprint $table) {
            $table
                ->unsignedBigInteger('video_id')
                ->after('id');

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
        Schema::create('files_videos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('file_id');
            $table->unsignedBigInteger('video_id');
            $table->timestamps();
            $table->index(['file_id', 'video_id'], 'file_video');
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

        Schema::table('files', function (Blueprint $table) {
            $table->dropColumn('video_id');
        });
    }
}
