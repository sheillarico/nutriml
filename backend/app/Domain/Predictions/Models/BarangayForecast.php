<?php

namespace App\Domain\Predictions\Models;

use App\Domain\Children\Models\Barangay;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarangayForecast extends Model
{
    protected $fillable = [
        'barangay_id', 'indicator', 'target_year',
        'predicted_rate', 'lower', 'upper', 'last_year_rate', 'n_last_year', 'low_data',
        'method', 'model_version',
    ];

    protected $casts = [
        'predicted_rate' => 'float',
        'lower'          => 'float',
        'upper'          => 'float',
        'last_year_rate' => 'float',
        'low_data'       => 'boolean',
    ];

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }
}
