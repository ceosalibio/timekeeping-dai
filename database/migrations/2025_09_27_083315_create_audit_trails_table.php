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
        Schema::create('audit_trails', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id')->index()->description('Reference to users table');
            $table->string('event')->description('Type of event (e.g., created, updated, deleted)');
            $table->string('module')->description('The model affected by the event');
            $table->text('description')->nullable()->description('Detailed description of the event');
            $table->json('old_values')->nullable()->description('Previous values before the event');
            $table->json('new_values')->nullable()->description('New values after the event');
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
        Schema::dropIfExists('audit_trails');
    }
};
