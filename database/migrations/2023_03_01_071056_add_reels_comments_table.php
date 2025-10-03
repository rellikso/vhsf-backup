<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddReelsCommentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('reels_comments', function (Blueprint $table) {
            $table->id();

            $table
                ->unsignedBigInteger('user_id')
                ->default(0);

            $table
                ->unsignedBigInteger('reel_id');

            $table->longText('comment');
            $table->timestamps();
        });

        Schema::table('reels_comments', function (Blueprint $table) {
            $table->foreign('reel_id')
                ->references('id')
                ->on('reels')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('reels_comments');
    }
}
