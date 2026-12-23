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
        Schema::create('marks', function (Blueprint $table) {
    $table->id();
    $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
    $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
    $table->foreignId('subject_id')->constrained('subjects');
    $table->decimal('marks', 5, 2)->nullable();
    $table->boolean('is_absent')->default(false);
    $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamps();

    // একজনের একটি পরীক্ষার একটি বিষয়ে একটাই নম্বর
    $table->unique(['exam_id', 'student_id', 'subject_id']);
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('marks');
    }
};
