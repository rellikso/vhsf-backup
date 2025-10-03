<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateTikPornInShortsSitesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::table('shorts_sites')
            ->where('url', '=', 'https://tik.porn')
            ->update([
                'path' => '_next/data/{{{tikporn_param}}}/tags.json',
            ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::table('shorts_sites')
            ->where('url', '=', 'https://tik.porn')
            ->update([
                'path' => '_next/data/JOb-q1UEwbdd9SltURmPh/tags.json',
            ]);
    }
}
