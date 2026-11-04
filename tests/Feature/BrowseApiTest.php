<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrowseApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_categories_include_roots_and_children(): void
    {
        $this->getJson('/api/browse/categories')
            ->assertOk()
            ->assertJsonPath('categories.0.name', 'Автомобили')
            ->assertJsonFragment(['slug' => 'kompyutri-i-periferiya', 'name' => 'Компютри и периферия'])
            ->assertJsonFragment(['slug' => 'ram-pamet', 'name' => 'RAM памет'])
            ->assertJsonFragment(['slug' => 'leki-avtomobili']);
    }

    public function test_cities_are_counted_inside_the_category(): void
    {
        $this->getJson('/api/browse/cities?category=leki-avtomobili')
            ->assertOk()
            ->assertJsonPath('category.slug', 'leki-avtomobili')
            ->assertJsonPath('category.parent.slug', 'avtomobili')
            ->assertJsonFragment(['slug' => 'sofia'])
            ->assertJsonMissingPath('ads');

        $sofia = collect($this->getJson('/api/browse/cities?category=leki-avtomobili')->json('cities'))
            ->firstWhere('slug', 'sofia');

        $this->assertGreaterThan(0, $sofia['ads_count']);

        $this->getJson('/api/browse/cities?category=missing')->assertNotFound();
    }

    public function test_search_can_list_every_city_and_category(): void
    {
        $all = $this->getJson('/api/browse/cities');
        $all->assertOk()->assertJsonPath('category', null)->assertJsonFragment(['slug' => 'sofia']);

        $cars = collect($this->getJson('/api/browse/cities?category=leki-avtomobili')->json('cities'))
            ->firstWhere('slug', 'sofia');
        $sofia = collect($all->json('cities'))->firstWhere('slug', 'sofia');
        $this->assertGreaterThan($cars['ads_count'], $sofia['ads_count']);

        $categories = $this->getJson('/api/browse/categories?city=sofia');
        $categories->assertOk()
            ->assertJsonPath('city.slug', 'sofia')
            ->assertJsonPath('categories.0.name', 'Автомобили');
        $carsCategory = collect($categories->json('categories.0.children'))->firstWhere('slug', 'leki-avtomobili');
        $this->assertGreaterThan(0, $carsCategory['ads_count']);
        $this->getJson('/api/browse/categories?city=missing')->assertNotFound();

        $response = $this->getJson('/api/browse/ads?city=sofia&price_max=20000');
        $response->assertOk()
            ->assertJsonPath('category', null)
            ->assertJsonPath('city.slug', 'sofia')
            ->assertJsonPath('price_max', 20000)
            ->assertJsonFragment(['title' => 'BMW 320d, 2016, автоматик'])
            ->assertJsonFragment(['title' => 'iPhone 13, 128 GB'])
            ->assertJsonMissing(['title' => 'BMW X5 xDrive']);
        $this->assertSame(['cities'], collect($response->json('filters'))->pluck('key')->all());

        $this->getJson('/api/browse/ads?category=leki-avtomobili&city=sofia&price_max=20000')
            ->assertOk()
            ->assertJsonMissing(['title' => 'iPhone 13, 128 GB'])
            ->assertJsonFragment(['key' => 'fuel']);
    }

    public function test_ads_are_published_listings_for_the_category_and_city(): void
    {
        $response = $this->getJson('http://10.0.0.8:8000/api/browse/ads?category=leki-avtomobili&city=sofia');

        $response->assertOk()
            ->assertJsonPath('city.slug', 'sofia')
            ->assertJsonPath('sort', 'newest')
            ->assertJsonFragment(['title' => 'BMW 320d, 2016, автоматик'])
            ->assertJsonMissing(['title' => 'Audi A4 2.0 TFSI']);

        $bmw = collect($response->json('ads'))->firstWhere('title', 'BMW 320d, 2016, автоматик');
        $this->assertSame('14 500 €', $bmw['price_label']);
        $this->assertStringContainsString('BMW', $bmw['facts']);
        $this->assertStringContainsString('2016', $bmw['facts']);
        $this->assertStringStartsWith('http://10.0.0.8:8000/images/ads/', $bmw['image']);
        $this->assertSame(8, $response->json('meta.per_page'));

        $this->getJson('/api/browse/ads?category=leki-avtomobili')
            ->assertOk()
            ->assertJsonPath('city', null)
            ->assertJsonFragment(['title' => 'BMW 320d, 2016, автоматик'])
            ->assertJsonFragment(['title' => 'Audi A4 2.0 TFSI']);
        $this->getJson('/api/browse/ads?category=leki-avtomobili&city=missing')->assertNotFound();
        $this->getJson('/api/catalog')->assertUnauthorized();
        $this->getJson('/api/ads')->assertUnauthorized();
    }

    public function test_ads_accept_the_listing_filters(): void
    {
        $diesel = Category::query()->where('slug', 'leki-avtomobili')->firstOrFail()
            ->effectiveAttributes()
            ->firstWhere('key', 'fuel')
            ->options
            ->firstWhere('label', 'Дизел')
            ->id;

        $response = $this->getJson('/api/browse/ads?'.http_build_query([
            'category' => 'leki-avtomobili',
            'city' => 'sofia',
            'price_max' => 20000,
            'f' => ['fuel' => [$diesel]],
        ]));

        $response->assertOk()
            ->assertJsonPath('price_max', 20000)
            ->assertJsonFragment(['title' => 'BMW 320d, 2016, автоматик'])
            ->assertJsonMissing(['title' => 'BMW X5 xDrive'])
            ->assertJsonMissing(['title' => 'Audi A4 2.0 TFSI']);

        $filters = collect($response->json('filters'));
        $fuel = $filters->firstWhere('key', 'fuel');
        $make = $filters->firstWhere('key', 'make');
        $model = $filters->firstWhere('key', 'model');
        $this->assertSame([$diesel], $fuel['selected']);
        $this->assertTrue($fuel['multiple']);
        $this->assertFalse($make['multiple']);
        $this->assertTrue($make['searchable']);
        $this->assertTrue($model['multiple']);
        $this->assertTrue($model['searchable']);
    }

    public function test_ad_page_matches_the_website_payload(): void
    {
        $ad = Ad::query()->where('title', 'BMW 320d, 2016, автоматик')->firstOrFail();
        $views = $ad->views_count;

        $response = $this->getJson('http://10.0.0.8:8000/api/browse/ads/'.$ad->slug);

        $response->assertOk()
            ->assertJsonPath('title', 'BMW 320d, 2016, автоматик')
            ->assertJsonPath('price', 14500)
            ->assertJsonPath('price_label', '14 500 €')
            ->assertJsonPath('city.name', 'София')
            ->assertJsonPath('seller.name', 'Демо')
            ->assertJsonPath('seller.verified', true)
            ->assertJsonPath('seller.phone', '0888 123 456')
            ->assertJsonPath('seller.phone_tel', '+359888123456')
            ->assertJsonPath('leasing.price', 14500)
            ->assertJsonPath('leasing.banks.0.slug', 'unicredit')
            ->assertJsonFragment(['label' => 'Локация', 'value' => 'София'])
            ->assertJsonFragment(['label' => 'Гориво', 'value' => 'Дизел'])
            ->assertJsonFragment(['label' => 'Подозрение за измама'])
            ->assertJsonFragment(['title' => 'iPhone 13, 128 GB']);

        $this->assertCount(3, $response->json('images'));
        $this->assertStringStartsWith('http://10.0.0.8:8000/images/ads/bmw-320d.jpg', $response->json('images.0'));
        $this->assertStringStartsWith('http://10.0.0.8:8000/obiava/', $response->json('share.url'));
        $this->assertStringStartsWith('http://10.0.0.8:8000/prodavach/demo', $response->json('seller.profile_url'));
        $this->assertStringStartsWith('В obyavi от ', $response->json('seller.member_since'));
        $this->assertStringContainsString('Сервизна история', $response->json('description'));
        $this->assertSame($views + 1, $ad->fresh()->views_count);
        $this->assertSame($views + 1, $response->json('meta.views'));
    }

    public function test_unpublished_ad_is_hidden(): void
    {
        $ad = Ad::query()->where('title', 'BMW 320d, 2016, автоматик')->firstOrFail();
        $ad->update(['published_at' => null]);

        $this->getJson('/api/browse/ads/'.$ad->slug)->assertNotFound();
        $this->postJson('/api/browse/ads/'.$ad->slug.'/report', ['reason' => 'scam'])->assertNotFound();
    }

    public function test_seller_profile_lists_published_ads(): void
    {
        $this->getJson('/api/browse/sellers/demo')
            ->assertOk()
            ->assertJsonPath('name', 'Демо')
            ->assertJsonPath('verified', true)
            ->assertJsonPath('phone', '0888 123 456')
            ->assertJsonFragment(['title' => 'BMW 320d, 2016, автоматик']);

        $this->getJson('/api/browse/sellers/nobody')->assertNotFound();
    }

    public function test_report_stores_a_signal(): void
    {
        $ad = Ad::query()->where('title', 'BMW 320d, 2016, автоматик')->firstOrFail();

        $this->postJson('/api/browse/ads/'.$ad->slug.'/report', [
            'reason' => 'scam',
            'details' => 'Подозрителна цена',
        ])->assertOk()->assertJsonPath('message', 'Благодарим — ще прегледаме сигнала.');

        $this->assertDatabaseHas('ad_reports', [
            'ad_id' => $ad->id,
            'reason' => 'scam',
            'details' => 'Подозрителна цена',
            'user_id' => null,
        ]);

        $this->postJson('/api/browse/ads/'.$ad->slug.'/report', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');
    }
}
