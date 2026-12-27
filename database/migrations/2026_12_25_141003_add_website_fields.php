<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            $table->string('tagline', 150)->nullable();
            $table->text('about_text')->nullable();
            $table->string('principal_name', 100)->nullable();
            $table->text('principal_message')->nullable();
            $table->string('facebook_url')->nullable();
        });

        Schema::table('notices', function (Blueprint $table) {
            // ডিফল্ট false: Admin নিজে টিক না দিলে কিছুই বাইরে যায় না
            $table->boolean('show_on_website')->default(false)->after('is_pinned');
        });
    }

    public function down(): void
    {
        Schema::table('notices', fn (Blueprint $t) => $t->dropColumn('show_on_website'));
        Schema::table('school_settings', fn (Blueprint $t) => $t->dropColumn([
            'tagline', 'about_text', 'principal_name', 'principal_message', 'facebook_url',
        ]));
    }
};