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

        $this->assertSame('Автомобили марка BMW', $payload['categories'][0]['name']);
        $this->assertNull($payload['categories'][0]['detail']);
        $this->assertStringContainsString('/kategoriya/avtomobili', $payload['categories'][0]['url']);
        $names = array_column($payload['categories'], 'name');
        $this->assertContains('Мотоциклети марка BMW', $names);
        $this->assertLessThanOrEqual(3, count($payload['ads']));
        $this->assertGreaterThanOrEqual(count($payload['ads']), $payload['total']);
        $titles = array_column($payload['ads'], 'title');
        $this->assertContains('BMW 320d, 2016, автоматик', $titles);
        $this->assertNotContains('iPhone 13, 128 GB', $titles);
        $this->assertSame('Покажи всички '.$payload['total'].' резултата', $payload['more']);

        $this->get('/')->assertOk()->assertSee('data-search-suggest', false);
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
        $this->assertNotContains('Ford Focus 1.0', array_column($payload['ads'], 'title'));

        $this->get('/tarsene?q='.urlencode('бмв'))
            ->assertOk()
            ->assertSee('BMW 320d, 2016, автоматик')
            ->assertDontSee('iPhone 13, 128 GB');

        $this->getJson('/tarsene/predlozheniya?q=a')->assertOk()->assertJsonPath('categories', []);
    }
}
