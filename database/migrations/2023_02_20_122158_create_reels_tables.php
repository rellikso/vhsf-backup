<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReelsTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('reels', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug');
            $table->text('preview');
            $table->text('reel_path');

            $table
                ->boolean('hidden')
                ->default(0);

            $table
                ->unsignedBigInteger('video_id')
                ->default(0);

            $table
                ->unsignedBigInteger('user_id')
                ->default(0);

            $table
                ->unsignedBigInteger('views')
                ->default(0);

            $table->timestamps();
        });

        Schema::table('reels', function (Blueprint $table) {
            $table->index('created_at', 'created_at_reels_index');

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();

            $table->foreign('video_id')
                ->references('id')
                ->on('videos')
                ->cascadeOnDelete();
        });

        Schema::create('category_reels', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('reel_id');
            $table->timestamps();
        });

        Schema::table('category_reels', function (Blueprint $table) {
            $table->index('category_id', 'category_id_field_index');
            $table->index('reel_id', 'reel_id_field_index');
            $table->index(['category_id', 'reel_id'], 'category_id_reel_id_fields_index');
        });

        Schema::table('category_reels', function (Blueprint $table) {
              $table->foreign('category_id')
                ->references('id')
                ->on('categories')
                ->cascadeOnDelete();

            $table->foreign('reel_id')
                ->references('id')
                ->on('reels')
                ->cascadeOnDelete();
        });

        Schema::create('tag_reels', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tag_id');
            $table->unsignedBigInteger('reel_id');
            $table->timestamps();
        });

        Schema::table('tag_reels', function (Blueprint $table) {
            $table->index('tag_id', 'tag_id_field_index');
            $table->index('reel_id', 'reel_id_field_index');
            $table->index(['tag_id', 'reel_id'], 'tag_id_reel_id_fields_index');
        });

        Schema::table('tag_reels', function (Blueprint $table) {
            $table->foreign('tag_id')
                ->references('id')
                ->on('tags')
                ->cascadeOnDelete();

            $table->foreign('reel_id')
                ->references('id')
                ->on('reels')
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
        Schema::dropIfExists('reels');
        Schema::dropIfExists('category_reels');
        Schema::dropIfExists('tag_reels');
    }
}
