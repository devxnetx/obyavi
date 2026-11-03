<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attribute extends Model
{
    protected $fillable = [
        'category_id',
        'key',
        'name',
        'type',
        'unit',
        'is_required',
        'is_filterable',
        'show_on_card',
        'show_on_page',
        'sort',
        'depends_on_attribute_id',
        'min_value',
        'max_value',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'is_filterable' => 'boolean',
            'show_on_card' => 'boolean',
            'show_on_page' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function dependsOn(): BelongsTo
    {
        return $this->belongsTo(Attribute::class, 'depends_on_attribute_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(AttributeOption::class)->orderBy('sort');
    }

    public static function iconFor(string $key): string
    {
        return match ($key) {
            'condition' => 'badge',
            'make', 'brand' => 'tag',
            'model', 'body' => 'layers',
            'color' => 'droplet',
            'wheel' => 'wheel',
            'deal' => 'card',
            'salary' => 'coin',
            'place' => 'pin',
            'purpose', 'range' => 'map',
            'origin' => 'badge',
            'energy' => 'bolt',
            'year' => 'calendar',
            'mileage' => 'gauge',
            'fuel' => 'fuel',
            'gearbox' => 'cog',
            'power' => 'bolt',
            'drive' => 'drive',
            'seats' => 'users',
            'engine' => 'engine',
            'part' => 'puzzle',
            'area' => 'square',
            'yard' => 'tree',
            'floors', 'floor' => 'stairs',
            'heating' => 'flame',
            'furnishing' => 'sofa',
            'room_type', 'rooms' => 'door',
            'construction' => 'bricks',
            'regulation' => 'map',
            'storage', 'disk' => 'chip',
            'ram' => 'memory',
            'size' => 'ruler',
            'screen' => 'monitor',
            'kind' => 'grid',
            'material' => 'layers',
            'gender', 'sex' => 'user',
            'age' => 'clock',
            'breed' => 'paw',
            'experience', 'position' => 'card',
            'field' => 'briefcase',
            default => 'tag',
        };
    }
}
