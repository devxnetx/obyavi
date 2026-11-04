<?php

namespace App\Services;

use App\Models\Ad;
use App\Models\AdAttributeValue;
use App\Models\AttributeOption;
use App\Models\Category;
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
        $moreUrl = route('search', array_filter([
            'q' => $term,
            'city' => $cityId,
        ]));

        if (mb_strlen($term) < 2 || array_filter(BulgarianAlternate::keys($term), fn (string $key) => strlen($key) >= 2) === []) {
            return $this->empty($moreUrl);
        }

        $options = $this->matchingOptions($term);
        $categories = $this->categoryRows($term, $cityId, $options);
        $adIds = $this->matchingAdIds($term, $cityId, $options->pluck('id'));
        $preview = $this->previewAds($adIds);

        return [
            'categories' => $categories,
            'ads' => $preview,
            'total' => count($adIds),
            'more' => count($adIds) > 0 ? $this->moreLabel(count($adIds)) : null,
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

    private function categoryRows(string $term, ?int $cityId, Collection $options): array
    {
        $rows = [];

        foreach ($options as $option) {
            $attribute = $option->attribute;
            $category = $attribute->category;
            $label = $option->parentOption ? $option->parentOption->label.' '.$option->label : $option->label;
            $rows[] = [
                'rank' => $this->starts($option->label, $term) ? 0 : 2,
                'sort' => [$category->sort, $attribute->sort, $option->sort],
                'name' => $category->name.' '.mb_strtolower($attribute->name).' '.$label,
                'detail' => null,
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
                'url' => route('categories.show', array_filter([
                    'category' => $category,
                    'cities' => $cityId ? [$cityId] : null,
                ])),
            ];
        }

        usort($rows, function (array $left, array $right) {
            return [$left['rank'], $left['sort']] <=> [$right['rank'], $right['sort']];
        });

        return array_map(fn (array $row) => [
            'name' => $row['name'],
            'detail' => $row['detail'],
            'url' => $row['url'],
        ], array_slice($rows, 0, self::CATEGORY_LIMIT));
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

    private function previewAds(array $ids): array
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
                'title' => $ad->title,
                'meta' => trim($ad->priceLabel().($ad->city ? ' · '.$ad->city->name : ''), ' ·'),
                'url' => route('ads.show', $ad),
            ])
            ->values()
            ->all();
    }

    private function starts(string $label, string $term): bool
    {
        foreach (BulgarianAlternate::keys($term) as $needle) {
            if (strlen($needle) < 2) {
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

    private function empty(string $moreUrl): array
    {
        return [
            'categories' => [],
            'ads' => [],
            'total' => 0,
            'more' => null,
            'more_url' => $moreUrl,
        ];
    }
}
