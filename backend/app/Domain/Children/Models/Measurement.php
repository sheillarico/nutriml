<?php

namespace App\Domain\Children\Models;

use App\Domain\Imports\Models\ImportBatch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Measurement extends Model
{
    protected $fillable = [
        'child_id', 'barangay_id', 'import_batch_id', 'date_measured', 'measured_year',
        'weight', 'height', 'age_months', 'age_days',
        'wfa_status', 'hfa_status', 'wfh_status',
        'is_underweight', 'is_stunted', 'is_wasted', 'is_overweight',
        'deworming', 'vitamins', 'immunization', 'breastfeeding',
        'recent_illness', 'feeding_program',
    ];

    protected $casts = [
        'date_measured'  => 'date',
        'weight'         => 'decimal:2',
        'height'         => 'decimal:1',
        'is_underweight' => 'boolean',
        'is_stunted'     => 'boolean',
        'is_wasted'      => 'boolean',
        'is_overweight'  => 'boolean',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class);
    }
}
