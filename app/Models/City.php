<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'sort',
    ];

    public function ads(): HasMany
    {
        return $this->hasMany(Ad::class);
    }
}
