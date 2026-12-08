<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('water_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('source', 20);
            $table->string('slot_name', 100);
            $table->string('start_time', 10);
            $table->string('end_time', 10);
            $table->string('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('water_schedules');
    }
};
