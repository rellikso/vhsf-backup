<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAggregateReelsTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
      Schema::create('categories_aggregates_reels', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('category_id');
        $table->string('creation_interval');

        $table
          ->unsignedBigInteger('reels_number')
          ->default(0);

        $table->timestamps();
      });

      Schema::table('categories_aggregates_reels', function (Blueprint $table) {
        $table->index(['category_id', 'creation_interval'], 'meanful_fields_index');
        $table->index('category_id', 'category_id_field_index');
        $table->index('creation_interval', 'creation_interval_field_index');

        $table->foreign('category_id', 'category_id_reels_foreign')
          ->references('id')
          ->on('categories')
          ->cascadeOnDelete();
      });

      Schema::create('tags_aggregates_reels', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('tag_id');
        $table->string('creation_interval');

        $table
          ->unsignedBigInteger('reels_number')
          ->default(0);

        $table->timestamps();
      });

      Schema::table('tags_aggregates_reels', function (Blueprint $table) {
        $table->index(['tag_id', 'creation_interval'], 'meanful_fields_index');
        $table->index('tag_id', 'tag_id_field_index');
        $table->index('creation_interval', 'creation_interval_field_index');

        $table->foreign('tag_id', 'tag_id_reels_foreign')
          ->references('id')
          ->on('tags')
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
        Schema::dropIfExists('tags_aggregates_reels');
        Schema::dropIfExists('categories_aggregates_reels');
    }
}
