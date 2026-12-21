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
        Schema::create('staff_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->enum('type', ['teacher', 'office']);       // শিক্ষক নাকি অফিস কর্মী
            $table->string('designation');                      // "সহকারী শিক্ষক"
            $table->string('phone', 20);
            $table->string('qualification')->nullable();        // "B.Sc, B.Ed"
            $table->decimal('salary', 10, 2)->nullable();
            $table->date('joining_date');
            $table->date('date_of_birth')->nullable();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->string('address')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_profiles');
    }
};
