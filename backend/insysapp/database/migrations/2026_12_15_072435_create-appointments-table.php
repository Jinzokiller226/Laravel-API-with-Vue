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
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('set null');
            $table->foreignId('patient_id')->nullable()->constrained('patient_info')->onDelete('set null');
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->onDelete('set null');
            $table->string('appointment_number');
            $table->dateTime('appointment_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('appointment_type');
            $table->string('status');
            $table->text('notes');
            $table->foreignId('created_by')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
       Schema::dropIfExist('appointments');
    }
};
