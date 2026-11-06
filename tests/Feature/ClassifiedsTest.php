<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\Attribute;
use App\Models\Category;
use App\Models\City;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClassifiedsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_home_shows_categories_without_ads(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('obyavi')
            ->assertSee('Автомобили')
            ->assertSee('Имоти')
            ->assertSee('Начало')
            ->assertSee(route('home'), false)
            ->assertSee('Нови обяви')
            ->assertSee(route('ads.latest'), false)
            ->assertSee('Цяла България')
            ->assertSee('data-search-city', false)
            ->assertSee('name="city"', false)
            ->assertSee('data-home-category', false)
            ->assertSee('Леки автомобили')
            ->assertSee('Офиси')
            ->assertSee('Виж всички категории')
            ->assertSee('Дом и градина')
            ->assertSee('bulgaria-map', false)
            ->assertSee('hidden w-full max-w-6xl px-4 pb-16 md:block', false)
            ->assertDontSee('aspect-square', false)
            ->assertDontSee('Парцели')
            ->assertSee('data-bottom-nav', false)
            ->assertSee('data-mobile-home', false)
            ->assertSee('Търсене')
            ->assertSee('data-theme-toggle', false)
            ->assertSee('role="switch"', false)
            ->assertSee('class="dark"', false)
            ->assertSee("obyavi-theme') === 'light'", false)
            ->assertDontSee('>Тъмна<', false)
            ->assertSee('Вход')
            ->assertDontSee('Регистрация')
            ->assertDontSee('data-account-menu', false)
            ->assertSee('data-mobile-latest', false)
            ->assertSeeInOrder([
                'iPhone 13, 128 GB',
                'Двустаен апартамент под наем в центъра',
                'BMW 320d, 2016, автоматик',
                'Планински велосипед 29 цола',
            ])
            ->assertDontSee('Opel Corsa, дълго карана');

        $this->assertSame(5, substr_count($this->get('/')->getContent(), 'data-home-category'));
    }

    public function test_latest_ads_page_lists_newest_first(): void
    {
        $this->get(route('ads.latest'))
            ->assertOk()
            ->assertSee('Нови обяви')
            ->assertSee('iPhone 13, 128 GB')
            ->assertSee('images/ads/iphone.jpg', false)
            ->assertDontSee('Opel Corsa, дълго карана');

        $this->get(route('ads.latest', ['page' => 2]))
            ->assertOk()
            ->assertSee('Opel Corsa, дълго карана')
            ->assertDontSee('iPhone 13, 128 GB');
    }

    public function test_car_category_inherits_the_parent_condition(): void
    {
        $cars = Category::query()->where('slug', 'leki-avtomobili')->firstOrFail();
        $fields = $cars->effectiveAttributes();

        $this->assertTrue($fields->contains('key', 'condition'));
        $this->assertTrue($fields->contains('key', 'make'));
        $this->assertTrue($fields->contains('key', 'model'));
        $this->assertNotNull($fields->firstWhere('key', 'model')->depends_on_attribute_id);
        $this->assertSame(
            $fields->firstWhere('key', 'make')->id,
            $fields->firstWhere('key', 'model')->depends_on_attribute_id,
        );
    }

    public function test_child_field_replaces_a_parent_field_with_the_same_key(): void
    {
        $parent = Category::query()->create([
            'name' => 'Родител',
            'slug' => 'roditel',
            'icon' => 'car',
            'sort' => 1,
        ]);
        $child = Category::query()->create([
            'parent_id' => $parent->id,
            'name' => 'Дете',
            'slug' => 'dete',
            'icon' => 'car',
            'sort' => 1,
        ]);

        Attribute::query()->create([
            'category_id' => $parent->id,
            'key' => 'condition',
            'name' => 'От родителя',
            'type' => 'select',
            'sort' => 1,
        ]);
        Attribute::query()->create([
            'category_id' => $child->id,
            'key' => 'condition',
            'name' => 'От детето',
            'type' => 'select',
            'sort' => 1,
        ]);

        $this->assertSame('От детето', $child->effectiveAttributes()->firstWhere('key', 'condition')->name);
    }

    public function test_search_filters_by_city_and_keyword(): void
    {
        $sofia = City::query()->where('slug', 'sofia')->firstOrFail();

        $this->get('/tarsene?city='.$sofia->id.'&q=BMW')
            ->assertOk()
            ->assertSee('BMW 320d, 2016, автоматик')
            ->assertDontSee('Audi A4 2.0 TFSI');
    }

    public function test_search_listing_filters_sorts_and_keeps_one_card_per_row_on_phones(): void
    {
        $sofia = City::query()->where('slug', 'sofia')->firstOrFail();
        $page = $this->get('/tarsene?city='.$sofia->id.'&q=BMW');

        $page->assertOk()
            ->assertSee('name="price_min"', false)
            ->assertSee('name="price_max"', false)
            ->assertSee('name="cities[]"', false)
            ->assertSee('data-sort', false)
            ->assertSee('data-filter-pill', false)
            ->assertSee('grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4', false)
            ->assertSee('hidden max-w-3xl md:block', false);

        $pill = collect($page->viewData('pills'))->firstWhere('label', 'София');
        $this->assertNotNull($pill);
        $this->assertStringNotContainsString('city=', $pill['url']);
        $this->assertStringContainsString('q=BMW', $pill['url']);

        $this->get('/tarsene?q=BMW&price_max=10000')
            ->assertOk()
            ->assertSee('Цена до 10 000 €', false)
            ->assertDontSee('BMW 320d, 2016, автоматик');

        $expected = Ad::query()
            ->published()
            ->orderByRaw('CASE WHEN price IS NULL THEN 1 ELSE 0 END')
            ->orderBy('price')
            ->oldest('id')
            ->limit(12)
            ->pluck('id')
            ->all();

        $this->assertSame($expected, $this->get('/tarsene?sort=price_asc')->viewData('ads')->pluck('id')->all());

        $this->get('/kategoriya/avtomobili')
            ->assertOk()
            ->assertSee('grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3', false)
            ->assertSee('pt-3 pb-8 md:py-8', false)
            ->assertSee('data-sort', false)
            ->assertSee('data-filters-open', false)
            ->assertSee('data-filters-modal', false)
            ->assertSee('Филтри');
    }

    public function test_parent_category_lists_ads_from_its_children(): void
    {
        $this->get('/kategoriya/avtomobili')
            ->assertOk()
            ->assertSee('Леки автомобили')
            ->assertSee('BMW 320d, 2016, автоматик')
            ->assertDontSee('iPhone 13, 128 GB');
    }

    public function test_category_counts_and_location_counts(): void
    {
        $tree = Category::query()->where('slug', 'avtomobili')->firstOrFail();
        $published = Ad::query()->published()->whereIn('category_id', $tree->subtreeIds())->count();
        $home = $this->get('/');
        $cars = collect($home->viewData('categories'))->firstWhere('slug', 'avtomobili');

        $this->assertSame($published, $cars->ads_count);
        $this->assertSame(9, $cars->ads_count);

        $page = $this->get('/kategoriya/avtomobili');
        $page->assertOk()->assertSee('data-count="9"', false)->assertSee('data-count="0"', false);

        $sofia = City::query()->where('slug', 'sofia')->firstOrFail();
        $plovdiv = City::query()->where('slug', 'plovdiv')->firstOrFail();
        $sofiaCount = Ad::query()->published()->where('city_id', $sofia->id)->whereIn('category_id', $tree->subtreeIds())->count();
        $plovdivCount = Ad::query()->published()->where('city_id', $plovdiv->id)->whereIn('category_id', $tree->subtreeIds())->count();

        $this->assertMatchesRegularExpression('/data-label="София"\s+data-count="'.$sofiaCount.'"/', $page->getContent());
        $this->assertMatchesRegularExpression('/data-label="Пловдив"\s+data-count="'.$plovdivCount.'"/', $page->getContent());

        $bmw = $tree->effectiveAttributes()->firstWhere('key', 'make')->options->firstWhere('label', 'BMW')->id;
        $bmwPlovdiv = Ad::query()->published()
            ->where('city_id', $plovdiv->id)
            ->whereIn('category_id', $tree->subtreeIds())
            ->whereHas('values', fn ($values) => $values->where('option_id', $bmw))
            ->count();

        $this->assertGreaterThan($bmwPlovdiv, $plovdivCount);
        $filtered = $this->get('/kategoriya/avtomobili?'.http_build_query(['f' => ['make' => $bmw]]));
        $filtered->assertOk();
        $this->assertMatchesRegularExpression('/data-label="Пловдив"\s+data-count="'.$bmwPlovdiv.'"/', $filtered->getContent());

        $this->get('/kategoriya/leki-avtomobili')
            ->assertOk()
            ->assertSee('data-subcategory', false)
            ->assertSee('data-count="9"', false);
    }

    public function test_ad_page_puts_the_seller_under_the_summary(): void
    {
        $ad = Ad::query()->where('title', 'BMW 320d, 2016, автоматик')->firstOrFail();
        $seller = $ad->user;
        $since = $seller->created_at->locale('bg')->isoFormat('MMMM YYYY');
        $count = Ad::query()->published()->where('user_id', $seller->id)->count();

        $page = $this->get(route('ads.show', $ad));
        $page->assertOk()
            ->assertSee('data-ad-summary', false)
            ->assertSee('data-seller-card', false)
            ->assertDontSee('За продавача')
            ->assertDontSee('Виж профила')
            ->assertDontSee('Характеристики')
            ->assertSee($seller->name)
            ->assertSee('В obyavi от '.$since, false)
            ->assertSee($count.' обяви', false)
            ->assertSee('14 500 €', false)
            ->assertSee('Дизел')
            ->assertSee('data-spec-icon="pin"', false)
            ->assertSee('data-spec-icon="fuel"', false)
            ->assertSee('data-spec-icon="calendar"', false)
            ->assertSee('data-description', false)
            ->assertSee('Описание')
            ->assertSee('Сервизна история и кожен салон. Колата е в движение и се намира в София.')
            ->assertSee('tel:+359888123456', false)
            ->assertSee('0888 123 456', false)
            ->assertSee('Обади се', false)
            ->assertSee('data-views="1"', false)
            ->assertSee('Запази')
            ->assertSee('data-gallery', false)
            ->assertSee('images/ads/bmw-320d.jpg', false)
            ->assertSee('Още от '.$seller->name);

        $html = $page->getContent();
        $this->assertGreaterThan(strpos($html, 'data-ad-summary'), strpos($html, 'data-seller-card'));
        $sellerEnd = strpos($html, '</section>', strpos($html, 'data-seller-card'));
        $this->assertGreaterThan($sellerEnd, strpos($html, 'data-phone'));

        $more = Str::after($html, 'data-seller-ads');
        $this->assertStringContainsString('iPhone 13, 128 GB', $more);
        $this->assertStringNotContainsString($ad->slug, $more);

        $this->assertSame(1, $ad->fresh()->views_count);
        $this->actingAs($seller)->get(route('ads.show', $ad))->assertOk()->assertSee('data-views="1"', false);
        $this->assertSame(1, $ad->fresh()->views_count);

        auth()->logout();
        $this->get(route('ads.show', $ad))->assertSee('data-views="2"', false);
    }

    public function test_a_visitor_can_report_an_ad_and_open_its_gallery(): void
    {
        $ad = Ad::query()->where('title', 'BMW 320d, 2016, автоматик')->firstOrFail();
        $user = User::factory()->create();

        $this->get(route('ads.show', $ad))
            ->assertOk()
            ->assertSee('data-gallery-open', false)
            ->assertSee('data-gallery-prev', false)
            ->assertSee('data-lightbox', false)
            ->assertSee('images/ads/bmw-320d-rear.jpg', false)
            ->assertSee('images/ads/bmw-320d-interior.jpg', false)
            ->assertSee('Докладвай проблем')
            ->assertSee('Подозрение за измама');

        $this->from(route('ads.show', $ad))
            ->post(route('ads.report', $ad), [
                'reason' => 'scam',
                'details' => 'Цената изглежда нереална.',
            ])
            ->assertRedirect(route('ads.show', $ad))
            ->assertSessionHas('success', 'Благодарим — ще прегледаме сигнала.');

        $this->assertDatabaseHas('ad_reports', [
            'ad_id' => $ad->id,
            'user_id' => null,
            'reason' => 'scam',
            'details' => 'Цената изглежда нереална.',
            'status' => 'pending',
        ]);

        $this->get(route('ads.show', $ad))->assertSee('Благодарим — ще прегледаме сигнала.');

        $this->from(route('ads.show', $ad))
            ->post(route('ads.report', $ad), ['reason' => 'nope'])
            ->assertSessionHasErrors('reason');

        $this->actingAs($user)->post(route('ads.report', $ad), [
            'reason' => 'wrong_info',
        ])->assertRedirect();

        $this->assertDatabaseHas('ad_reports', [
            'ad_id' => $ad->id,
            'user_id' => $user->id,
            'reason' => 'wrong_info',
        ]);
    }

    public function test_a_priced_ad_offers_the_leasing_calculator(): void
    {
        $ad = Ad::query()->where('title', 'BMW 320d, 2016, автоматик')->firstOrFail();

        $page = $this->get(route('ads.show', $ad));
        $page->assertOk()
            ->assertSee('data-lease-open', false)
            ->assertSee('Лизинг калкулатор')
            ->assertSee('UniCredit Bulbank')
            ->assertSee('Месечна вноска');

        $html = $page->getContent();
        $this->assertGreaterThan(strpos($html, 'data-seller-card'), strpos($html, 'data-lease-open'));

        $free = Ad::query()->where('title', 'iPhone 13, 128 GB')->firstOrFail();
        $free->update(['price' => null]);

        $this->get(route('ads.show', $free))->assertOk()->assertDontSee('data-lease-open', false);
    }

    public function test_guest_is_sent_to_login_before_publishing(): void
    {
        $this->get('/publikuvai')->assertRedirect('/login');
    }

    public function test_a_user_can_publish_into_a_leaf_category(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $city = City::query()->where('slug', 'varna')->firstOrFail();
        $fields = Category::query()->where('slug', 'telefoni')->firstOrFail()->effectiveAttributes();
        $values = [];

        foreach (['condition' => 'Нов', 'brand' => 'Samsung', 'storage' => '256 GB', 'ram' => '8 GB'] as $key => $label) {
            $values[$key] = $fields->firstWhere('key', $key)->options->firstWhere('label', $label)->id;
        }

        $response = $this->actingAs($user)->post('/publikuvai', [
            'category' => 'telefoni',
            'city_id' => $city->id,
            'title' => 'Samsung Galaxy, нов',
            'description' => 'Запечатан телефон с пълна кутия и гаранция.',
            'phone' => '0888 111 222',
            'price' => 700,
            'values' => $values,
            'photos' => [UploadedFile::fake()->image('telefon.jpg', 800, 600)],
        ]);

        $response->assertRedirect();
        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('Samsung Galaxy, нов')
            ->assertSee('256 GB')
            ->assertSee('/storage/ads/', false)
            ->assertSee('0888 111 222', false)
            ->assertSee('tel:+359888111222', false);

        $this->assertSame('0888111222', $user->fresh()->phone);
    }

    public function test_publish_form_is_a_three_step_wizard(): void
    {
        $user = User::factory()->create(['phone' => '0888111222']);

        $this->actingAs($user)->get('/publikuvai')
            ->assertOk()
            ->assertSee('data-step="1"', false)
            ->assertSee('data-step="2"', false)
            ->assertSee('data-step="3"', false)
            ->assertSee('data-initial-step="1"', false)
            ->assertSee('data-drop', false)
            ->assertSee('data-editor', false)
            ->assertSee('data-publish-overlay', false)
            ->assertSee('grid-cols-[minmax(0,1fr)_8.5rem]', false)
            ->assertSee('grid-cols-2', false)
            ->assertSee('value="0888 111 222"', false)
            ->assertSee('Запазва се в профила и се попълва при следващите обяви.')
            ->assertSee('Обявата се създава')
            ->assertSee('Пуснете снимките тук')
            ->assertSee('<option value="">Изберете</option>', false);
    }

    public function test_publish_wizard_returns_to_the_failing_step(): void
    {
        $user = User::factory()->create();
        $city = City::query()->where('slug', 'varna')->firstOrFail();
        $fields = Category::query()->where('slug', 'telefoni')->firstOrFail()->effectiveAttributes();
        $values = [];

        foreach (['condition' => 'Нов', 'brand' => 'Samsung', 'storage' => '256 GB', 'ram' => '8 GB'] as $key => $label) {
            $values[$key] = $fields->firstWhere('key', $key)->options->firstWhere('label', $label)->id;
        }

        $this->actingAs($user)->from('/publikuvai')->post('/publikuvai', [
            'category' => 'telefoni',
            'city_id' => $city->id,
            'title' => 'Телефон без текст',
            'description' => '<p><br></p>',
            'phone' => '0888 111 222',
            'price' => 10,
            'values' => $values,
        ])->assertRedirect('/publikuvai')->assertSessionHasErrors('description');

        $this->withCookie(config('session.cookie'), session()->getId())
            ->get('/publikuvai')
            ->assertOk()
            ->assertSee('data-initial-step="2"', false)
            ->assertSee('Въведете описание.');

        unset($values['ram']);

        $this->from('/publikuvai')->post('/publikuvai', [
            'category' => 'telefoni',
            'city_id' => $city->id,
            'title' => 'Телефон без памет',
            'description' => 'Пълен комплект.',
            'phone' => '0888 111 222',
            'price' => 10,
            'values' => $values,
        ])->assertRedirect('/publikuvai')->assertSessionHasErrors('values.ram');

        $this->withCookie(config('session.cookie'), session()->getId())
            ->get('/publikuvai')
            ->assertOk()
            ->assertSee('data-initial-step="3"', false)
            ->assertSee('Попълнете RAM.');
    }

    public function test_rich_description_is_stored_without_scripts(): void
    {
        Storage::fake('public');
        $clean = Ad::cleanDescription('<p>Обадете се <strong>днес</strong>.</p><script>alert(1)</script><div>втори ред</div>');
        $this->assertStringContainsString('<strong>днес</strong>', $clean);
        $this->assertStringContainsString('<p>втори ред</p>', $clean);
        $this->assertStringNotContainsString('alert', $clean);
        $this->assertStringNotContainsString('script', strtolower($clean));
        $this->assertSame('', Ad::plainText('<p><br></p>'));
        $this->assertSame('Сервизна история', Ad::cleanDescription('Сервизна история'));

        $link = Ad::cleanDescription('<a href="javascript:alert(1)">текст</a><a href="https://obyavi.test">сайт</a>');
        $this->assertStringNotContainsString('javascript', strtolower($link));
        $this->assertStringContainsString('href="https://obyavi.test"', $link);
        $this->assertStringContainsString('rel="noopener noreferrer"', $link);

        $user = User::factory()->create();
        $city = City::query()->where('slug', 'varna')->firstOrFail();
        $fields = Category::query()->where('slug', 'telefoni')->firstOrFail()->effectiveAttributes();
        $values = [];

        foreach (['condition' => 'Нов', 'brand' => 'Samsung', 'storage' => '256 GB', 'ram' => '8 GB'] as $key => $label) {
            $values[$key] = $fields->firstWhere('key', $key)->options->firstWhere('label', $label)->id;
        }

        $response = $this->actingAs($user)->post('/publikuvai', [
            'category' => 'telefoni',
            'city_id' => $city->id,
            'title' => 'Телефон с оформление',
            'description' => '<p>Обадете се <strong>днес</strong>.</p><script>alert(1)</script>',
            'phone' => '0888 111 222',
            'price' => 700,
            'values' => $values,
        ]);

        $response->assertRedirect();
        $ad = Ad::query()->where('title', 'Телефон с оформление')->firstOrFail();
        $this->assertStringContainsString('<strong>днес</strong>', $ad->description);
        $this->assertStringNotContainsString('alert', $ad->description);

        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('<strong>днес</strong>', false)
            ->assertDontSee('alert(1)', false);

        $this->getJson('/api/browse/ads/'.$ad->slug)
            ->assertOk()
            ->assertJsonPath('description', 'Обадете се днес.');
    }

    public function test_parent_car_filters_use_brand_once_and_model_as_multi_select(): void
    {
        $response = $this->get('/kategoriya/avtomobili');

        $response->assertOk()
            ->assertSee('name="f[make]"', false)
            ->assertSee('name="f[model][]"', false)
            ->assertSee('name="f[condition][]"', false)
            ->assertSee('data-picker-search', false)
            ->assertSee('data-subcategory', false)
            ->assertSee('data-sort', false)
            ->assertSee('Цена от')
            ->assertSee('Локация')
            ->assertDontSee('name="f[make][]"', false)
            ->assertDontSee('n[year][min]', false)
            ->assertDontSee('aspect-square', false)
            ->assertDontSee('data-filter-pill', false);

        $this->get('/kategoriya/leki-avtomobili')
            ->assertOk()
            ->assertSee('n[year][min]', false)
            ->assertSee('name="f[fuel][]"', false);

        $this->get('/kategoriya/telefoni')
            ->assertOk()
            ->assertSee('name="f[brand]"', false)
            ->assertDontSee('name="f[brand][]"', false)
            ->assertSee('name="f[storage][]"', false);

        $this->get('/kategoriya/busove')
            ->assertOk()
            ->assertSee('name="f[make]"', false)
            ->assertDontSee('name="f[model][]"', false);
    }

    public function test_car_category_filters_sorts_and_paginates(): void
    {
        $cars = Category::query()->where('slug', 'avtomobili')->firstOrFail();
        $fields = $cars->effectiveAttributes();
        $bmw = $fields->firstWhere('key', 'make')->options->firstWhere('label', 'BMW')->id;
        $model320 = $fields->firstWhere('key', 'model')->options->firstWhere('label', '320')->id;
        $sofia = City::query()->where('slug', 'sofia')->firstOrFail();
        $varna = City::query()->where('slug', 'varna')->firstOrFail();
        $diesel = Category::query()->where('slug', 'leki-avtomobili')->firstOrFail()
            ->effectiveAttributes()
            ->firstWhere('key', 'fuel')
            ->options
            ->firstWhere('label', 'Дизел')
            ->id;

        $bmwPage = $this->get('/kategoriya/avtomobili?'.http_build_query(['f' => ['make' => $bmw]]));
        $bmwPage->assertOk()
            ->assertSee('BMW 320d, 2016, автоматик')
            ->assertSee('BMW X5 xDrive')
            ->assertDontSee('Audi A4 2.0 TFSI')
            ->assertSee('data-filter-pill', false);

        $target = parse_url($bmwPage->viewData('pills')[0]['url']);
        $this->get($target['path'].(isset($target['query']) ? '?'.$target['query'] : ''))
            ->assertOk()
            ->assertSee('Audi A4 2.0 TFSI')
            ->assertDontSee('data-filter-pill', false);

        $this->get('/kategoriya/avtomobili?'.http_build_query(['f' => ['model' => [$model320]]]))
            ->assertOk()
            ->assertSee('BMW 320d, 2016, автоматик')
            ->assertDontSee('BMW X5 xDrive')
            ->assertDontSee('Audi A4 2.0 TFSI');

        $this->get('/kategoriya/avtomobili?price_max=10000')
            ->assertOk()
            ->assertSee('VW Golf 1.6 TDI')
            ->assertSee('Opel Corsa, дълго карана')
            ->assertDontSee('BMW 320d, 2016, автоматик')
            ->assertSee('Цена до 10 000 €', false);

        $this->get('/kategoriya/avtomobili?'.http_build_query(['cities' => [$sofia->id, $varna->id]]))
            ->assertOk()
            ->assertSee('BMW 320d, 2016, автоматик')
            ->assertSee('VW Golf 1.6 TDI')
            ->assertDontSee('Audi A4 2.0 TFSI');

        $this->get('/kategoriya/avtomobili?sort=price_asc')
            ->assertOk()
            ->assertSeeInOrder(['Opel Corsa, дълго карана', 'VW Golf 1.6 TDI'])
            ->assertDontSee('BMW X5 xDrive');

        $this->get('/kategoriya/avtomobili')
            ->assertOk()
            ->assertSee('Напред')
            ->assertSee('от 9')
            ->assertDontSee('Opel Corsa, дълго карана');

        $this->get('/kategoriya/avtomobili?page=2')
            ->assertOk()
            ->assertSee('Opel Corsa, дълго карана')
            ->assertDontSee('BMW 320d, 2016, автоматик');

        $this->get('/kategoriya/leki-avtomobili?'.http_build_query(['f' => ['fuel' => [$diesel]]]))
            ->assertOk()
            ->assertSee('BMW 320d, 2016, автоматик')
            ->assertDontSee('Audi A4 2.0 TFSI');

        $this->get('/kategoriya/leki-avtomobili?'.http_build_query(['n' => ['year' => ['min' => 2017]]]))
            ->assertOk()
            ->assertSee('Audi A4 2.0 TFSI')
            ->assertDontSee('BMW 320d, 2016, автоматик');
    }

    public function test_categories_expose_their_logical_attributes(): void
    {
        $this->get('/kategoriya/avtomobili')
            ->assertOk()
            ->assertSee('Цвят')
            ->assertSee('name="f[color][]"', false)
            ->assertDontSee('n[year][min]', false);

        $this->get('/kategoriya/leki-avtomobili')
            ->assertOk()
            ->assertSee('name="f[body][]"', false);

        $this->get('/kategoriya/busove')
            ->assertOk()
            ->assertSee('name="f[gearbox][]"', false);

        $this->get('/kategoriya/mototsikleti')
            ->assertOk()
            ->assertSee('name="f[fuel][]"', false)
            ->assertSee('name="f[kind][]"', false);

        $this->get('/kategoriya/imoti')
            ->assertOk()
            ->assertSee('n[area][min]', false)
            ->assertSee('Тип сделка')
            ->assertSee('name="f[deal][]"', false);

        $this->get('/kategoriya/imoti?'.http_build_query(['n' => ['area' => ['min' => 90]]]))
            ->assertOk()
            ->assertSee('Тристаен тухлен апартамент в Пловдив')
            ->assertDontSee('Двустаен апартамент под наем в центъра');

        $this->get('/kategoriya/kashti')
            ->assertOk()
            ->assertSee('n[rooms][min]', false)
            ->assertSee('Строителство')
            ->assertDontSee('name="f[rooms][]"', false);

        $this->get('/kategoriya/stai')
            ->assertOk()
            ->assertSee('n[floor][min]', false);

        $this->get('/kategoriya/partzeli')->assertOk()->assertSee('Предназначение');
        $this->get('/kategoriya/kompyutri-i-periferiya')
            ->assertOk()
            ->assertSee('RAM памет')
            ->assertSee('Дискове')
            ->assertSee('Мишки');
        $this->get('/kategoriya/ram-pamet')->assertOk()->assertSee('DDR5');
        $this->get('/kategoriya/mishki')->assertOk()->assertSee('Геймърска');
        $this->get('/kategoriya/laptopi')->assertOk()->assertSee('Диагонал');
        $this->get('/kategoriya/tableti')->assertOk()->assertSee('RAM')->assertSee('Диагонал');
        $this->get('/kategoriya/zhivotni')->assertOk()->assertSee('Пол')->assertSee('Възраст');
        $this->get('/kategoriya/rabota')->assertOk()->assertSee('n[salary][min]', false);
        $this->get('/kategoriya/uslugi')->assertOk()->assertSee('Място');
        $this->get('/kategoriya/transport')->assertOk()->assertSee('Обхват');
        $this->get('/kategoriya/detski-drehi')->assertOk()->assertSee('Момче')->assertSee('Аксесоар');
        $this->get('/kategoriya/moda')->assertOk()->assertSee('Цвят');
        $this->get('/kategoriya/velosipedi')->assertOk()->assertSee('Гуми');

        $cars = Category::query()->where('slug', 'avtomobili')->firstOrFail();
        $this->assertFalse($cars->effectiveAttributes()->firstWhere('key', 'color')->is_required);
        $this->assertNull($cars->effectiveAttributes()->firstWhere('key', 'year'));

        $bike = Category::query()->where('slug', 'velosipedi')->firstOrFail();
        $this->assertFalse($bike->effectiveAttributes()->firstWhere('key', 'wheel')->is_required);
    }

    public function test_signed_in_name_opens_an_account_menu_before_compare(): void
    {
        $user = User::query()->where('email', 'demo@obyavi.test')->firstOrFail();

        $html = $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('data-account-menu', false)
            ->assertSee('Виж профила')
            ->assertSee('Обяви')
            ->assertSee('Търсения')
            ->assertSee('Известия')
            ->assertSee('Изход')
            ->getContent();

        $navStart = strpos($html, '<nav');
        $nav = substr($html, $navStart, strpos($html, '</nav>', $navStart) - $navStart);
        $this->assertStringNotContainsString('Изход', $nav);
        $this->assertStringNotContainsString('Виж профила', $nav);
        $this->assertStringNotContainsString('>Профил<', $nav);

        $menuAt = strpos($html, 'data-account-menu');
        $menu = substr($html, $menuAt, strpos($html, 'data-open-drawer="compare"') - $menuAt);
        $this->assertLessThan(strpos($menu, 'h-7 w-7'), strpos($menu, $user->name));
        $this->assertLessThan(strpos($html, 'data-open-drawer="compare"'), $menuAt);
    }
}
