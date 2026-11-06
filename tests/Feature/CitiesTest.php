<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\Category;
use App\Models\City;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CitiesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_the_cities_page_links_every_oblast_and_lists_cities(): void
    {
        $response = $this->get('/gradove')->assertOk();

        $response->assertSee('bulgaria-map', false);
        $response->assertSee('София');
        $response->assertSee('Смолян');
        $response->assertSee(route('cities.show', 'plovdiv'), false);
        $response->assertSee('data-city="sofia"', false);
    }

    public function test_picking_a_city_then_a_category_opens_the_category_page(): void
    {
        $sofia = City::query()->where('slug', 'sofia')->firstOrFail();
        $cars = route('categories.show', ['category' => 'avtomobili', 'cities' => [$sofia->id]]);
        $phones = route('categories.show', ['category' => 'telefoni', 'cities' => [$sofia->id]]);

        $this->get('/gradove/sofia')
            ->assertOk()
            ->assertSee('Изберете категория')
            ->assertDontSee('BMW 320d, 2016, автоматик')
            ->assertSee($cars, false)
            ->assertSee($phones, false)
            ->assertSee('data-all-categories', false)
            ->assertSee(route('search', ['city' => $sofia->id]), false);

        $this->get($cars)
            ->assertOk()
            ->assertSee('BMW 320d, 2016, автоматик')
            ->assertSee('Леки автомобили')
            ->assertDontSee('Ford Focus 1.0')
            ->assertDontSee('iPhone 13, 128 GB');
    }

    public function test_picking_a_category_then_a_city_opens_the_category_page(): void
    {
        $sofia = City::query()->where('slug', 'sofia')->firstOrFail();
        $cars = route('categories.show', ['category' => 'avtomobili', 'cities' => [$sofia->id]]);

        $this->get('/kategorii')
            ->assertOk()
            ->assertSee('Изберете категория')
            ->assertSee('/gradove?category=avtomobili', false)
            ->assertDontSee('BMW 320d, 2016, автоматик');

        $this->get('/gradove?category=avtomobili')
            ->assertOk()
            ->assertSee('bulgaria-map', false)
            ->assertSee($cars, false)
            ->assertSee('data-all-cities', false)
            ->assertSee(route('categories.show', 'avtomobili'), false)
            ->assertDontSee('BMW 320d, 2016, автоматик');

        $this->get($cars)
            ->assertOk()
            ->assertSee('BMW 320d, 2016, автоматик')
            ->assertDontSee('Ford Focus 1.0');
    }

    public function test_maps_and_city_categories_count_the_ads_in_scope(): void
    {
        $sofia = City::query()->where('slug', 'sofia')->firstOrFail();
        $cars = Category::query()->where('slug', 'avtomobili')->firstOrFail();
        $inCity = Ad::query()->published()->where('city_id', $sofia->id)->whereIn('category_id', $cars->subtreeIds())->count();
        $everywhere = Ad::query()->published()->whereIn('category_id', $cars->subtreeIds())->count();
        $allInSofia = Ad::query()->published()->where('city_id', $sofia->id)->count();
        $smolyan = City::query()->where('slug', 'smolyan')->firstOrFail();
        $smolyanCount = Ad::query()->published()->where('city_id', $smolyan->id)->count();

        $this->assertGreaterThan(0, $inCity);
        $this->assertGreaterThan($inCity, $everywhere);

        $this->get('/gradove/sofia')
            ->assertOk()
            ->assertSee('data-child-count=', false)
            ->assertSee('>Автомобили</span>', false)
            ->assertSee('>('.$inCity.')</span>', false)
            ->assertDontSee('>('.$everywhere.')</span>', false);

        $this->get('/gradove?category=avtomobili')
            ->assertOk()
            ->assertSee('data-city="sofia" data-map-count="'.$inCity.'"', false)
            ->assertSee('class="map-count">'.$inCity.'<', false);

        $this->get('/gradove')
            ->assertOk()
            ->assertSee('data-city="sofia" data-map-count="'.$allInSofia.'"', false)
            ->assertSee('data-city="smolyan" data-map-count="'.$smolyanCount.'"', false);

        $this->get('/')
            ->assertOk()
            ->assertSee('data-city="sofia" data-map-count="'.$allInSofia.'"', false);
    }
}
