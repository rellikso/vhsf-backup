<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFollowersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('followers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('follower_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
        });

        Schema::table('followers', function (Blueprint $table) {
            $table->index('follower_id', 'follower_id_field_index');
            $table->index('user_id', 'user_id_field_index');
            $table->index(['follower_id', 'user_id'], 'follower_id_user_id_fields_index');
        });

        Schema::table('followers', function (Blueprint $table) {
            $table->foreign('follower_id', 'followers_follower_id_users_foreign')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();

            $table->foreign('user_id', 'followers_user_id_users_foreign')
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
        Schema::dropIfExists('followers');
    }
}
