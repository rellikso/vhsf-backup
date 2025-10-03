<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInProgressTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('in_progress', function (Blueprint $table) {
            $table->id();

            $table->engine = 'MyISAM';

            $table
                ->unsignedBigInteger('video_id');

            $table
                ->boolean('in_progress')
                ->default(FALSE);

            $table->timestamps();
        });

        Schema::table('in_progress', function (Blueprint $table) {
            $table->foreign('video_id')
                ->references('id')
                ->on('videos')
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
        Schema::dropIfExists('in_progress');
    }
}
