<?php

namespace App\Domain\Children\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Child extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'seq_no', 'full_name', 'sex', 'date_of_birth', 'is_ip_group',
        'guardian_id', 'barangay_id', 'zone', 'address_raw',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'is_ip_group'   => 'boolean',
    ];

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function measurements(): HasMany
    {
        return $this->hasMany(Measurement::class);
    }
}
