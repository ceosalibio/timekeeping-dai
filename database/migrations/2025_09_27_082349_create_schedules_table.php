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
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shift_id')->index()->description('Reference to shifts table');
            $table->string('employee_id')->index()->description('Reference to users table');
            $table->date('schedule_date')->description('Date of the schedule');
            $table->unsignedTinyInteger('holiday')->nullable()->description('Indicates if the day is a holiday');
            $table->unsignedTinyInteger('work_suspended')->nullable()->description('Indicates if the work is suspended');
            $table->string('remarks')->nullable()->description('Additional remarks for the schedule');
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
        Schema::dropIfExists('schedules');
    }
};
