<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\AdView;
use App\Models\User;
use App\Services\ViewHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class ViewHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_a_visitor_sees_opened_ads_again_on_the_home_page(): void
    {
        $phone = Ad::query()->where('title', 'iPhone 13, 128 GB')->firstOrFail();
        $bmw = Ad::query()->where('title', 'BMW 320d, 2016, автоматик')->firstOrFail();

        $this->get(route('ads.show', $bmw))->assertOk();
        $this->get(route('ads.show', $phone))->assertOk();

        $home = $this->get('/')->assertOk();
        $home->assertSee('data-mobile-visits', false)
            ->assertSee('Твоите последни посещения')
            ->assertSee(route('visits.index'), false)
            ->assertSee('data-viewed-ad="'.$phone->id.'"', false)
            ->assertSee('data-viewed-ad="'.$bmw->id.'"', false);

        $html = $home->getContent();
        $this->assertLessThan(
            strpos($html, 'data-viewed-ad="'.$bmw->id.'"'),
            strpos($html, 'data-viewed-ad="'.$phone->id.'"'),
        );

        $this->get(route('visits.index'))
            ->assertOk()
            ->assertSee('data-history-ad="'.$phone->id.'"', false)
            ->assertSee('data-history-ad="'.$bmw->id.'"', false);
    }

    public function test_a_signed_in_user_keeps_viewed_ads_after_a_new_session(): void
    {
        $user = User::query()->where('email', 'demo@obyavi.test')->firstOrFail();
        $phone = Ad::query()->where('title', 'iPhone 13, 128 GB')->firstOrFail();

        $this->actingAs($user)->get(route('ads.show', $phone))->assertOk();
        $this->flushSession();

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('data-viewed-ad="'.$phone->id.'"', false);
    }

    public function test_history_keeps_fifteen_visits_for_a_guest_and_thirty_for_a_user(): void
    {
        $guestAds = $this->publishedAds(16, 'guest');

        foreach ($guestAds as $ad) {
            $this->get(route('ads.show', $ad))->assertOk();
        }

        $stored = session(ViewHistory::SESSION);
        $this->assertCount(ViewHistory::GUEST_LIMIT, $stored);
        $this->assertSame($guestAds->last()->id, $stored[0]);
        $this->assertNotContains($guestAds->first()->id, $stored);

        $user = User::query()->where('email', 'demo@obyavi.test')->firstOrFail();
        $userAds = $this->publishedAds(31, 'user');
        $this->actingAs($user);

        foreach ($userAds as $ad) {
            app(ViewHistory::class)->record(request(), $ad);
        }

        $kept = AdView::query()->where('user_id', $user->id)->pluck('ad_id')->map(fn ($id) => (int) $id)->all();
        $this->assertCount(ViewHistory::USER_LIMIT, $kept);
        $this->assertContains($userAds->last()->id, $kept);
        $this->assertNotContains($userAds->first()->id, $kept);
    }

    private function publishedAds(int $count, string $prefix): Collection
    {
        $sample = Ad::query()->published()->firstOrFail();

        return collect(range(1, $count))->map(function (int $number) use ($sample, $prefix) {
            return Ad::query()->create([
                'user_id' => $sample->user_id,
                'category_id' => $sample->category_id,
                'city_id' => $sample->city_id,
                'title' => 'Посещение '.$prefix.' '.$number,
                'slug' => $prefix.'-poseshtenie-'.$number,
                'description' => 'Обява',
                'price' => 10,
                'published_at' => now(),
            ]);
        });
    }
}
