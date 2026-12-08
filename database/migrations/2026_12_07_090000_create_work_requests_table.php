<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_no', 40)->unique();
            $table->foreignId('raised_by')->constrained('users')->cascadeOnDelete();
            $table->string('category', 30);
            $table->string('location');
            $table->text('description');
            $table->string('photo_path')->nullable();
            $table->string('priority', 20)->default('medium');
            $table->string('status', 20)->default('submitted');
            $table->foreignId('assigned_to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->decimal('cost_estimate', 12, 2)->nullable();
            $table->decimal('actual_cost', 12, 2)->nullable();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->boolean('is_emergency')->default(false);
            $table->timestamps();

            $table->index(['is_emergency', 'status', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_requests');
    }
};
