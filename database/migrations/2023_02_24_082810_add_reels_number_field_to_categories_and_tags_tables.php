<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddReelsNumberFieldToCategoriesAndTagsTables extends Migration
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
                ->unsignedBigInteger('reels_number')
                ->after('videos_number')
                ->default(0);
        });

        Schema::table('tags', function (Blueprint $table) {
            $table
                ->unsignedBigInteger('reels_number')
                ->after('videos_number')
                ->default(0);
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
            $table->dropColumn('reels_number');
        });

        Schema::table('tags', function (Blueprint $table) {
            $table->dropColumn('reels_number');
        });
    }
}
