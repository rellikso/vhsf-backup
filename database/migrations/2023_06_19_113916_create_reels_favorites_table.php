<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReelsFavoritesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('reels_favorites', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('reel_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
        });

        Schema::table('reels_favorites', function (Blueprint $table) {
            $table->index('reel_id', 'reel_id_field_index');
            $table->index('user_id', 'user_id_field_index');
            $table->index(['reel_id', 'user_id'], 'reel_id_user_id_fields_index');
        });

        Schema::table('reels_favorites', function (Blueprint $table) {
            $table->foreign('reel_id', 'reels_favorites_reel_id_reels_foreign')
                ->references('id')
                ->on('reels')
                ->cascadeOnDelete();

            $table->foreign('user_id', 'reels_favorites_user_id_users_foreign')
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
        Schema::dropIfExists('reels_favorites');
    }
}
