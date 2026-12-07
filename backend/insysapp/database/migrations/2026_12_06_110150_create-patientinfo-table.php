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
           Schema::create('patient_info', function (Blueprint $table) {
            $table->id();
            $table->string('patient_name');
            $table->string('patient_address');
            $table->string('patient_email');
            $table->string('patient_contact');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('set null');
            $table->string('is_active');
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
        });

        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
         Schema::dropIfExists('patient_info');
    }
};
