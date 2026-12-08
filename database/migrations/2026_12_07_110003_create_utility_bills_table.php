<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('utility_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meter_id')->constrained('meters')->cascadeOnDelete();
            $table->string('bill_no', 60);
            $table->string('billing_month', 7);
            $table->decimal('amount', 12, 2);
            $table->date('due_date');
            $table->string('status', 20)->default('unpaid');
            $table->string('split_method', 20)->default('equal');
            $table->timestamp('allocated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('utility_bills');
    }
};
