<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddParsedFromFieldToReelsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('reels', function (Blueprint $table) {
            Schema::table('reels', function (Blueprint $table) {
                $table
                    ->string('parsed_from', 2048)
                    ->after('slug')
                    ->nullable();
            });

            Schema::table('reels', function (Blueprint $table) {
                $table->index('parsed_from', 'parsed_from');
            });
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('reels', function (Blueprint $table) {
            $table->dropIndex('parsed_from');
        });

        Schema::table('reels', function (Blueprint $table) {
            $table->dropColumn('parsed_from');
        });
    }
}
