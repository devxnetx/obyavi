<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Models\Category;
use App\Models\City;
use App\Services\AdPublisher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdApiController extends Controller
{
    public function __construct(private AdPublisher $publisher) {}

    public function catalog(): JsonResponse
    {
        $cities = City::query()->orderBy('sort')->get(['slug', 'name']);
        $categories = Category::query()->doesntHave('children')->orderBy('sort')->get();

        return response()->json([
            'cities' => $cities,
            'categories' => $categories->map(function (Category $category) {
                $category->loadMissing('parent');
                $attributes = $category->effectiveAttributes();

                return [
                    'slug' => $category->slug,
                    'name' => $category->name,
                    'parent' => $category->parent?->name,
                    'attributes' => $attributes->map(function ($attribute) use ($attributes) {
                        return [
                            'key' => $attribute->key,
                            'name' => $attribute->name,
                            'type' => $attribute->type,
                            'required' => $attribute->is_required,
                            'unit' => $attribute->unit,
                            'min' => $attribute->min_value,
                            'max' => $attribute->max_value,
                            'depends_on' => $attributes->firstWhere('id', $attribute->depends_on_attribute_id)?->key,
                            'options' => $attribute->type === 'select'
                                ? $attribute->options->map(fn ($option) => [
                                    'id' => $option->id,
                                    'label' => $option->label,
                                    'parent_option_id' => $option->parent_option_id,
                                ])->values()
                                : [],
                        ];
                    })->values(),
                ];
            })->values(),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $ads = $request->user()
            ->ads()
            ->with(['city', 'category'])
            ->latest('id')
            ->limit(50)
            ->get();

        return response()->json([
            'data' => $ads->map(fn (Ad $ad) => $this->payload($ad))->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $input = $request->all();

        if (empty($input['city_id']) && ! empty($input['city'])) {
            $city = City::query()->where('slug', $input['city'])->first();

            if (! $city) {
                throw ValidationException::withMessages([
                    'city' => 'Невалиден град.',
                ]);
            }

            $input['city_id'] = $city->id;
        }

        $ad = $this->publisher->create($request->user(), $input);

        return response()->json(['data' => $this->payload($ad)], 201);
    }

    private function payload(Ad $ad): array
    {
        $ad->loadMissing(['city', 'category']);

        return [
            'id' => $ad->id,
            'slug' => $ad->slug,
            'title' => $ad->title,
            'price' => $ad->price,
            'city' => $ad->city?->slug,
            'category' => $ad->category?->slug,
            'url' => route('ads.show', $ad),
            'published_at' => $ad->published_at?->toIso8601String(),
        ];
    }
}
