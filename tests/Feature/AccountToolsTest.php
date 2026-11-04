<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\City;
use App\Models\SearchHistory;
use App\Models\User;
use App\Models\UserApiKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountToolsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_register_and_login_offer_google_facebook_and_apple(): void
    {
        $this->get('/registratsiya')->assertOk()->assertSee('Вход с Google')->assertSee('Вход с Facebook')->assertSee('Вход с Apple');
        $this->get('/login')->assertOk()->assertSee('Вход с Facebook')->assertSee('Вход с Apple');
    }

    public function test_unconfigured_facebook_and_apple_explain_instead_of_failing(): void
    {
        config([
            'services.facebook.client_id' => null,
            'services.facebook.client_secret' => null,
            'services.apple.client_id' => null,
            'services.apple.client_secret' => null,
            'services.apple.team_id' => null,
            'services.apple.key_id' => null,
            'services.apple.private_key' => null,
        ]);

        $this->from('/login')->get('/auth/facebook')->assertRedirect('/login')->assertSessionHas('error');
        $this->from('/registratsiya')->get('/auth/apple')->assertRedirect('/registratsiya')->assertSessionHas('error');
    }

    public function test_search_history_is_stored_for_the_logged_in_user_and_can_be_cleared(): void
    {
        $user = User::query()->where('email', 'demo@obyavi.test')->firstOrFail();

        $this->get('/tarsene?q=BMW')->assertOk();
        $this->assertSame(0, SearchHistory::query()->count());

        $this->actingAs($user)->get('/tarsene?q=BMW');
        $this->actingAs($user)->get('/tarsene?q=BMW&page=2');
        $this->assertSame(1, SearchHistory::query()->where('user_id', $user->id)->count());

        $this->actingAs($user)->get('/tarseniya')->assertOk()->assertSee('BMW');

        $search = SearchHistory::query()->firstOrFail();
        $other = User::factory()->create();
        $foreign = SearchHistory::query()->create([
            'user_id' => $other->id,
            'label' => 'Чуждо',
            'url' => '/tarsene?q=foreign',
            'url_hash' => hash('sha256', '/tarsene?q=foreign'),
            'searched_at' => now(),
        ]);

        $this->actingAs($user)->delete(route('searches.destroy', $foreign))->assertNotFound();
        $this->actingAs($user)->delete(route('searches.destroy', $search))->assertRedirect(route('searches.index'));
        $this->assertSame(0, SearchHistory::query()->where('user_id', $user->id)->count());
        $this->assertNotNull($foreign->fresh());

        $this->actingAs($user);
        for ($i = 0; $i < 21; $i++) {
            $this->get('/tarsene?q=term'.$i);
        }

        $this->assertSame(20, SearchHistory::query()->where('user_id', $user->id)->count());
        $this->assertDatabaseMissing('search_histories', ['label' => 'term0']);
    }

    public function test_notification_choices_are_saved_without_sending_mail(): void
    {
        $user = User::query()->where('email', 'demo@obyavi.test')->firstOrFail();

        $this->actingAs($user)->put('/izvestiya', [
            'subscribe_price_digest' => '1',
            'subscribe_news' => '1',
        ])->assertRedirect('/izvestiya');

        $user->refresh();
        $this->assertTrue($user->subscribe_price_digest);
        $this->assertFalse($user->subscribe_new_listings_digest);
        $this->assertTrue($user->subscribe_news);

        $this->get('/izvestiya')->assertOk()->assertSee('Писмо още не се изпраща');
    }

    public function test_an_api_key_publishes_an_ad_and_stops_working_when_revoked(): void
    {
        $user = User::factory()->create();
        $issued = UserApiKey::issue($user);
        $payload = $this->adPayload();

        $this->postJson('/api/ads', $payload)->assertUnauthorized();
        $this->postJson('/api/ads', $payload, ['Authorization' => 'Bearer wrong-key'])->assertUnauthorized();

        $this->postJson('/api/ads', $payload, [
            'Authorization' => 'Bearer '.$issued['plain'],
        ])->assertCreated()->assertJsonPath('data.city', 'sofia')->assertJsonPath('data.category', 'obuchenie');

        $this->assertNotNull($issued['model']->fresh()->last_used_at);
        $this->getJson('/api/ads', ['X-API-Key' => $issued['plain']])
            ->assertOk()
            ->assertJsonFragment(['title' => 'Уроци по английски']);

        $sofia = City::query()->where('slug', 'sofia')->firstOrFail();
        $this->get(route('categories.show', ['category' => 'obuchenie', 'cities' => [$sofia->id]]))
            ->assertOk()
            ->assertSee('Уроци по английски');

        $this->actingAs($user)->delete('/api-klyuch')->assertRedirect('/api-klyuch');
        $this->postJson('/api/ads', $payload, [
            'Authorization' => 'Bearer '.$issued['plain'],
        ])->assertUnauthorized();
    }

    public function test_the_plain_api_key_is_shown_only_once(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/api-klyuch')->assertRedirect('/api-klyuch')->assertSessionHas('api_key');
        $plain = session('api_key');

        $this->get('/api-klyuch')->assertOk()->assertSee($plain);
        $this->get('/api-klyuch')->assertOk()->assertDontSee($plain);
    }

    private function adPayload(): array
    {
        $category = Category::query()->where('slug', 'obuchenie')->firstOrFail();
        $values = [];

        foreach ($category->effectiveAttributes() as $attribute) {
            if (! $attribute->is_required || $attribute->type !== 'select') {
                continue;
            }

            $values[$attribute->key] = $attribute->options->first()->id;
        }

        return [
            'category' => 'obuchenie',
            'city' => City::query()->where('slug', 'sofia')->value('slug'),
            'title' => 'Уроци по английски',
            'description' => 'Индивидуални уроци в София.',
            'phone' => '0888123456',
            'price' => 30,
            'values' => $values,
        ];
    }
}
