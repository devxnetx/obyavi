<?php

namespace App\Services;

use App\Models\Ad;
use App\Models\Attribute;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdPublisher
{
    public function create(User $user, array $input): Ad
    {
        $base = Validator::make($input, [
            'category' => ['required', 'string', 'exists:categories,slug'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:20000'],
            'phone' => ['required', 'string', 'max:30'],
            'price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'values' => ['array'],
            'photos' => ['nullable', 'array', 'max:8'],
            'photos.*' => ['image', 'max:5120'],
        ], [
            'title.required' => 'Въведете заглавие.',
            'title.max' => 'Заглавието е до 120 символа.',
            'category.required' => 'Изберете категория.',
            'city_id.required' => 'Изберете град.',
            'phone.required' => 'Въведете телефон.',
            'price.integer' => 'Цената трябва да е цяло число.',
            'price.min' => 'Цената не може да е отрицателна.',
            'price.max' => 'Цената е твърде висока.',
            'description.required' => 'Въведете описание.',
            'photos.max' => 'Можете да качите до 8 снимки.',
            'photos.*.image' => 'Качете снимка.',
            'photos.*.max' => 'Всяка снимка трябва да е до 5 MB.',
        ])->validate();

        $phone = preg_replace('/\D+/', '', $base['phone']) ?? '';

        if (strlen($phone) < 8 || strlen($phone) > 15) {
            throw ValidationException::withMessages([
                'phone' => 'Въведете валиден телефон.',
            ]);
        }

        $description = Ad::cleanDescription($base['description']);

        if (Ad::plainText($description) === '') {
            throw ValidationException::withMessages([
                'description' => 'Въведете описание.',
            ]);
        }

        $base['description'] = $description;

        $category = Category::query()->where('slug', $base['category'])->firstOrFail();

        if ($category->children()->exists()) {
            throw ValidationException::withMessages([
                'category' => 'Изберете подкатегория.',
            ]);
        }

        $attributes = $category->effectiveAttributes();
        $rules = [];

        foreach ($attributes as $attribute) {
            $rules['values.'.$attribute->key] = $this->rulesFor($attribute);
        }

        $messages = [];

        foreach ($attributes as $attribute) {
            $key = 'values.'.$attribute->key;
            $messages[$key.'.required'] = 'Попълнете '.$attribute->name.'.';
            $messages[$key.'.integer'] = $attribute->name.' трябва да е цяло число.';

            if ($attribute->type === 'number') {
                $messages[$key.'.min'] = $attribute->name.' е твърде малко.';
                $messages[$key.'.max'] = $attribute->name.' е твърде голямо.';
            } elseif ($attribute->type !== 'select') {
                $messages[$key.'.max'] = $attribute->name.' е до 120 символа.';
            }
        }

        $checked = Validator::make($input, $rules, $messages)->validate();
        $rows = $this->rows($attributes, $checked['values'] ?? []);

        return DB::transaction(function () use ($user, $category, $base, $rows, $phone) {
            $user->update(['phone' => $phone]);

            $ad = Ad::query()->create([
                'user_id' => $user->id,
                'category_id' => $category->id,
                'city_id' => $base['city_id'],
                'title' => $base['title'],
                'slug' => 'pending-'.Str::lower(Str::random(10)),
                'description' => $base['description'],
                'price' => $base['price'] ?? null,
                'published_at' => now(),
            ]);

            $slug = Str::slug($ad->title);
            $ad->update(['slug' => ($slug !== '' ? $slug : 'obiava').'-'.$ad->id]);

            foreach ($rows as $row) {
                $ad->values()->create($row);
            }

            foreach (array_values($base['photos'] ?? []) as $index => $photo) {
                $ad->images()->create([
                    'path' => $photo->store('ads/'.$ad->id, 'public'),
                    'sort' => $index,
                ]);
            }

            return $ad->fresh(['category', 'city']);
        });
    }

    private function rulesFor(Attribute $attribute): array
    {
        $rules = [$attribute->is_required ? 'required' : 'nullable'];

        if ($attribute->type === 'select') {
            $rules[] = 'integer';
        } elseif ($attribute->type === 'number') {
            $rules[] = 'integer';

            if ($attribute->min_value !== null) {
                $rules[] = 'min:'.$attribute->min_value;
            }

            if ($attribute->max_value !== null) {
                $rules[] = 'max:'.$attribute->max_value;
            }
        } else {
            $rules[] = 'string';
            $rules[] = 'max:120';
        }

        return $rules;
    }

    private function rows(Collection $attributes, array $values): array
    {
        $rows = [];
        $selected = [];

        foreach ($attributes as $attribute) {
            $raw = $values[$attribute->key] ?? null;

            if ($raw === null || $raw === '') {
                continue;
            }

            if ($attribute->type === 'select') {
                $option = $attribute->options->firstWhere('id', (int) $raw);

                if (! $option) {
                    throw ValidationException::withMessages([
                        'values.'.$attribute->key => 'Невалиден избор.',
                    ]);
                }

                if ($attribute->depends_on_attribute_id) {
                    $parent = $attributes->firstWhere('id', $attribute->depends_on_attribute_id);
                    $parentOptionId = $parent ? ($selected[$parent->key] ?? null) : null;

                    if (! $parentOptionId || (int) $option->parent_option_id !== (int) $parentOptionId) {
                        throw ValidationException::withMessages([
                            'values.'.$attribute->key => 'Изборът не съответства на предишното поле.',
                        ]);
                    }
                }

                $selected[$attribute->key] = $option->id;
                $rows[] = [
                    'attribute_id' => $attribute->id,
                    'option_id' => $option->id,
                ];
            } elseif ($attribute->type === 'number') {
                $rows[] = [
                    'attribute_id' => $attribute->id,
                    'value_number' => (int) $raw,
                ];
            } else {
                $rows[] = [
                    'attribute_id' => $attribute->id,
                    'value_text' => $raw,
                ];
            }
        }

        return $rows;
    }
}
