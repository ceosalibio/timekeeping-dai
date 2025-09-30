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
            $table->string('employee_id')->index()->comment('Reference to users table');
            $table->date('leave_date')->comment('Date of the leave');
            $table->float('leave_hours')->default(0)->comment('Number of leave hours taken');
            $table->string('leave_type')->comment('Type of leave (e.g., sick, vacation)');
            $table->string('reason')->nullable()->comment('Reason for the leave');
            $table->string('status')->default('pending')->comment('Status of the leave request (e.g., pending, approved, rejected)');
            $table->string('approved_by')->nullable()->comment('Reference to the approver (users table)');
            $table->string('created_by')->nullable()->comment('Created By');
            $table->string('updated_by')->nullable()->comment('Updated By');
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
