<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class TruncateTablesFromOldData extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();

        $tables = [
            'categories',
            'categories_aggregates',
            'categories_aggregates_reels',
            'category_reels',
            'category_users',
            'category_videos',
            'comments',
            'reels',
            'reels_comments',
            'tags',
            'tag_reels',
            'tag_users',
            'tag_videos',
            'tags_aggregates',
            'tags_aggregates_reels',
            'videos',
        ];

        foreach ($tables as $table)
            DB::table($table)->truncate();

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        echo "This migration can't be reverted!!!\n";
    }
}
