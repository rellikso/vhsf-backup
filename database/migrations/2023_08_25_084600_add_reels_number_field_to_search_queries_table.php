<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddReelsNumberFieldToSearchQueriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('search_queries', function (Blueprint $table) {
            $table
                ->unsignedBigInteger('reels_number')
                ->after('videos_number')
                ->default(0);
        });

        Schema::table('users', function (Blueprint $table) {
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
        Schema::table('search_queries', function (Blueprint $table) {
            $table->dropColumn('reels_number');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('reels_number');
        });
    }
}
