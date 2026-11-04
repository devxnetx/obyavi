<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Category extends Model
{
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'icon',
        'sort',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort');
    }

    public function fields(): HasMany
    {
        return $this->hasMany(Attribute::class)->orderBy('sort');
    }

    public function ads(): HasMany
    {
        return $this->hasMany(Ad::class);
    }

    public function lineage(): Collection
    {
        $line = collect([$this]);
        $parent = $this->parent;

        while ($parent) {
            $line->prepend($parent);
            $parent = $parent->parent;
        }

        return $line;
    }

    public function effectiveAttributes(): Collection
    {
        $merged = collect();

        foreach ($this->lineage() as $category) {
            $category->loadMissing('fields.options');

            foreach ($category->fields as $attribute) {
                $merged->put($attribute->key, $attribute);
            }
        }

        return $merged->sortBy('sort')->values();
    }

    public function subtreeIds(): array
    {
        $this->loadMissing('children');
        $ids = [$this->id];

        foreach ($this->children as $child) {
            $ids = array_merge($ids, $child->subtreeIds());
        }

        return $ids;
    }

    public static function publishedSubtreeCounts(?int $cityId = null): array
    {
        $direct = Ad::query()
            ->published()
            ->when($cityId, fn ($query) => $query->where('city_id', $cityId))
            ->selectRaw('category_id, COUNT(*) as aggregate')
            ->groupBy('category_id')
            ->pluck('aggregate', 'category_id');

        $byParent = self::query()
            ->get(['id', 'parent_id'])
            ->groupBy(fn (self $category) => $category->parent_id ?? 0);

        $totals = [];
        $walk = function (int $id) use (&$walk, &$totals, $byParent, $direct): int {
            if (array_key_exists($id, $totals)) {
                return $totals[$id];
            }

            $total = (int) ($direct[$id] ?? 0);

            foreach ($byParent->get($id, []) as $child) {
                $total += $walk($child->id);
            }

            return $totals[$id] = $total;
        };

        foreach ($byParent->flatten(1) as $category) {
            $walk($category->id);
        }

        return $totals;
    }

    public static function assignPublishedCounts(iterable ...$groups): void
    {
        self::applyPublishedCounts(null, $groups);
    }

    public static function assignPublishedCountsInCity(int $cityId, iterable ...$groups): void
    {
        self::applyPublishedCounts($cityId, $groups);
    }

    private static function applyPublishedCounts(?int $cityId, array $groups): void
    {
        $counts = self::publishedSubtreeCounts($cityId);

        foreach ($groups as $group) {
            foreach ($group as $category) {
                $category->ads_count = $counts[$category->id] ?? 0;
            }
        }
    }
}
