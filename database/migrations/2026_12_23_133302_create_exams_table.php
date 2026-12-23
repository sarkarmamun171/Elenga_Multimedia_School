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
        Schema::create('exams', function (Blueprint $table) {
    $table->id();
    $table->foreignId('academic_session_id')->constrained('academic_sessions');
    $table->string('name');
    $table->unsignedSmallInteger('full_marks')->default(100);
    $table->date('start_date');
    $table->date('end_date');
    $table->boolean('is_published')->default(false);
    $table->timestamps();

    $table->unique(['academic_session_id', 'name']);
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exams');
    }
};
