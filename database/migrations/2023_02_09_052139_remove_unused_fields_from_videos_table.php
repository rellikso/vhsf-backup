<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RemoveUnusedFieldsFromVideosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn(['description', 'video_big', 'video_small']);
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
            $table
                ->text('description')
                ->after('slug')
                ->nullable();

            $table
                ->tinyText('video_big')
                ->after('preview')
                ->nullable();

            $table
                ->tinyText('video_small')
                ->after('video_big')
                ->nullable();
        });
    }
}
