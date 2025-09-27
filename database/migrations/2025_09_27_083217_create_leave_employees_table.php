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
        Schema::create('leave_employees', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id')->index()->description('Reference to users table');
            $table->float('total_leave')->default(0)->description('Total leave balance for the employee');
            $table->float('used_leave')->default(0)->description('Total used leave by the employee');
            $table->float('remaining_leave')->default(0)->description('Remaining leave balance for the employee');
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
        Schema::dropIfExists('leave_employees');
    }
};
