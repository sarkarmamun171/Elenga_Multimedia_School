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
       Schema::create('fee_structures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_session_id')->constrained('academic_sessions');
            $table->foreignId('school_class_id')->constrained('school_classes');
            $table->string('name');                                   // "মাসিক বেতন"
            $table->decimal('amount', 10, 2);
            $table->enum('frequency', ['monthly', 'once']);           // প্রতি মাসে / একবার
            $table->unsignedTinyInteger('due_day')->default(10);      // মাসের কত তারিখের মধ্যে
            $table->timestamps();

            $table->unique(['academic_session_id', 'school_class_id', 'name'], 'unique_fee_per_class');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fee_structures');
    }
};
