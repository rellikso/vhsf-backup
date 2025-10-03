<?php

use App\Models\Reels;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FixUntitledReelsSlugs extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Reels::where(['title' => '&nbsp;'])
            ->update(['slug' => DB::raw("concat('untitled-', `id`)")]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Reels::where(['title' => '&nbsp;'])
            ->update(['slug' => DB::raw("concat('-nbsp-', `id`)")]);
    }
}
