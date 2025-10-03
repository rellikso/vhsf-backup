<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSitemapsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('sitemap', function (Blueprint $table) {
            $table->id();

            $table
                ->string('prefix')
                ->nullable();

            $table
                ->string('loc');

            $table
                ->timestamp('lastmod');

            $table
                ->string('changefreq');

            $table
                ->unsignedFloat('priority', 1, 1);

            $table->timestamps();
        });

        Schema::table('sitemap', function (Blueprint $table) {
            $table->unique(['prefix', 'loc'], 'sitemap_prefix_loc');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('sitemap');
    }
}
