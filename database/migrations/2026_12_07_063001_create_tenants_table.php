<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('flat_id')->constrained('flats')->cascadeOnDelete();
            $table->date('lease_start');
            $table->date('lease_end')->nullable();
            $table->decimal('rent_amount', 12, 2)->default(0);
            $table->decimal('security_deposit', 12, 2)->default(0);
            $table->unsignedTinyInteger('occupants_count')->default(1);
            $table->boolean('police_verified')->default(false);
            $table->string('police_verification_path')->nullable();
            $table->string('id_proof_path')->nullable();
            $table->string('status', 20)->default('active');
            $table->date('moved_out_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['flat_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
