<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('municipality_forecasts', function (Blueprint $table) {
            $table->id();
            $table->string('indicator', 20);                     // underweight|stunting|wasting|overweight|any
            $table->unsignedSmallInteger('target_year');
            $table->decimal('predicted_rate', 6, 4);             // 0.1234 = 12.34%
            $table->decimal('lower', 6, 4);
            $table->decimal('upper', 6, 4);
            $table->decimal('last_year_rate', 6, 4)->nullable();
            $table->decimal('last_year_change', 7, 4)->nullable();   // change from the year before last year
            $table->unsignedInteger('n_last_year')->default(0);
            $table->string('method', 30);
            $table->json('backtest')->nullable();                // how well the method did on past years
            $table->string('model_version', 40);
            $table->timestamps();

            $table->unique(['indicator', 'target_year', 'model_version'], 'municipality_forecast_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('municipality_forecasts');
    }
};
