<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class PuttingOrderInLinkTablesIndicesPartOne extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('category_reels', function (Blueprint $table) {
            $table->dropColumn(['created_at', 'updated_at']);
        });
        
        Schema::table('category_users', function (Blueprint $table) {
            $table->dropColumn(['created_at', 'updated_at']);
        });
        
        Schema::table('category_videos', function (Blueprint $table) {
            $table->dropColumn(['created_at', 'updated_at']);
        });
        
        Schema::table('tag_reels', function (Blueprint $table) {
            $table->dropColumn(['created_at', 'updated_at']);
        });
        
        Schema::table('tag_users', function (Blueprint $table) {
            $table->dropColumn(['created_at', 'updated_at']);
        });
        
        Schema::table('tag_videos', function (Blueprint $table) {
            $table->dropColumn(['created_at', 'updated_at']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('link_tables_indexes', function (Blueprint $table) {
            echo "This migration can't be undone!\n";
        });
    }
}
