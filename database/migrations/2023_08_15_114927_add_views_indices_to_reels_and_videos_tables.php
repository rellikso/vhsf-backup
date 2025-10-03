<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddViewsIndicesToReelsAndVideosTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('reels', function (Blueprint $table) {
            $table->index('views', 'reels_views_field_index');
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->index('views', 'videos_views_field_index');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index('views', 'users_views_field_index');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_views_field_index');
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->dropIndex('videos_views_field_index');
        });

        Schema::table('reels', function (Blueprint $table) {
            $table->dropIndex('reels_views_field_index');
        });
    }
}
