<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class MoveFilesToVideosTable extends Migration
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
                ->string('playlist')
                ->after('parsed_from')
                ->nullable();

            $table
                ->tinyText('poster')
                ->after('playlist')
                ->nullable();

            $table
                ->tinyText('preview')
                ->after('poster')
                ->nullable();

            $table
                ->tinyText('video_big')
                ->after('preview')
                ->nullable();

            $table
                ->tinyText('video_small')
                ->after('video_big')
                ->nullable();

            $table->string('resolution')
                ->after('video_small')
                ->nullable();
        });

        Schema::dropIfExists('files');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn(['playlist', 'poster', 'preview', 'video_big', 'video_small', 'resolution']);
        });
        Schema::create('files', function (Blueprint $table) {
            $table->id();
            $table->tinyText('filename');
            $table->string('resolution')->nullable();
            $table->enum('type', ['playlist', 'poster', 'preview', 'video']);
            $table->timestamps();
        });
    }
}
