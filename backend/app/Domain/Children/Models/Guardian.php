<?php

namespace App\Domain\Children\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Guardian extends Model
{
    use SoftDeletes;

    protected $fillable = ['full_name'];

    public function children(): HasMany
    {
        return $this->hasMany(Child::class);
    }
}
