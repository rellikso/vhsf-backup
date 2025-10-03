<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ExtendMetaKeywordsField extends Migration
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
                ->text('meta_keywords')
                ->change();
        });

        Schema::table('videos', function (Blueprint $table) {
            $table
                ->text('meta_keywords')
                ->change();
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
            $table
                ->tinyText('meta_keywords')
                ->change();
        });

        Schema::table('videos', function (Blueprint $table) {
            $table
                ->tinyText('meta_keywords')
                ->change();
        });
    }
}
