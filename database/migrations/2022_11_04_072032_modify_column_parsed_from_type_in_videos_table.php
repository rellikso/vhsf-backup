<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ModifyColumnParsedFromTypeInVideosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->text('title')->change();
            $table->string('slug', 2048)->change();
            $table->text('meta_title')->change();
            $table->text('meta_description')->change();
            $table->text('meta_keywords')->change();
            $table->text('playlist')->change();
            $table->text('poster')->change();
            $table->text('preview')->change();
            $table->string('parsed_from', 2048)->change();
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
            $table->string('title')->change();
            $table->string('slug')->change();
            $table->string('meta_title')->change();
            $table->string('meta_description')->change();
            $table->string('meta_keywords')->change();
            $table->string('playlist')->change();
            $table->string('poster')->change();
            $table->string('preview')->change();
            $table->string('parsed_from')->change();
        });
    }
}
