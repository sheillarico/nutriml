<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained()->cascadeOnDelete();
            $table->foreignId('barangay_id')->constrained()->restrictOnDelete();   // barangay AT THE TIME of measurement
            $table->foreignId('import_batch_id')->nullable()->constrained()->nullOnDelete();

            $table->date('date_measured');
            $table->unsignedSmallInteger('measured_year')->index();   // set by the ingest service
            $table->decimal('weight', 5, 2)->nullable();              // kg
            $table->decimal('height', 5, 1)->nullable();              // cm
            $table->unsignedSmallInteger('age_months')->nullable();   // recomputed server-side
            $table->unsignedInteger('age_days')->nullable();

            // Normalized status codes
            $table->string('wfa_status', 4)->nullable()->index();     // N, MUW, SUW
            $table->string('hfa_status', 4)->nullable()->index();     // N, MSt, SSt, T
            $table->string('wfh_status', 10)->nullable()->index();    // N, MW/MAM, SW/SAM, OW, Ob

            // Indicator flags derived from the statuses (make GROUP BY queries trivial)
            $table->boolean('is_underweight')->nullable();
            $table->boolean('is_stunted')->nullable();
            $table->boolean('is_wasted')->nullable();
            $table->boolean('is_overweight')->nullable();

            // Risk factors, kept as the original text for now
            $table->string('deworming')->nullable();
            $table->string('vitamins')->nullable();
            $table->string('immunization')->nullable();
            $table->string('breastfeeding', 20)->nullable();
            $table->string('recent_illness')->nullable();
            $table->string('feeding_program', 20)->nullable();

            $table->timestamps();

            $table->index(['barangay_id', 'measured_year']);                 // barangay-by-year statistics
            $table->unique(['child_id', 'date_measured']);            // re-uploading a file cannot duplicate rows
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('measurements');
    }
};
