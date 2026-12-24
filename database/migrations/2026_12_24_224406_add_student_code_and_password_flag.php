<?php

use App\Models\Student;
use App\Services\StudentCode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false)->after('is_active');
        });

        Schema::table('school_settings', function (Blueprint $table) {
            $table->string('school_code', 10)->default('ELG');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->string('student_code', 30)->nullable()->unique();
        });

        // আগে থেকে থাকা Student-দের ID বসিয়ে দিই
        Student::whereNull('student_code')->orderBy('id')->each(function ($s) {
            $s->update(['student_code' => StudentCode::next()]);
        });
    }

    public function down(): void
    {
        Schema::table('students', fn (Blueprint $t) => $t->dropColumn('student_code'));
        Schema::table('school_settings', fn (Blueprint $t) => $t->dropColumn('school_code'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('must_change_password'));
    }
};