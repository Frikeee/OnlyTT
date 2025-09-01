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
        Schema::create('comfort_category_employee_positions', function (Blueprint $table) {
            $table->unsignedBigInteger('comfort_category_id');
            $table->unsignedBigInteger('employee_position_id');

            $table->primary(['comfort_category_id', 'employee_position_id']);

            $table->foreign('comfort_category_id')
                ->references('id')->on('comfort_categories')->restrictOnDelete();

            $table->foreign('employee_position_id')
                ->references('id')->on('employee_positions')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('comfort_category_position_pivot');
    }
};
