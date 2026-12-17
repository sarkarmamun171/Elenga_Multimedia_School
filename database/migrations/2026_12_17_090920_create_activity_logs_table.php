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
    Schema::create('activity_logs', function (Blueprint $table) {
        $table->id();
        // কে করল (user মুছলেও log থাকবে, তাই nullOnDelete)
        $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
        $table->string('action');          // user.created, user.updated, user.deactivated...
        $table->string('description');     // পড়ার মতো বাক্য
        $table->string('icon')->default('📝');
        $table->timestamps();

        $table->index('created_at');       // সাম্প্রতিক খোঁজা দ্রুত করে
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
