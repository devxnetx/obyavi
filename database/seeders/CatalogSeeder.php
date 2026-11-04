<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\Category;
use App\Models\City;
use Database\Seeders\Data\CatalogData;
use Illuminate\Database\Seeder;
use RuntimeException;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $data = new CatalogData;

        foreach ($data->cities() as $index => [$name, $slug]) {
            City::query()->create([
                'name' => $name,
                'slug' => $slug,
                'sort' => $index + 1,
            ]);
        }

        foreach ($data->categories() as $index => $category) {
            $this->createCategory($category, null, ($index + 1) * 10);
        }
    }

    public function syncMissing(): void
    {
        $data = new CatalogData;

        foreach ($data->categories() as $index => $category) {
            $this->syncCategory($category, null, ($index + 1) * 10);
        }
    }

    private function syncCategory(array $node, ?Category $parent, int $sort): void
    {
        $category = Category::query()->where('slug', $node['slug'])->first();

        if (! $category) {
            $category = Category::query()->create([
                'parent_id' => $parent?->id,
                'name' => $node['name'],
                'slug' => $node['slug'],
                'icon' => $node['icon'],
                'sort' => $this->freeSort($parent, $sort),
            ]);
        }

        if ($parent) {
            $category->setRelation('parent', $parent);
        }

        $existing = $category->fields()->pluck('key')->all();

        foreach ($node['attributes'] ?? [] as $definition) {
            if (in_array($definition['key'], $existing, true)) {
                continue;
            }

            $this->createAttribute($category, $definition);
        }

        foreach ($node['children'] ?? [] as $index => $child) {
            $this->syncCategory($child, $category, ($index + 1) * 10);
        }
    }

    private function freeSort(?Category $parent, int $sort): int
    {
        $taken = Category::query()
            ->where('parent_id', $parent?->id)
            ->where('sort', $sort)
            ->exists();

        if (! $taken) {
            return $sort;
        }

        if ($parent === null) {
            $after = Category::query()->where('slug', 'elektronika')->value('sort');
            $next = Category::query()->whereNull('parent_id')->where('sort', '>', $after)->orderBy('sort')->value('sort');

            if ($after && $next && $next - $after > 1) {
                return intdiv((int) $after + (int) $next, 2);
            }
        }

        return (int) Category::query()->where('parent_id', $parent?->id)->max('sort') + 10;
    }

    private function createCategory(array $node, ?Category $parent, int $sort): void
    {
        $category = Category::query()->create([
            'parent_id' => $parent?->id,
            'name' => $node['name'],
            'slug' => $node['slug'],
            'icon' => $node['icon'],
            'sort' => $sort,
        ]);

        if ($parent) {
            $category->setRelation('parent', $parent);
        }

        foreach ($node['attributes'] ?? [] as $definition) {
            $this->createAttribute($category, $definition);
        }

        foreach ($node['children'] ?? [] as $index => $child) {
            $this->createCategory($child, $category, ($index + 1) * 10);
        }
    }

    private function createAttribute(Category $category, array $definition): void
    {
        $depends = null;

        if (! empty($definition['depends_on'])) {
            $depends = $this->findField($category, $definition['depends_on']);

            if (! $depends) {
                throw new RuntimeException('Missing field '.$definition['depends_on'].' on '.$category->slug);
            }
        }

        $attribute = $category->fields()->create([
            'key' => $definition['key'],
            'name' => $definition['name'],
            'type' => $definition['type'],
            'unit' => $definition['unit'] ?? null,
            'is_required' => $definition['is_required'] ?? false,
            'is_filterable' => $definition['is_filterable'] ?? true,
            'show_on_card' => $definition['show_on_card'] ?? false,
            'show_on_page' => $definition['show_on_page'] ?? true,
            'sort' => $definition['sort'] ?? 0,
            'depends_on_attribute_id' => $depends?->id,
            'min_value' => $definition['min'] ?? null,
            'max_value' => $definition['max'] ?? null,
        ]);

        foreach ($definition['options'] ?? [] as $index => $option) {
            $parentId = null;

            if (! empty($option['parent'])) {
                $parentOption = $depends?->options()->where('label', $option['parent'])->first();

                if (! $parentOption) {
                    throw new RuntimeException('Missing option '.$option['parent'].' for '.$attribute->key);
                }

                $parentId = $parentOption->id;
            }

            $attribute->options()->create([
                'label' => $option['label'],
                'parent_option_id' => $parentId,
                'sort' => $index + 1,
            ]);
        }
    }

    private function findField(Category $category, string $key): ?Attribute
    {
        $node = $category;

        while ($node) {
            $found = $node->fields()->where('key', $key)->first();

            if ($found) {
                return $found;
            }

            $node = $node->parent;
        }

        return null;
    }
}
