<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */

     public function shouldRun(): bool {
        return false;
    }
    public function up(): void
    {
        //
         Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('role_name')->unique();
            $table->string('role_description');
             $table->boolean('is_admin')->default(false);
              $table->boolean('is_employee')->default(false);
            $table->string('role_data');
            $table->integer('created_by');
            
            $table->rememberToken();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
          Schema::dropIfExists('roles');
        //
    }
};
