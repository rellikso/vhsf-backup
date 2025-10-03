<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSearchQueriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('search_queries', function (Blueprint $table) {
            $table->id();
            $table->text('search_query');

            $table
                ->unsignedBigInteger('counter')
                ->default(1);

            $table->timestamps();
        });

        Schema::table('search_queries', function (Blueprint $table) {
            $table->index('search_query', 'search_query_field_index');
            $table->index('counter', 'counter_field_index');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('search_queries');
    }
}
