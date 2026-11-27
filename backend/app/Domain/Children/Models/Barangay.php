<?php

namespace App\Domain\Children\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barangay extends Model
{
    protected $fillable = ['name'];

    public function children(): HasMany
    {
        return $this->hasMany(Child::class);
    }
}
