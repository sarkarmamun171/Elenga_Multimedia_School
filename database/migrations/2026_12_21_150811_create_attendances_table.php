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
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes');
            $table->foreignId('section_id')->constrained('sections');
            $table->date('date');
            $table->enum('status', ['present', 'absent', 'late', 'leave']);
            $table->string('note')->nullable();
            // কে নিয়েছে (user মুছলেও রেকর্ড থাকবে)
            $table->foreignId('taken_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // একজনের একদিনে একটাই রেকর্ড
            $table->unique(['student_id', 'date']);
            $table->index(['school_class_id', 'section_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
