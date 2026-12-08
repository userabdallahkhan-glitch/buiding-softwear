<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rental_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flat_id')->constrained('flats')->cascadeOnDelete();
            $table->foreignId('listed_by')->constrained('users')->cascadeOnDelete();
            $table->decimal('rent_amount', 12, 2);
            $table->decimal('security_deposit', 12, 2)->default(0);
            $table->date('available_from');
            $table->text('description');
            $table->json('photos')->nullable();
            $table->string('status', 30)->default('available');
            $table->boolean('is_approved')->default(false);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['is_approved', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_listings');
    }
};
