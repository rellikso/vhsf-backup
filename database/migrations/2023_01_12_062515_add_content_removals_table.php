<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddContentRemovalsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('content_removals', function (Blueprint $table) {
            $table->id();

            $table
                ->unsignedBigInteger('user_id')
                ->default(0);

            $table->string('email');
            $table->string('legal_name_first');
            $table->string('legal_name_second');

            $table
                ->boolean('check_owner')
                ->default(0);

            $table
                ->boolean('check_sure')
                ->default(0);

            $table->longText('url');

            $table
                ->boolean('nonconsensual')
                ->default(0);

            $table
                ->longText('additional_information')
                ->nullable();

            $table->boolean('approved')
                ->default(0);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('content_removals');
    }
}
