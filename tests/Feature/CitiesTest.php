<?php

namespace Tests\Feature;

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
            ->assertSee($phones, false);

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
            ->assertDontSee('BMW 320d, 2016, автоматик');

        $this->get($cars)
            ->assertOk()
            ->assertSee('BMW 320d, 2016, автоматик')
            ->assertDontSee('Ford Focus 1.0');
    }
}
