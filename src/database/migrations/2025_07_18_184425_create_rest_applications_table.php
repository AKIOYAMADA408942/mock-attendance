<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRestApplicationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('rest_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rest_id')->unique()->nullable()->constrained()->cascadeOnDelete();
            $table->time('new_resting_start');
            $table->time('new_resting_end');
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
        Schema::dropIfExists('rest_applications');
    }
}
