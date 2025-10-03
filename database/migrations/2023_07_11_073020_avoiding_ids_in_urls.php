<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AvoidingIdsInUrls extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::table('categories')
            ->update([
                'category_slug' => DB::raw("CONCAT(`category_slug`, '-', `id`)"),
            ]);

        DB::table('reels')
            ->update([
                'slug' => DB::raw("CONCAT(`slug`, '-', `id`)"),
            ]);

        DB::table('tags')
            ->update([
                'tag' => DB::raw("REGEXP_REPLACE(`tag`, '-{2,}', '-')"),
            ]);

        Schema::table('tags', function (Blueprint $table) {
            $table
                ->string('slug')
                ->after('tag');
        });

        DB::table('tags')
            ->update([
                'slug' => DB::raw("CONCAT(`tag`, '-', `id`)"),
            ]);

        Schema::table('users', function (Blueprint $table) {
            $table
                ->string('slug')
                ->after('username');
        });

        DB::table('users')
            ->update([
                'slug' => DB::raw("LOWER(CONCAT(REGEXP_REPLACE(`username`, '[^a-zA-Z0-9]+', '-'), '-', `id`))"),
            ]);

        DB::table('videos')
            ->update([
                'slug' => DB::raw("CONCAT(`slug`, '-', `id`)"),
            ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::table('videos')
            ->update([
                'slug' => DB::raw("REGEXP_REPLACE(`slug`, '-\\\\d+$', '')"),
            ]);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('slug');
        });

        Schema::table('tags', function (Blueprint $table) {
            $table->dropColumn('slug');
        });

        DB::table('reels')
            ->update([
                'slug' => DB::raw("REGEXP_REPLACE(`slug`, '-\\\\d+$', '')"),
            ]);

        DB::table('categories')
            ->update([
                'category_slug' => DB::raw("REGEXP_REPLACE(`category_slug`, '-\\\\d+$', '')"),
            ]);
    }
}
