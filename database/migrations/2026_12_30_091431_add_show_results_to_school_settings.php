<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_settings', function (Blueprint $t) {
            // নিরাপদ ডিফল্ট: বন্ধ। Admin ইচ্ছে করে চালু করবে
            $t->boolean('show_results_on_website')->default(false)->after('facebook_url');
        });
    }

    public function down(): void
    {
        Schema::table('school_settings', function (Blueprint $t) {
            $t->dropColumn('show_results_on_website');
        });
    }
};