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
            $table->string('employee_id')->index()->comment('Reference to users table');
            $table->float('total_leave')->default(0)->comment('Total leave balance for the employee');
            $table->float('used_leave')->default(0)->comment('Total used leave by the employee');
            $table->float('remaining_leave')->default(0)->comment('Remaining leave balance for the employee');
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
        Schema::dropIfExists('leave_employees');
    }
};
