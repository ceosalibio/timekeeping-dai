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
        Schema::create('time_entries', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id')->index()->description('Reference to users table');
            $table->unsignedBigInteger('schedule_id')->index()->description('Reference to schedules table');
            $table->datetime('time_in')->nullable()->description('Actual Time In');
            $table->datetime('time_out')->nullable()->description('Actual Time Out');
            $table->time('break_in')->nullable()->description('Actual Break Start');
            $table->time('break_out')->nullable()->description('Actual Break End');
            $table->boolean('on_leave')->default(false)->description('Indicates if the entry is for a leave');
            $table->string('leave_type')->nullable()->description('Type of leave if on_leave is true');
            $table->boolean('is_approved')->default(false)->description('Indicates if the time entry is approved');
            $table->boolean('with_dtr_corrected')->default(false)->description('Indicates if the entry has DTR corrections');
            $table->string('source')->nullable()->description('Source of the time entry (e.g., manual, biometric)');
            $table->string('status')->nullable()->description('Status of the time entry (e.g., pending, approved, rejected)');
            $table->longText('accomplishment_report')->nullable()->description('Details of work accomplished during the shift');
            $table->string('remarks')->nullable()->description('Additional remarks for the time entry');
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
        Schema::dropIfExists('time_entries');
    }
};
