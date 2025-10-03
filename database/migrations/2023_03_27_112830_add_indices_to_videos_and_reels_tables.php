<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIndicesToVideosAndReelsTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
      Schema::table('videos', function (Blueprint $table) {
          $table->index('hidden', 'videos_hidden_field_index');
      });

      Schema::table('videos', function (Blueprint $table) {
          $table->index('approved', 'videos_approved_field_index');
      });

      Schema::table('videos', function (Blueprint $table) {
          $table->index(['hidden', 'approved'], 'videos_hidden_approved_field_index');
      });

      Schema::table('reels', function (Blueprint $table) {
          $table->index('hidden', 'reels_hidden_field_index');
      });

      Schema::table('reels', function (Blueprint $table) {
          $table->index('approved', 'reels_approved_field_index');
      });

      Schema::table('reels', function (Blueprint $table) {
          $table->index(['hidden', 'approved'], 'reels_hidden_approved_field_index');
      });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('reels', function (Blueprint $table) {
            $table->dropIndex('reels_hidden_approved_field_index');
        });

        Schema::table('reels', function (Blueprint $table) {
            $table->dropIndex('reels_approved_field_index');
        });

        Schema::table('reels', function (Blueprint $table) {
            $table->dropIndex('reels_hidden_field_index');
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->dropIndex('videos_hidden_approved_field_index');
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->dropIndex('videos_approved_field_index');
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->dropIndex('videos_hidden_field_index');
        });
    }
}
