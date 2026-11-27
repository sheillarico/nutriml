<?php

namespace App\Domain\Predictions\Models;

use Illuminate\Database\Eloquent\Model;

class MunicipalityForecast extends Model
{
    protected $fillable = [
        'indicator', 'target_year', 'predicted_rate', 'lower', 'upper',
        'last_year_rate', 'last_year_change', 'n_last_year', 'method', 'backtest', 'model_version',
    ];

    protected $casts = [
        'predicted_rate'   => 'float',
        'lower'            => 'float',
        'upper'            => 'float',
        'last_year_rate'   => 'float',
        'last_year_change' => 'float',
        'backtest'         => 'array',
    ];
}
