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
        Schema::create('cars', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('car_model_id')->constrained('car_models')->restrictOnDelete();
            $table->string('vin')->nullable();
            $table->string('registration_plate')->unique();
            $table->boolean('in_service')->default(true);
            $table->timestamps();

            $table->index('car_model_id', 'cars_model_idx');
            $table->index('in_service', 'cars_in_service_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cars');
    }
};
