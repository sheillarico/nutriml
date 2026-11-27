<?php

namespace App\Domain\Predictions\Models;

use App\Domain\Children\Models\Barangay;
use App\Domain\Children\Models\Child;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChildPrediction extends Model
{
    protected $fillable = [
        'child_id', 'barangay_id', 'based_on_measurement_id', 'last_measured',
        'predicted_status', 'confidence', 'p_underweight', 'risk_level',
        'probabilities', 'history_length', 'model_version', 'predicted_at',
    ];

    protected $casts = [
        'confidence'    => 'float',
        'p_underweight' => 'float',
        'probabilities' => 'array',
        'last_measured'  => 'date',
        'predicted_at'  => 'datetime',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }
}
