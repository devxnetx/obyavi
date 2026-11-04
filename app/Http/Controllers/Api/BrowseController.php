<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Models\AdAttributeValue;
use App\Models\Attribute;
use App\Models\Category;
use App\Models\City;
use App\Models\User;
use App\Services\CategoryListing;
use App\Support\RequestAsset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BrowseController extends Controller
{
    public function __construct(private CategoryListing $listing) {}

    public function categories(Request $request): JsonResponse
    {
        $city = $this->optionalCity($request->query('city'));
        $roots = Category::query()->whereNull('parent_id')->with('children')->orderBy('sort')->get();
        $children = $roots->flatMap(fn (Category $category) => $category->children);
        if ($city) {
            Category::assignPublishedCountsInCity($city->id, $roots, $children);
        } else {
            Category::assignPublishedCounts($roots, $children);
        }

        return response()->json([
            'city' => $city ? [
                'slug' => $city->slug,
                'name' => $city->name,
            ] : null,
            'categories' => $roots->map(fn (Category $category) => $this->categoryNode($category, true))->values(),
        ]);
    }

    public function cities(Request $request): JsonResponse
    {
        $slug = $request->query('category');
        $category = is_string($slug) && $slug !== '' ? $this->categoryFrom($slug) : null;
        $cities = City::query()->orderBy('sort')->get();
        $counts = Ad::query()
            ->published()
            ->when($category, fn ($query) => $query->whereIn('category_id', $category->subtreeIds()))
            ->selectRaw('city_id, COUNT(*) as aggregate')
            ->groupBy('city_id')
            ->pluck('aggregate', 'city_id');

        return response()->json([
            'category' => $category ? $this->categoryBrief($category) : null,
            'cities' => $cities->map(fn (City $city) => [
                'slug' => $city->slug,
                'name' => $city->name,
                'ads_count' => (int) ($counts[$city->id] ?? 0),
            ])->values(),
        ]);
    }

    public function ads(Request $request): JsonResponse
    {
        $slug = $request->query('category');
        $category = is_string($slug) && $slug !== '' ? $this->categoryFrom($slug) : null;
        $city = $this->optionalCity($request->query('city'));
        $input = $request->query();
        unset($input['city'], $input['page']);
        $input['cities'] = $request->query('cities') !== null
            ? $request->query('cities')
            : ($city ? [$city->id] : []);
        $presented = $category
            ? $this->listing->present($category, $input)
            : $this->listing->presentGeneral($input);
        $ads = $presented['ads'];

        return response()->json([
            'category' => $category ? $this->categoryBrief($category) : null,
            'city' => $city ? [
                'slug' => $city->slug,
                'name' => $city->name,
            ] : null,
            'sort' => $presented['sort'],
            'sorts' => $this->sorts(),
            'price_min' => $presented['priceMin'],
            'price_max' => $presented['priceMax'],
            'filters' => $this->publicFilters($presented['filters']),
            'ads' => $ads->getCollection()->map(fn (Ad $ad) => $this->card($ad))->values(),
            'meta' => [
                'current_page' => $ads->currentPage(),
                'last_page' => $ads->lastPage(),
                'per_page' => $ads->perPage(),
                'total' => $ads->total(),
            ],
        ]);
    }

    public function show(Ad $ad): JsonResponse
    {
        abort_unless($ad->published_at, 404);

        $ad->load([
            'city',
            'user',
            'category.parent',
            'images',
            'values.attribute',
            'values.option',
        ]);

        Ad::query()->whereKey($ad->id)->toBase()->increment('views_count');
        $ad->views_count++;

        $ad->user->loadCount([
            'ads as published_ads_count' => fn ($query) => $query->published(),
        ]);

        $sellerAds = Ad::query()
            ->published()
            ->where('user_id', $ad->user_id)
            ->whereKeyNot($ad->id)
            ->withCard()
            ->latest('published_at')
            ->limit(4)
            ->get();

        $shareUrl = $this->absolutePath(route('ads.show', $ad, false));
        $shareText = $ad->title.' '.$shareUrl;
        $sellerCount = (int) $ad->user->published_ads_count;

        return response()->json([
            'slug' => $ad->slug,
            'title' => $ad->title,
            'description' => $ad->plainDescription(),
            'price' => $ad->price === null ? null : (int) $ad->price,
            'price_label' => $ad->priceLabel(),
            'category' => $this->categoryBrief($ad->category),
            'city' => [
                'slug' => $ad->city->slug,
                'name' => $ad->city->name,
            ],
            'images' => $ad->images->map(fn ($image) => RequestAsset::from($image->url()))->values(),
            'specs' => collect([[
                'label' => 'Локация',
                'value' => $ad->city->name,
                'icon' => 'pin',
            ]])->concat($ad->pageFacts()->map(fn (AdAttributeValue $fact) => [
                'label' => $fact->attribute->name,
                'value' => $fact->display(),
                'icon' => Attribute::iconFor($fact->attribute->key),
            ]))->values(),
            'meta' => [
                'id' => $ad->id,
                'views' => $ad->views_count,
                'published_at' => $ad->published_at->format('d.m.Y'),
                'updated_at' => $ad->updated_at->format('d.m.Y H:i'),
            ],
            'share' => [
                'url' => $shareUrl,
                'text' => $shareText,
                'facebook' => 'https://www.facebook.com/sharer/sharer.php?u='.urlencode($shareUrl),
                'whatsapp' => 'https://wa.me/?text='.urlencode($shareText),
                'viber' => 'viber://forward?text='.urlencode($shareText),
            ],
            'report_reasons' => $this->reportReasons(),
            'seller' => [
                'name' => $ad->user->name,
                'initial' => mb_strtoupper(mb_substr($ad->user->name, 0, 1)),
                'verified' => (bool) $ad->user->is_verified,
                'member_since' => 'В obyavi от '.$ad->user->created_at->locale('bg')->isoFormat('MMMM YYYY'),
                'ads_count' => $sellerCount,
                'ads_label' => $sellerCount.' '.($sellerCount === 1 ? 'обява' : 'обяви'),
                'slug' => $ad->user->slug,
                'profile_url' => $ad->user->slug
                    ? $this->absolutePath(route('sellers.show', $ad->user, false))
                    : null,
                'logo' => RequestAsset::from($ad->user->logoUrl()),
                'phone' => $ad->user->phoneDisplay(),
                'phone_tel' => $ad->user->phoneTel(),
            ],
            'leasing' => $ad->price === null ? null : [
                'price' => (int) $ad->price,
                'default_down_payment_percent' => config('leasing.default_down_payment_percent'),
                'min_months' => config('leasing.min_months'),
                'max_months' => config('leasing.max_months'),
                'default_months' => 60,
                'eur_to_bgn' => config('leasing.eur_to_bgn'),
                'banks' => config('leasing.banks'),
            ],
            'more_ads' => $sellerAds->map(fn (Ad $item) => $this->card($item))->values(),
        ]);
    }

    public function seller(User $seller): JsonResponse
    {
        $seller->load('city');
        $seller->loadCount([
            'ads as published_ads_count' => fn ($query) => $query->published(),
        ]);

        $ads = Ad::query()
            ->published()
            ->where('user_id', $seller->id)
            ->withCard()
            ->latest('published_at')
            ->latest('id')
            ->paginate(12);

        $count = (int) $seller->published_ads_count;

        return response()->json([
            'slug' => $seller->slug,
            'name' => $seller->name,
            'initial' => mb_strtoupper(mb_substr($seller->name, 0, 1)),
            'verified' => (bool) $seller->is_verified,
            'member_since' => 'В obyavi от '.$seller->created_at->locale('bg')->isoFormat('MMMM YYYY'),
            'ads_count' => $count,
            'ads_label' => $count.' '.($count === 1 ? 'обява' : 'обяви'),
            'logo' => RequestAsset::from($seller->logoUrl()),
            'cover' => RequestAsset::from($seller->coverUrl()),
            'phone' => $seller->phoneDisplay(),
            'phone_tel' => $seller->phoneTel(),
            'location' => $seller->locationLabel(),
            'about' => $seller->about,
            'website' => $seller->website,
            'website_label' => $seller->websiteLabel(),
            'email' => $seller->email,
            'ads' => $ads->getCollection()->map(fn (Ad $ad) => $this->card($ad))->values(),
            'meta' => [
                'current_page' => $ads->currentPage(),
                'last_page' => $ads->lastPage(),
                'per_page' => $ads->perPage(),
                'total' => $ads->total(),
            ],
        ]);
    }

    public function report(Request $request, Ad $ad): JsonResponse
    {
        abort_unless($ad->published_at, 404);

        $data = $request->validate([
            'reason' => ['required', 'in:scam,wrong_info,duplicate,other'],
            'details' => ['nullable', 'string', 'max:2000'],
        ], [
            'reason.required' => 'Изберете причина.',
            'reason.in' => 'Изберете причина.',
            'details.max' => 'Детайлите са твърде дълги.',
        ]);

        $ad->reports()->create([
            'user_id' => $request->user()?->id,
            'reason' => $data['reason'],
            'details' => $data['details'] ?? null,
        ]);

        return response()->json([
            'message' => 'Благодарим — ще прегледаме сигнала.',
        ]);
    }

    private function categoryFrom(mixed $slug): Category
    {
        if (! is_string($slug) || $slug === '') {
            abort(404, 'Категорията не е намерена.');
        }

        $category = Category::query()->where('slug', $slug)->first();
        abort_unless($category, 404, 'Категорията не е намерена.');

        return $category;
    }

    private function optionalCity(mixed $slug): ?City
    {
        if (! is_string($slug) || $slug === '') {
            return null;
        }

        return $this->cityFrom($slug);
    }

    private function cityFrom(mixed $slug): City
    {
        if (! is_string($slug) || $slug === '') {
            abort(404, 'Градът не е намерен.');
        }

        $city = City::query()->where('slug', $slug)->first();
        abort_unless($city, 404, 'Градът не е намерен.');

        return $city;
    }

    private function categoryNode(Category $category, bool $withChildren = false): array
    {
        $node = [
            'slug' => $category->slug,
            'name' => $category->name,
            'icon' => $category->icon,
            'ads_count' => (int) ($category->ads_count ?? 0),
        ];

        if ($withChildren) {
            $node['children'] = $category->children
                ->map(fn (Category $child) => $this->categoryNode($child))
                ->values();
        }

        return $node;
    }

    private function categoryBrief(Category $category): array
    {
        $category->loadMissing('parent');

        return [
            'slug' => $category->slug,
            'name' => $category->name,
            'icon' => $category->icon,
            'parent' => $category->parent ? [
                'slug' => $category->parent->slug,
                'name' => $category->parent->name,
                'icon' => $category->parent->icon,
            ] : null,
        ];
    }

    private function card(Ad $ad): array
    {
        $ad->loadMissing(['city', 'category', 'images', 'values.attribute', 'values.option']);

        return [
            'slug' => $ad->slug,
            'title' => $ad->title,
            'price_label' => $ad->priceLabel(),
            'category' => [
                'slug' => $ad->category->slug,
                'name' => $ad->category->name,
                'icon' => $ad->category->icon,
            ],
            'city' => [
                'slug' => $ad->city->slug,
                'name' => $ad->city->name,
            ],
            'image' => RequestAsset::from($ad->images->first()?->url()),
            'facts' => $ad->cardFacts()->map->display()->implode(' · '),
            'published' => $ad->published_at->diffForHumans(),
        ];
    }

    private function absolutePath(string $path): string
    {
        return rtrim(request()->getSchemeAndHttpHost(), '/').'/'.ltrim($path, '/');
    }

    private function publicFilters(array $filters): array
    {
        return array_map(function (array $filter) {
            return [
                'kind' => $filter['kind'],
                'key' => $filter['key'],
                'name' => $filter['name'],
                'unit' => $filter['unit'] ?? null,
                'multiple' => (bool) ($filter['multiple'] ?? false),
                'searchable' => (bool) ($filter['searchable'] ?? false),
                'depends' => $filter['depends'] ?? null,
                'min' => $filter['min'] ?? null,
                'max' => $filter['max'] ?? null,
                'selected' => array_values($filter['selected'] ?? []),
                'options' => array_map(fn (array $option) => [
                    'id' => $option['id'],
                    'label' => $option['label'],
                    'parent' => $option['parent'],
                    'count' => $option['count'] ?? null,
                ], $filter['options'] ?? []),
            ];
        }, $filters);
    }

    private function sorts(): array
    {
        return [
            ['value' => 'newest', 'label' => 'Най-нови'],
            ['value' => 'oldest', 'label' => 'Най-стари'],
            ['value' => 'price_asc', 'label' => 'Най-ниска цена'],
            ['value' => 'price_desc', 'label' => 'Най-висока цена'],
        ];
    }

    private function reportReasons(): array
    {
        return [
            ['value' => 'scam', 'label' => 'Подозрение за измама'],
            ['value' => 'wrong_info', 'label' => 'Грешна информация'],
            ['value' => 'duplicate', 'label' => 'Дублирана обява'],
            ['value' => 'other', 'label' => 'Друго'],
        ];
    }
}
