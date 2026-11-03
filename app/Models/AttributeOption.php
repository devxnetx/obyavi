<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttributeOption extends Model
{
    protected $fillable = [
        'attribute_id',
        'parent_option_id',
        'label',
        'sort',
    ];

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(Attribute::class);
    }

    public function parentOption(): BelongsTo
    {
        return $this->belongsTo(AttributeOption::class, 'parent_option_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(AttributeOption::class, 'parent_option_id');
    }
}
