<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->time('time_in')->nullable()->description('Time In');
            $table->time('time_out')->nullable()->description('Time Out');
            $table->boolean('is_remote')->default(false)->description('when staff is working remotely');
            $table->boolean('is_traverse')->default(false)->description('when staff is working in a different location');
            $table->time('max_time_in')->nullable()->description('Max Time In');
            $table->boolean('is_no_break')->default(false)->description('No Break');
            $table->time('break_in')->nullable()->description('Break Start');
            $table->time('break_out')->nullable()->description('Break End');
            $table->string('description')->nullable()->description('Description');
            $table->integer('min_work_hours')->default(0)->description('minimum required work hours');
            $table->string('color')->default('#000000')->description('Color legend for shift');
            $table->string('created_by')->nullable()->description('Created By');
            $table->string('updated_by')->nullable()->description('Updated By');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};
