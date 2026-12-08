<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('owners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('flat_id')->constrained('flats')->cascadeOnDelete();
            $table->date('ownership_start');
            $table->date('ownership_end')->nullable();
            $table->string('id_proof_type', 50)->nullable();
            $table->string('id_proof_no', 100)->nullable();
            $table->string('id_proof_path')->nullable();
            $table->boolean('is_primary')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['flat_id', 'ownership_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('owners');
    }
};
