<?php

namespace App\Services;

use App\Models\Ad;
use App\Models\Attribute;
use App\Models\AttributeOption;
use App\Models\Category;
use App\Models\City;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CategoryListing
{
    public const PER_PAGE = 8;

    private const SORTS = ['newest', 'oldest', 'price_asc', 'price_desc'];

    private const SINGLE_KEYS = ['make', 'brand'];

    public function present(Category $category, array $input): array
    {
        $sort = in_array($input['sort'] ?? '', self::SORTS, true) ? $input['sort'] : 'newest';
        $priceMin = $this->nullableInt($input['price_min'] ?? null);
        $priceMax = $this->nullableInt($input['price_max'] ?? null);
        $cityIds = $this->ints($input['cities'] ?? []);
        $fields = $this->filterFields($category);
        $filters = $this->filters($category, $fields, $input, $cityIds, $priceMin, $priceMax);

        $ads = $this->query($category, $fields, $filters, $sort, $priceMin, $priceMax, $cityIds)
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return [
            'ads' => $ads,
            'filters' => $filters,
            'sort' => $sort,
            'priceMin' => $priceMin,
            'priceMax' => $priceMax,
            'filtered' => $this->isFiltered($sort, $priceMin, $priceMax, $filters),
            'pills' => $this->pills($category, $filters, $priceMin, $priceMax),
        ];
    }

    public function presentGeneral(array $input): array
    {
        $sort = in_array($input['sort'] ?? '', self::SORTS, true) ? $input['sort'] : 'newest';
        $priceMin = $this->nullableInt($input['price_min'] ?? null);
        $priceMax = $this->nullableInt($input['price_max'] ?? null);
        $cityIds = $this->ints($input['cities'] ?? []);
        $filters = [$this->locationFilter($this->generalCityCounts($priceMin, $priceMax), $cityIds)];

        $query = Ad::query()->published()->withCard();

        if ($cityIds !== []) {
            $query->whereIn('city_id', $cityIds);
        }

        if ($priceMin !== null) {
            $query->where('price', '>=', $priceMin);
        }

        if ($priceMax !== null) {
            $query->where('price', '<=', $priceMax);
        }

        $sorted = match ($sort) {
            'oldest' => $query->oldest('published_at')->oldest('id'),
            'price_asc' => $query->orderByRaw('CASE WHEN price IS NULL THEN 1 ELSE 0 END')->orderBy('price')->oldest('id'),
            'price_desc' => $query->orderByRaw('CASE WHEN price IS NULL THEN 1 ELSE 0 END')->orderByDesc('price')->latest('id'),
            default => $query->latest('published_at')->latest('id'),
        };
        $ads = $sorted->paginate(self::PER_PAGE)->withQueryString();

        return [
            'ads' => $ads,
            'filters' => $filters,
            'sort' => $sort,
            'priceMin' => $priceMin,
            'priceMax' => $priceMax,
            'filtered' => $this->isFiltered($sort, $priceMin, $priceMax, $filters),
            'pills' => [],
        ];
    }

    public function presentSearch(Builder $ads, array $input, ?int $barCityId): array
    {
        $sort = in_array($input['sort'] ?? '', self::SORTS, true) ? $input['sort'] : 'newest';
        $priceMin = $this->nullableInt($input['price_min'] ?? null);
        $priceMax = $this->nullableInt($input['price_max'] ?? null);
        $cityIds = $this->ints($input['cities'] ?? []);

        if ($cityIds === [] && $barCityId) {
            $cityIds = [$barCityId];
        }

        $countsQuery = $ads->clone()->setEagerLoads([])->reorder()->toBase();
        $countsQuery->columns = null;
        $countsQuery->bindings['select'] = [];

        if ($priceMin !== null) {
            $countsQuery->where('price', '>=', $priceMin);
        }

        if ($priceMax !== null) {
            $countsQuery->where('price', '<=', $priceMax);
        }

        $counts = $countsQuery
            ->selectRaw('city_id, COUNT(*) as aggregate')
            ->groupBy('city_id')
            ->pluck('aggregate', 'city_id')
            ->map(fn ($count) => (int) $count)
            ->all();

        $filters = [$this->locationFilter($counts, $cityIds)];

        if ($cityIds !== []) {
            $ads->whereIn('city_id', $cityIds);
        }

        if ($priceMin !== null) {
            $ads->where('price', '>=', $priceMin);
        }

        if ($priceMax !== null) {
            $ads->where('price', '<=', $priceMax);
        }

        $ads->reorder();

        $sorted = match ($sort) {
            'oldest' => $ads->oldest('published_at')->oldest('id'),
            'price_asc' => $ads->orderByRaw('CASE WHEN price IS NULL THEN 1 ELSE 0 END')->orderBy('price')->oldest('id'),
            'price_desc' => $ads->orderByRaw('CASE WHEN price IS NULL THEN 1 ELSE 0 END')->orderByDesc('price')->latest('id'),
            default => $ads->latest('published_at')->latest('id'),
        };

        return [
            'ads' => $sorted->paginate(12)->withQueryString(),
            'filters' => $filters,
            'sort' => $sort,
            'priceMin' => $priceMin,
            'priceMax' => $priceMax,
            'pills' => $this->searchPills($filters, $priceMin, $priceMax, $barCityId),
        ];
    }

    private function query(Category $category, Collection $fields, array $filters, string $sort, ?int $priceMin, ?int $priceMax, array $cityIds)
    {
        $query = Ad::query()
            ->published()
            ->withCard()
            ->whereIn('category_id', $category->subtreeIds());

        $this->constrain($query, $category, $filters, $priceMin, $priceMax, $cityIds);

        return match ($sort) {
            'oldest' => $query->oldest('published_at')->oldest('id'),
            'price_asc' => $query->orderByRaw('CASE WHEN price IS NULL THEN 1 ELSE 0 END')->orderBy('price')->oldest('id'),
            'price_desc' => $query->orderByRaw('CASE WHEN price IS NULL THEN 1 ELSE 0 END')->orderByDesc('price')->latest('id'),
            default => $query->latest('published_at')->latest('id'),
        };
    }

    private function filterFields(Category $category): Collection
    {
        return $category->effectiveAttributes()
            ->filter(fn (Attribute $attribute) => $attribute->is_filterable)
            ->filter(fn (Attribute $attribute) => $attribute->type !== 'select' || $attribute->options->isNotEmpty())
            ->values();
    }

    private function constrain($query, Category $category, array $filters, ?int $priceMin, ?int $priceMax, array $cityIds): void
    {
        if ($cityIds !== []) {
            $query->whereIn('city_id', $cityIds);
        }

        if ($priceMin !== null) {
            $query->where('price', '>=', $priceMin);
        }

        if ($priceMax !== null) {
            $query->where('price', '<=', $priceMax);
        }

        foreach ($filters as $filter) {
            if ($filter['kind'] === 'select' && $filter['selected'] !== []) {
                $optionIds = $this->matchingOptionIds($category, $filter['key'], $filter['selected']);
                $query->whereHas('values', fn ($values) => $values->whereIn('option_id', $optionIds ?: [0]));
            }

            if ($filter['kind'] === 'number' && ($filter['min'] !== null || $filter['max'] !== null)) {
                $attributeIds = $this->attributeIds($category, $filter['key']);
                $query->whereHas('values', function ($values) use ($attributeIds, $filter) {
                    $values->whereIn('attribute_id', $attributeIds ?: [0]);

                    if ($filter['min'] !== null) {
                        $values->where('value_number', '>=', $filter['min']);
                    }

                    if ($filter['max'] !== null) {
                        $values->where('value_number', '<=', $filter['max']);
                    }
                });
            }
        }
    }

    private function cityCounts(Category $category, array $filters, ?int $priceMin, ?int $priceMax): array
    {
        $query = Ad::query()->published()->whereIn('category_id', $category->subtreeIds());
        $this->constrain($query, $category, $filters, $priceMin, $priceMax, []);

        return $query
            ->selectRaw('city_id, COUNT(*) as aggregate')
            ->groupBy('city_id')
            ->pluck('aggregate', 'city_id')
            ->map(fn ($count) => (int) $count)
            ->all();
    }

    private function filters(Category $category, Collection $fields, array $input, array $cityIds, ?int $priceMin, ?int $priceMax): array
    {
        $filters = [];

        foreach ($fields as $field) {
            if ($field->type === 'number') {
                $filters[] = [
                    'kind' => 'number',
                    'key' => $field->key,
                    'name' => $field->name,
                    'icon' => Attribute::iconFor($field->key),
                    'unit' => $field->unit,
                    'min' => $this->nullableInt(data_get($input, 'n.'.$field->key.'.min')),
                    'max' => $this->nullableInt(data_get($input, 'n.'.$field->key.'.max')),
                ];

                continue;
            }

            if ($field->type !== 'select') {
                continue;
            }

            $multiple = ! in_array($field->key, self::SINGLE_KEYS, true);
            $selected = $this->ints(data_get($input, 'f.'.$field->key));

            if (! $multiple) {
                $selected = array_slice($selected, 0, 1);
            }
            $depends = $field->depends_on_attribute_id
                ? $fields->firstWhere('id', $field->depends_on_attribute_id)?->key
                : null;

            $filters[] = [
                'kind' => 'select',
                'key' => $field->key,
                'name' => $field->name,
                'icon' => Attribute::iconFor($field->key),
                'multiple' => $multiple,
                'searchable' => $field->options->count() >= 8,
                'depends' => $depends,
                'input' => $multiple ? 'f['.$field->key.'][]' : 'f['.$field->key.']',
                'selected' => $selected,
                'options' => $field->options->map(fn (AttributeOption $option) => [
                    'id' => $option->id,
                    'label' => $option->label,
                    'parent' => $option->parent_option_id,
                    'selected' => in_array($option->id, $selected, true),
                ])->all(),
            ];
        }

        array_unshift($filters, $this->locationFilter($this->cityCounts($category, $filters, $priceMin, $priceMax), $cityIds));

        return $filters;
    }

    private function locationFilter(array $counts, array $cityIds): array
    {
        $cities = City::query()->orderBy('sort')->get();

        return [
            'kind' => 'location',
            'key' => 'cities',
            'name' => 'Локация',
            'icon' => 'pin',
            'multiple' => true,
            'searchable' => $cities->count() >= 8,
            'depends' => null,
            'input' => 'cities[]',
            'selected' => $cityIds,
            'options' => $cities->map(fn (City $city) => [
                'id' => $city->id,
                'label' => $city->name,
                'parent' => null,
                'selected' => in_array($city->id, $cityIds, true),
                'count' => $counts[$city->id] ?? 0,
            ])->all(),
        ];
    }

    private function generalCityCounts(?int $priceMin, ?int $priceMax): array
    {
        $query = Ad::query()->published();

        if ($priceMin !== null) {
            $query->where('price', '>=', $priceMin);
        }

        if ($priceMax !== null) {
            $query->where('price', '<=', $priceMax);
        }

        return $query
            ->selectRaw('city_id, COUNT(*) as aggregate')
            ->groupBy('city_id')
            ->pluck('aggregate', 'city_id')
            ->map(fn ($count) => (int) $count)
            ->all();
    }

    private function matchingOptionIds(Category $category, string $key, array $selectedIds): array
    {
        $labels = AttributeOption::query()->whereIn('id', $selectedIds)->pluck('label');

        return AttributeOption::query()
            ->whereIn('attribute_id', $this->attributeIds($category, $key))
            ->whereIn('label', $labels)
            ->pluck('id')
            ->all();
    }

    private function attributeIds(Category $category, string $key): array
    {
        $categoryIds = array_unique(array_merge(
            $category->lineage()->pluck('id')->all(),
            $category->subtreeIds(),
        ));

        return Attribute::query()
            ->whereIn('category_id', $categoryIds)
            ->where('key', $key)
            ->pluck('id')
            ->all();
    }

    private function pills(Category $category, array $filters, ?int $priceMin, ?int $priceMax): array
    {
        $query = request()->query();
        unset($query['page']);
        $pills = [];

        if ($priceMin !== null) {
            $pills[] = $this->pill($category, 'Цена от '.$this->amount($priceMin).' €', $this->without($query, 'price_min'));
        }

        if ($priceMax !== null) {
            $pills[] = $this->pill($category, 'Цена до '.$this->amount($priceMax).' €', $this->without($query, 'price_max'));
        }

        foreach ($filters as $filter) {
            if ($filter['kind'] === 'number') {
                foreach (['min' => 'от', 'max' => 'до'] as $bound => $word) {
                    if ($filter[$bound] === null) {
                        continue;
                    }

                    $next = $query;
                    unset($next['n'][$filter['key']][$bound]);

                    if (($next['n'][$filter['key']] ?? []) === []) {
                        unset($next['n'][$filter['key']]);
                    }

                    if (($next['n'] ?? []) === []) {
                        unset($next['n']);
                    }

                    $unit = $filter['unit'] ? ' '.$filter['unit'] : '';
                    $pills[] = $this->pill($category, $filter['name'].' '.$word.' '.$this->amount($filter[$bound], $filter['key'] === 'year').$unit, $next);
                }

                continue;
            }

            foreach ($filter['options'] as $option) {
                if (! $option['selected']) {
                    continue;
                }

                $pills[] = $this->pill($category, $option['label'], $this->withoutOption($query, $filter, $option['id']));
            }
        }

        return $pills;
    }

    private function searchPills(array $filters, ?int $priceMin, ?int $priceMax, ?int $barCityId): array
    {
        $query = request()->query();
        unset($query['page']);
        $pills = [];

        if ($priceMin !== null) {
            $pills[] = [
                'label' => 'Цена от '.$this->amount($priceMin).' €',
                'url' => $this->searchUrl($this->without($query, 'price_min')),
            ];
        }

        if ($priceMax !== null) {
            $pills[] = [
                'label' => 'Цена до '.$this->amount($priceMax).' €',
                'url' => $this->searchUrl($this->without($query, 'price_max')),
            ];
        }

        foreach ($filters as $filter) {
            foreach ($filter['options'] as $option) {
                if (! $option['selected']) {
                    continue;
                }

                $next = $this->withoutOption($query, $filter, $option['id']);

                if ($barCityId !== null && (int) $option['id'] === $barCityId) {
                    unset($next['city']);
                }

                $pills[] = [
                    'label' => $option['label'],
                    'url' => $this->searchUrl($next),
                ];
            }
        }

        return $pills;
    }

    private function searchUrl(array $query): string
    {
        return route('search').($query === [] ? '' : '?'.http_build_query($query));
    }

    private function pill(Category $category, string $label, array $query): array
    {
        return [
            'label' => $label,
            'url' => route('categories.show', $category).($query === [] ? '' : '?'.http_build_query($query)),
        ];
    }

    private function without(array $query, string $key): array
    {
        unset($query[$key]);

        return $query;
    }

    private function withoutOption(array $query, array $filter, int $id): array
    {
        $group = $filter['kind'] === 'location' ? 'cities' : 'f';
        $key = $filter['kind'] === 'location' ? null : $filter['key'];
        $values = $key === null ? ($query[$group] ?? []) : ($query[$group][$key] ?? []);
        $values = array_values(array_filter(
            (array) $values,
            fn ($value) => (string) $value !== (string) $id,
        ));

        if ($key === null) {
            if ($values === []) {
                unset($query[$group]);
            } else {
                $query[$group] = $values;
            }

            return $query;
        }

        if ($values === []) {
            unset($query[$group][$key]);
        } else {
            $query[$group][$key] = $values;
        }

        if (($query[$group] ?? []) === []) {
            unset($query[$group]);
        }

        return $query;
    }

    private function amount(int $value, bool $plain = false): string
    {
        if ($plain || $value < 10000) {
            return (string) $value;
        }

        return number_format($value, 0, ',', ' ');
    }

    private function isFiltered(string $sort, ?int $priceMin, ?int $priceMax, array $filters): bool
    {
        if ($sort !== 'newest' || $priceMin !== null || $priceMax !== null) {
            return true;
        }

        foreach ($filters as $filter) {
            if (($filter['selected'] ?? []) !== [] || ($filter['min'] ?? null) !== null || ($filter['max'] ?? null) !== null) {
                return true;
            }
        }

        return false;
    }

    private function ints(mixed $value): array
    {
        $items = is_array($value) ? $value : ($value === null || $value === '' ? [] : [$value]);

        return array_values(array_unique(array_filter(array_map(
            fn ($item) => is_numeric($item) ? (int) $item : null,
            $items,
        ))));
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        return (int) $value;
    }
}
