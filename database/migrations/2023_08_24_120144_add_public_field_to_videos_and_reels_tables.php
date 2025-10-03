<?php

use App\Models\Videos;
use App\Models\Reels;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPublicFieldToVideosAndReelsTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('videos', function (Blueprint $table) {
            $table
                ->boolean('public')
                ->after('approved')
                ->default(TRUE);
        });

        Schema::table('reels', function (Blueprint $table) {
            $table
                ->boolean('public')
                ->after('approved')
                ->default(TRUE);
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->index('public', 'videos_public_field_index');
        });

        Schema::table('reels', function (Blueprint $table) {
            $table->index('public', 'reels_public_field_index');
        });

        Videos::where(['hidden' => 1])
            ->orWhere(['approved' => 0])
            ->update(['public' => 0]);

        Reels::where(['hidden' => 1])
            ->orWhere(['approved' => 0])
            ->update(['public' => 0]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('reels', function (Blueprint $table) {
            $table->dropColumn(['public']);
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn(['public']);
        });
    }
}
