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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            // cascade নেই: বিল মুছতে গেলে payment থাকলে database আটকাবে
            $table->foreignId('invoice_id')->constrained('invoices');
            $table->decimal('amount', 10, 2);
            $table->date('paid_on');
            $table->enum('method', ['cash', 'bkash', 'nagad', 'bank']);
            $table->string('reference')->nullable();          // লেনদেন নম্বর
            $table->string('note')->nullable();
            $table->string('receipt_no')->nullable()->unique();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
