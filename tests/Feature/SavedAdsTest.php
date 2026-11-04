<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SavedAdsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_header_has_compare_and_favorite_icons(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-open-drawer="compare"', false)
            ->assertSee('data-open-drawer="favorites"', false)
            ->assertSee('aria-label="Сравнение"', false)
            ->assertSee('aria-label="Любими"', false)
            ->assertSee('data-drawer="compare"', false)
            ->assertSee('left-0 max-w-3xl', false)
            ->assertSee('data-drawer="favorites"', false)
            ->assertSee('right-0 max-w-md', false);
    }

    public function test_a_guest_can_favorite_without_an_account(): void
    {
        $ad = Ad::query()->where('title', 'iPhone 13, 128 GB')->firstOrFail();

        $this->post(route('ads.favorite', $ad))->assertRedirect();
        $this->assertDatabaseCount('favorites', 0);

        $this->get(route('ads.latest'))
            ->assertOk()
            ->assertSee('Премахни от любими', false);

        $this->get(route('favorites.drawer'))
            ->assertOk()
            ->assertSee($ad->title)
            ->assertSee('Сравни')
            ->assertSee('Премахни');

        $home = $this->get('/');
        $home->assertOk();
        $this->assertMatchesRegularExpression('/data-bag-count="favorites"[^>]*>\s*1\s*</', $home->getContent());

        $this->postJson(route('ads.favorite', $ad))
            ->assertOk()
            ->assertJson(['favorited' => false, 'count' => 0]);

        $this->get(route('favorites.drawer'))->assertSee('Няма запазени обяви.');
    }

    public function test_login_keeps_guest_favorites_on_the_account(): void
    {
        $ad = Ad::query()->where('title', 'iPhone 13, 128 GB')->firstOrFail();
        $user = User::factory()->create();

        $this->post(route('ads.favorite', $ad))->assertRedirect();
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'ad_id' => $ad->id,
        ]);
        $this->get(route('favorites.drawer'))->assertSee($ad->title);
    }

    public function test_a_user_can_toggle_a_favorite(): void
    {
        $ad = Ad::query()->where('title', 'iPhone 13, 128 GB')->firstOrFail();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('ads.favorite', $ad))
            ->assertOk()
            ->assertJson(['favorited' => true, 'count' => 1]);

        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'ad_id' => $ad->id,
        ]);

        $this->actingAs($user)
            ->get(route('ads.show', $ad))
            ->assertOk()
            ->assertSee('Премахни от любими', false);

        $this->actingAs($user)
            ->postJson(route('ads.favorite', $ad))
            ->assertOk()
            ->assertJson(['favorited' => false, 'count' => 0]);

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $user->id,
            'ad_id' => $ad->id,
        ]);
    }

    public function test_compare_lists_ads_and_stops_at_four(): void
    {
        $iphone = Ad::query()->where('title', 'iPhone 13, 128 GB')->firstOrFail();
        $bmw = Ad::query()->where('title', 'BMW 320d, 2016, автоматик')->firstOrFail();

        $this->post(route('ads.favorite', $iphone));
        $this->postJson(route('compare.toggle', $iphone))
            ->assertOk()
            ->assertJson(['compared' => true, 'count' => 1, 'message' => null]);

        $this->get(route('favorites.drawer'))->assertSee('В сравнението');
        $this->get(route('compare.drawer'))
            ->assertOk()
            ->assertSee($iphone->title)
            ->assertSee('Добавете още една обява, за да ги сравните.');

        $this->postJson(route('compare.toggle', $bmw))->assertJsonPath('count', 2);

        $this->get(route('compare.drawer'))
            ->assertSee('Цена')
            ->assertSee('Град')
            ->assertSee($bmw->title)
            ->assertDontSee('Добавете още една обява');

        $home = $this->get('/');
        $this->assertMatchesRegularExpression('/data-bag-count="compare"[^>]*>\s*2\s*</', $home->getContent());

        $extra = Ad::query()->published()->whereNotIn('id', [$iphone->id, $bmw->id])->orderBy('id')->limit(3)->get();

        foreach ($extra->take(2) as $ad) {
            $this->postJson(route('compare.toggle', $ad))->assertJsonPath('compared', true);
        }

        $this->postJson(route('compare.toggle', $extra[2]))
            ->assertOk()
            ->assertJsonPath('compared', false)
            ->assertJsonPath('count', 4)
            ->assertJsonPath('message', 'Можете да сравните до 4 обяви.');

        $this->postJson(route('compare.clear'))
            ->assertOk()
            ->assertJson(['compared' => false, 'count' => 0, 'message' => null]);

        $this->get(route('compare.drawer'))->assertSee('Няма обяви за сравнение.');
    }
}
