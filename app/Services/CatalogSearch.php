<?php

namespace App\Services;

use App\Models\Ad;
use App\Models\AdAttributeValue;
use App\Models\Attribute;
use App\Models\AttributeOption;
use App\Models\Category;
use App\Models\City;
use App\Support\BulgarianAlternate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CatalogSearch
{
    private const CATEGORY_LIMIT = 8;

    private const AD_PREVIEW = 3;

    public function suggest(string $term, ?int $cityId): array
    {
        $term = trim($term);
        $city = $cityId ? City::query()->find($cityId) : null;
        $suffix = $city ? ' в '.$city->name : '';
        $moreUrl = route('search', array_filter([
            'q' => $term,
            'city' => $city?->id,
        ]));
        $search = $term === '' ? null : [
            'name' => 'Търси '.$term.$suffix,
            'url' => $moreUrl,
            'count' => 0,
        ];

        if (mb_strlen($term) < 1 || array_filter(BulgarianAlternate::keys($term), fn (string $key) => strlen($key) >= 1) === []) {
            return $this->empty($moreUrl, $search);
        }

        $options = $this->matchingOptions($term);
        $categories = $this->categoryRows($term, $city?->id, $options, $suffix);
        $adIds = $this->matchingAdIds($term, $city?->id, $options->pluck('id'));
        $preview = $this->previewAds($adIds, $suffix);

        if ($search) {
            $search['count'] = count($adIds);
        }

        return [
            'search' => $search,
            'categories' => $categories,
            'ads' => $preview,
            'total' => count($adIds),
            'more' => count($adIds) > 0 ? $this->moreLabel(count($adIds)).$suffix : null,
            'more_url' => $moreUrl,
        ];
    }

    public function ads(string $term, ?int $cityId): Builder
    {
        $term = trim($term);
        $query = Ad::query()->published()->withCard()->latest('published_at')->latest('id');

        if ($cityId) {
            $query->where('city_id', $cityId);
        }

        if ($term === '') {
            return $query;
        }

        $ids = $this->matchingAdIds($term, $cityId, $this->matchingOptions($term)->pluck('id'));

        return $query->whereIn('id', $ids);
    }

    private function matchingOptions(string $term): Collection
    {
        return AttributeOption::query()
            ->with(['attribute.category', 'parentOption'])
            ->whereHas('attribute', fn ($query) => $query->where('type', 'select')->where('is_filterable', true))
            ->get()
            ->filter(fn (AttributeOption $option) => $option->attribute?->category && BulgarianAlternate::matches($option->label, $term))
            ->values();
    }

    private function categoryRows(string $term, ?int $cityId, Collection $options, string $suffix): array
    {
        $rows = [];
        $subtreeCounts = Category::publishedSubtreeCounts($cityId);

        foreach ($options as $option) {
            $attribute = $option->attribute;
            $category = $attribute->category;
            $label = $option->parentOption ? $option->parentOption->label.' '.$option->label : $option->label;
            $rows[] = [
                'rank' => $this->starts($option->label, $term) ? 0 : 2,
                'sort' => [$category->sort, $attribute->sort, $option->sort],
                'name' => $category->name.' '.mb_strtolower($attribute->name).' '.$label,
                'detail' => null,
                'option' => [$category, $attribute->key, $option->label],
                'url' => route('categories.show', array_filter([
                    'category' => $category,
                    'f' => [$attribute->key => [$option->id]],
                    'cities' => $cityId ? [$cityId] : null,
                ])),
            ];
        }

        foreach (Category::query()->orderBy('sort')->get() as $category) {
            if (! BulgarianAlternate::matches($category->name, $term)) {
                continue;
            }

            $rows[] = [
                'rank' => $this->starts($category->name, $term) ? 1 : 3,
                'sort' => [$category->sort, 0, 0],
                'name' => $category->name,
                'detail' => null,
                'count' => (int) ($subtreeCounts[$category->id] ?? 0),
                'url' => route('categories.show', array_filter([
                    'category' => $category,
                    'cities' => $cityId ? [$cityId] : null,
                ])),
            ];
        }

        usort($rows, function (array $left, array $right) {
            return [$left['rank'], $left['sort']] <=> [$right['rank'], $right['sort']];
        });

        $optionCounts = [];

        return array_map(function (array $row) use ($suffix, $cityId, &$optionCounts) {
            if (isset($row['option'])) {
                $cacheKey = $row['option'][0]->id.'|'.$row['option'][1].'|'.$row['option'][2];
                $optionCounts[$cacheKey] ??= $this->optionResultCount($row['option'][0], $row['option'][1], $row['option'][2], $cityId);
                $count = $optionCounts[$cacheKey];
            } else {
                $count = $row['count'];
            }

            return [
                'name' => $row['name'].$suffix,
                'detail' => $row['detail'],
                'url' => $row['url'],
                'count' => $count,
            ];
        }, array_slice($rows, 0, self::CATEGORY_LIMIT));
    }

    private function optionResultCount(Category $category, string $key, string $label, ?int $cityId): int
    {
        $categoryIds = array_unique(array_merge(
            $category->lineage()->pluck('id')->all(),
            $category->subtreeIds(),
        ));
        $attributeIds = Attribute::query()
            ->whereIn('category_id', $categoryIds)
            ->where('key', $key)
            ->pluck('id');
        $optionIds = AttributeOption::query()
            ->whereIn('attribute_id', $attributeIds)
            ->where('label', $label)
            ->pluck('id');

        return Ad::query()
            ->published()
            ->whereIn('category_id', $category->subtreeIds())
            ->when($cityId, fn ($query) => $query->where('city_id', $cityId))
            ->whereHas('values', fn ($values) => $values->whereIn('option_id', $optionIds->all() ?: [0]))
            ->count();
    }

    private function matchingAdIds(string $term, ?int $cityId, Collection $optionIds): array
    {
        $fromOptions = $optionIds->isEmpty()
            ? collect()
            : AdAttributeValue::query()->whereIn('option_id', $optionIds)->pluck('ad_id');

        return Ad::query()
            ->published()
            ->when($cityId, fn ($query) => $query->where('city_id', $cityId))
            ->latest('published_at')
            ->latest('id')
            ->get(['id', 'title', 'description'])
            ->filter(function (Ad $ad) use ($term, $fromOptions) {
                return $fromOptions->contains($ad->id)
                    || BulgarianAlternate::matches($ad->title, $term)
                    || BulgarianAlternate::matches((string) $ad->description, $term);
            })
            ->pluck('id')
            ->all();
    }

    private function previewAds(array $ids, string $suffix): array
    {
        if ($ids === []) {
            return [];
        }

        $previewIds = array_slice($ids, 0, self::AD_PREVIEW);
        $order = array_flip($previewIds);

        return Ad::query()
            ->with('city')
            ->whereIn('id', $previewIds)
            ->get()
            ->sortBy(fn (Ad $ad) => $order[$ad->id] ?? 0)
            ->map(fn (Ad $ad) => [
                'title' => $ad->title.$suffix,
                'meta' => $suffix === ''
                    ? trim($ad->priceLabel().($ad->city ? ' · '.$ad->city->name : ''), ' ·')
                    : $ad->priceLabel(),
                'url' => route('ads.show', $ad),
            ])
            ->values()
            ->all();
    }

    private function starts(string $label, string $term): bool
    {
        foreach (BulgarianAlternate::keys($term) as $needle) {
            if (strlen($needle) < 1) {
                continue;
            }

            foreach (BulgarianAlternate::keys($label) as $form) {
                if (str_starts_with($form, $needle)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function moreLabel(int $total): string
    {
        $word = $total === 1 ? 'резултат' : 'резултата';

        return 'Покажи всички '.$total.' '.$word;
    }

    private function empty(string $moreUrl, ?array $search): array
    {
        return [
            'search' => $search,
            'categories' => [],
            'ads' => [],
            'total' => 0,
            'more' => null,
            'more_url' => $moreUrl,
        ];
    }
}
