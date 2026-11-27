<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barangay_forecasts', function (Blueprint $table) {
            $table->string('method', 30)->nullable()->after('model_version');
            $table->decimal('last_year_rate', 6, 4)->nullable()->after('upper');
            $table->unsignedInteger('n_last_year')->default(0)->after('last_year_rate');
            $table->boolean('low_data')->default(false)->after('n_last_year');
        });
    }

    public function down(): void
    {
        Schema::table('barangay_forecasts', function (Blueprint $table) {
            $table->dropColumn(['method', 'last_year_rate', 'n_last_year', 'low_data']);
        });
    }
};
