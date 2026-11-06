<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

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

    public static function publishedCounts(?Category $category = null): Collection
    {
        return Ad::query()
            ->published()
            ->when($category, fn ($query) => $query->whereIn('category_id', $category->subtreeIds()))
            ->selectRaw('city_id, COUNT(*) as aggregate')
            ->groupBy('city_id')
            ->pluck('aggregate', 'city_id')
            ->map(fn ($count) => (int) $count);
    }
}
