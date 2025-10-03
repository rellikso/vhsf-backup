<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBannerBioAndLinkFieldsToUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table
                ->string('banner')
                ->after('avatar')
                ->nullable();

            $table
                ->text('bio')
                ->after('banner')
                ->nullable();

            $table
                ->string('link', 2048)
                ->after('bio')
                ->nullable();

            $table
                ->unsignedTinyInteger('favorite')
                ->after('link')
                ->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['favorite', 'link', 'bio', 'banner']);
        });
    }
}
