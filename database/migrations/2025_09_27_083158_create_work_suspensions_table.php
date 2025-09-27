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
        Schema::create('work_suspensions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable()->description('Name of the work suspension reason');
            $table->string('description')->nullable()->description('Description of the work suspension reason');
            $table->date('date_suspended')->nullable()->description('Date when the work suspension is effective');
            $table->time('time_suspended')->nullable()->description('Time In for the work suspension');
            $table->boolean('is_whole_day')->default(false)->description('Indicates if the suspension is for the full day');
            $table->boolean('is_final')->default(false)->description('Indicates if the suspension is final');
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
        Schema::dropIfExists('work_suspensions');
    }
};
