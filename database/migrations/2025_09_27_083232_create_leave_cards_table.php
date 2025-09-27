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
        Schema::create('leave_cards', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id')->index()->description('Reference to users table');
            $table->date('leave_date')->description('Date of the leave');
            $table->float('leave_hours')->default(0)->description('Number of leave hours taken');
            $table->string('leave_type')->description('Type of leave (e.g., sick, vacation)');
            $table->string('reason')->nullable()->description('Reason for the leave');
            $table->string('status')->default('pending')->description('Status of the leave request (e.g., pending, approved, rejected)');
            $table->string('approved_by')->nullable()->description('Reference to the approver (users table)');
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
        Schema::dropIfExists('leave_cards');
    }
};
