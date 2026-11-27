<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('children', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('seq_no')->nullable();       // "CHILD SEQ." from the list
            $table->string('full_name');
            $table->string('sex', 1)->nullable();                // M | F
            $table->date('date_of_birth')->nullable();
            $table->boolean('is_ip_group')->default(false);
            $table->foreignId('guardian_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('barangay_id')->constrained()->restrictOnDelete();
            $table->string('zone', 4)->nullable();               // e.g. 4B
            $table->string('address_raw')->nullable();           // original CSV text, kept for audit
            $table->timestamps();
            $table->softDeletes();

            $table->index(['full_name', 'date_of_birth']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('children');
    }
};
