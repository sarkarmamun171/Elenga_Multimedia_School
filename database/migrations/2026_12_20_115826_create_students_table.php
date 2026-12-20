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
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            // লগইন account-এর সাথে এক-এক সম্পর্ক
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes');
            $table->foreignId('section_id')->constrained('sections');
            $table->foreignId('academic_session_id')->constrained('academic_sessions');

            $table->unsignedSmallInteger('roll');
            $table->string('guardian_name');
            $table->string('guardian_phone', 20);
            $table->date('date_of_birth')->nullable();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->string('address')->nullable();
            $table->date('admission_date');
            $table->timestamps();

            // একই class+section+session-এ একই roll নয়
            $table->unique(['school_class_id', 'section_id', 'academic_session_id', 'roll'], 'unique_roll_per_section');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
