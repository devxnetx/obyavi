<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdAttributeValue extends Model
{
    protected $fillable = [
        'ad_id',
        'attribute_id',
        'option_id',
        'value_number',
        'value_text',
    ];

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(Attribute::class);
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(AttributeOption::class, 'option_id');
    }

    public function display(): string
    {
        if ($this->option) {
            return $this->option->label;
        }

        if ($this->value_number !== null) {
            $number = $this->value_number;
            $formatted = ($this->attribute?->unit === null && $number < 10000)
                ? (string) $number
                : number_format($number, 0, ',', ' ');

            return $this->attribute?->unit ? $formatted.' '.$this->attribute->unit : $formatted;
        }

        return (string) $this->value_text;
    }
}
