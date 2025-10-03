<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RemoveUserIdFromCategoriesAndTagsTables extends Migration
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
                ->dropColumn(['user_id']);
        });

        Schema::table('tags', function (Blueprint $table) {
            $table
                ->dropColumn(['user_id']);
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
              ->unsignedBigInteger('user_id')
              ->after('hidden')
              ->default(0);
        });

        Schema::table('tags', function (Blueprint $table) {
          $table
              ->unsignedBigInteger('user_id')
              ->after('hidden')
              ->default(0);
        });
    }
}
