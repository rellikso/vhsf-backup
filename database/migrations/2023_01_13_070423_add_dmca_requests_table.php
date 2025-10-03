<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDmcaRequestsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('dmca_requests', function (Blueprint $table) {
            $table->id();

            $table
                ->unsignedBigInteger('user_id')
                ->default(0);

            $table->longText('url');

            $table
                ->string('description')
                ->nullable();

            $table->string('first_name');
            $table->string('last_name');
            $table->string('full_name');
            $table->string('address');
            $table->string('copyright_holder');
            $table->string('city');
            $table->string('state');

            $table
                ->string('country')
                ->nullable();

            $table->string('zip');
            $table->string('phone');
            $table->string('email');

            $table
                ->boolean('check_owner')
                ->default(0);

            $table
                ->boolean('check_sure')
                ->default(0);

            $table
                ->boolean('check_liability')
                ->default(0);

            $table
                ->boolean('check_information_accurate')
                ->default(0);

            $table
                ->boolean('check_acknowledge_termination')
                ->default(0);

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
        Schema::dropIfExists('dmca_requests');
    }
}
