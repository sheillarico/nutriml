<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barangay_forecasts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barangay_id')->constrained()->cascadeOnDelete();
            $table->string('indicator', 20);                       // underweight|stunting|wasting|overweight|any
            $table->unsignedSmallInteger('target_year');
            $table->decimal('predicted_rate', 6, 4);               // 0.1234 = 12.34%
            $table->decimal('lower', 6, 4);
            $table->decimal('upper', 6, 4);
            $table->string('model_version', 40);
            $table->timestamps();

            $table->unique(['barangay_id', 'indicator', 'target_year', 'model_version'], 'forecast_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barangay_forecasts');
    }
};
