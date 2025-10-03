<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMetaFieldsToCategoryAndVideoTables extends Migration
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
                ->string('meta_title')
                ->after('category_slug')
                ->nullable();

            $table
                ->tinyText('meta_description')
                ->after('meta_title')
                ->nullable();

            $table
                ->tinyText('meta_keywords')
                ->after('meta_description')
                ->nullable();
        });

        Schema::table('videos', function (Blueprint $table) {
            $table
                ->string('meta_title')
                ->after('description')
                ->nullable();

            $table
                ->tinyText('meta_description')
                ->after('meta_title')
                ->nullable();

            $table
                ->tinyText('meta_keywords')
                ->after('meta_description')
                ->nullable();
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
            $table->dropColumn(['meta_title', 'meta_description', 'meta_keywords']);
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn(['meta_title', 'meta_description', 'meta_keywords']);
        });
    }
}
