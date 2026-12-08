<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('block_id')->constrained('blocks')->cascadeOnDelete();
            $table->integer('floor');
            $table->string('flat_no', 30);
            $table->unsignedInteger('area_sqft');
            $table->string('bhk', 20);
            $table->string('occupancy_status', 30)->default('vacant');
            $table->string('bill_to', 20)->default('owner');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['block_id', 'flat_no']);
            $table->index('occupancy_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flats');
    }
};
