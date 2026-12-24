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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('fee_structure_id')->constrained('fee_structures');
            $table->string('title');                          // নামের কপি
            $table->string('period', 10);                     // "2026-12" অথবা "once"
            $table->decimal('amount', 10, 2);                 // টাকার কপি
            $table->decimal('paid_amount', 10, 2)->default(0);
            $table->date('due_date');
            $table->timestamps();

            // একই Student, একই ফি, একই সময়ে একটাই বিল
            $table->unique(['student_id', 'fee_structure_id', 'period']);
            $table->index('due_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
