<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDurationsTableAndAddFilterDurationFieldToVideosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('durations', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->integer('minimal');
            $table->integer('maximal');
            $table->timestamps();
        });

        Schema::table('durations', function (Blueprint $table) {
            DB::table('durations')->insert([
                [
                    'title' => 'Under 4 minutes',
                    'minimal' => 0,
                    'maximal' => 4,
                ],
                [
                    'title' => '4 - 10 minutes',
                    'minimal' => 4,
                    'maximal' => 10,
                ],
                [
                    'title' => '10 - 30 minutes',
                    'minimal' => 10,
                    'maximal' => 30,
                ],
                [
                    'title' => 'Over 30 minutes',
                    'minimal' => 30,
                    'maximal' => 999999,
                ],
            ]);
        });

        Schema::table('videos', function (Blueprint $table) {
            $table
                ->unsignedBigInteger('filter_duration')
                ->after('duration')
                ->nullable();
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->index('filter_duration', 'filter_duration_field_index');
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->foreign('filter_duration', 'filter_duration_foreign')
                ->references('id')
                ->on('durations');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
      Schema::table('videos', function (Blueprint $table) {
          $table->dropForeign('filter_duration_foreign');
      });

      Schema::table('videos', function (Blueprint $table) {
        $table->dropColumn('filter_duration');
      });

      Schema::dropIfExists('durations');
    }
}
