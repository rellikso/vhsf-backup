<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCategoriesAggregateTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('categories_aggregates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->string('creation_interval');
            $table->unsignedBigInteger('duration_id');
            $table->string('resolution');

            $table
                ->unsignedBigInteger('videos_number')
                ->default(0);

            $table->timestamps();
        });

        Schema::table('categories_aggregates', function (Blueprint $table) {
            $table->index(['category_id', 'creation_interval', 'duration_id', 'resolution'], 'meanful_fields_index');
            $table->index('category_id', 'category_id_field_index');
            $table->index('creation_interval', 'creation_interval_field_index');
            $table->index('duration_id', 'duration_id_field_index');
            $table->index('resolution', 'resolution_field_index');

            $table->foreign('duration_id', 'categories_duration_id_foreign')
                ->references('id')
                ->on('durations')
                ->cascadeOnDelete();

            $table->foreign('category_id', 'category_id_foreign')
                ->references('id')
                ->on('categories')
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
        Schema::dropIfExists('categories_aggregates');
    }
}
