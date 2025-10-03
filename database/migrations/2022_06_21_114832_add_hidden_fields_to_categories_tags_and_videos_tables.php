<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddHiddenFieldsToCategoriesTagsAndVideosTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('categories', function (Blueprint $table) {
            $table
                ->boolean('hidden')
                ->after('meta_keywords')
                ->default(FALSE);
        });

        Schema::table('tags', function (Blueprint $table) {
            $table
                ->boolean('hidden')
                ->after('tag')
                ->default(FALSE);
        });

        Schema::table('videos', function (Blueprint $table) {
            $table
                ->boolean('hidden')
                ->after('parsed_from')
                ->default(FALSE);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['hidden']);
        });

        Schema::table('tags', function (Blueprint $table) {
            $table->dropColumn(['hidden']);
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn(['hidden']);
        });
    }
}
