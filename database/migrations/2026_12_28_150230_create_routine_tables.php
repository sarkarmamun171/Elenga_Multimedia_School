<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ঘণ্টার তালিকা: সব Class-এ একই সময়
        Schema::create('routine_periods', function (Blueprint $t) {
            $t->id();
            $t->string('name', 50);          // ১ম ঘণ্টা, টিফিন
            $t->time('start_time');
            $t->time('end_time');
            $t->boolean('is_break')->default(false); // টিফিন/বিরতি হলে ক্লাস বসানো যাবে না
            $t->timestamps();
        });

        // রুটিনের এক-একটি ঘর: Section + দিন + ঘণ্টা
        Schema::create('routine_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('section_id')->constrained('sections')->cascadeOnDelete();
            $t->unsignedTinyInteger('day');
            $t->foreignId('routine_period_id')->constrained('routine_periods')->restrictOnDelete();
            $t->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $t->foreignId('teacher_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->string('room', 30)->nullable();
            $t->timestamps();

            // একটি Section-এর একই দিন-ঘণ্টায় একটাই ক্লাস
            $t->unique(['section_id', 'day', 'routine_period_id'], 'unique_slot_per_section');
            // একজন শিক্ষক একই দিন-ঘণ্টায় একটাই জায়গায় (teacher null হলে এটা খাটে না)
            $t->unique(['teacher_id', 'day', 'routine_period_id'], 'unique_teacher_per_slot');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('routine_entries');
        Schema::dropIfExists('routine_periods');
    }
};