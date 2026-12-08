<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bill_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('utility_bill_id')->constrained('utility_bills')->cascadeOnDelete();
            $table->foreignId('flat_id')->constrained('flats')->cascadeOnDelete();
            $table->decimal('units_used', 12, 2)->default(0);
            $table->decimal('amount', 12, 2);
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->timestamps();

            $table->unique(['utility_bill_id', 'flat_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bill_allocations');
    }
};
