<?php

namespace Tests\Feature;

use App\Models\City;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchSuggestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_suggestions_lead_with_attribute_categories_then_three_ads(): void
    {
        $response = $this->getJson('/tarsene/predlozheniya?q='.urlencode('бмв'))->assertOk();
        $payload = $response->json();

        $this->assertSame(2, $payload['categories'][0]['count']);
        $this->assertSame('Автомобили марка BMW', $payload['categories'][0]['name']);
        $this->assertNull($payload['categories'][0]['detail']);
        $this->assertStringContainsString('/kategoriya/avtomobili', $payload['categories'][0]['url']);
        $names = array_column($payload['categories'], 'name');
        $this->assertContains('Мотоциклети марка BMW', $names);
        $this->assertSame(0, collect($payload['categories'])->firstWhere('name', 'Мотоциклети марка BMW')['count']);
        $this->assertLessThanOrEqual(3, count($payload['ads']));
        $this->assertGreaterThanOrEqual(count($payload['ads']), $payload['total']);
        $titles = array_column($payload['ads'], 'title');
        $this->assertContains('BMW 320d, 2016, автоматик', $titles);
        $this->assertNotContains('iPhone 13, 128 GB', $titles);
        $this->assertSame(2, $payload['search']['count']);
        $this->assertSame('Търси бмв', $payload['search']['name']);
        $this->assertStringContainsString('q=', $payload['search']['url']);
        $this->assertSame('Покажи всички '.$payload['total'].' резултата', $payload['more']);

        $this->get('/')->assertOk()
            ->assertSee('data-search-suggest', false)
            ->assertDontSee('>Търсене</button>', false);
    }

    public function test_latin_category_spelling_and_attribute_spelling_match(): void
    {
        $cars = $this->getJson('/tarsene/predlozheniya?q=avtomobili')->assertOk()->json();
        $this->assertTrue(collect($cars['categories'])->contains(fn ($row) => $row['name'] === 'Автомобили' && $row['detail'] === null));

        $phones = $this->getJson('/tarsene/predlozheniya?q=telefon')->assertOk()->json();
        $this->assertTrue(collect($phones['categories'])->contains(fn ($row) => $row['name'] === 'Телефони'));

        $diesel = $this->getJson('/tarsene/predlozheniya?q=dizel')->assertOk()->json();
        $this->assertTrue(collect($diesel['categories'])->contains(fn ($row) => $row['name'] === 'Леки автомобили гориво Дизел'));
        $this->assertContains('BMW 320d, 2016, автоматик', array_column($diesel['ads'], 'title'));
        $this->assertNotContains('iPhone 13, 128 GB', array_column($diesel['ads'], 'title'));
    }

    public function test_show_all_uses_the_same_matches_and_respects_the_city(): void
    {
        $sofia = City::query()->where('slug', 'sofia')->firstOrFail();

        $payload = $this->getJson('/tarsene/predlozheniya?q=bmw&city='.$sofia->id)->assertOk()->json();
        $this->assertSame('Търси bmw в София', $payload['search']['name']);
        $this->assertStringContainsString('city='.$sofia->id, $payload['search']['url']);
        $this->assertSame('Автомобили марка BMW в София', $payload['categories'][0]['name']);
        $this->assertStringContainsString('cities', $payload['categories'][0]['url']);
        $this->assertStringContainsString((string) $sofia->id, $payload['categories'][0]['url']);
        $this->assertContains('BMW 320d, 2016, автоматик в София', array_column($payload['ads'], 'title'));
        $this->assertNotContains('Ford Focus 1.0', array_column($payload['ads'], 'title'));
        $this->assertStringEndsWith(' в София', $payload['more']);

        $cars = $this->getJson('/tarsene/predlozheniya?q=avtomobili&city='.$sofia->id)->assertOk()->json();
        $category = collect($cars['categories'])->firstWhere('name', 'Автомобили в София');
        $this->assertNotNull($category);
        $this->assertSame(2, $category['count']);
        $leaf = collect($cars['categories'])->firstWhere('name', 'Леки автомобили в София');
        $this->assertSame(2, $leaf['count']);
        $this->assertSame($cars['total'], $cars['search']['count']);
        $this->assertStringContainsString('cities', $category['url']);

        $this->get($category['url'])
            ->assertOk()
            ->assertSee('BMW 320d, 2016, автоматик')
            ->assertDontSee('Audi A4 2.0 TFSI');

        $this->get('/tarsene?q='.urlencode('бмв'))
            ->assertOk()
            ->assertSee('BMW 320d, 2016, автоматик')
            ->assertDontSee('iPhone 13, 128 GB');

        $one = $this->getJson('/tarsene/predlozheniya?q=a')->assertOk()->json();
        $this->assertSame('Търси a', $one['search']['name']);
        $this->assertNotEmpty($one['categories']);
    }
}
