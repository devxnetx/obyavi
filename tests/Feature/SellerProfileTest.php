<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\Category;
use App\Models\City;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SellerProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_demo_seller_profile_lists_contacts_and_ads(): void
    {
        $seller = User::query()->where('email', 'demo@obyavi.test')->firstOrFail();
        $count = Ad::query()->published()->where('user_id', $seller->id)->count();

        $this->get(route('sellers.show', $seller))
            ->assertOk()
            ->assertSee('data-seller-profile', false)
            ->assertSee('data-seller-about', false)
            ->assertSee('data-verified', false)
            ->assertSee('Проверен продавач')
            ->assertSee('За нас')
            ->assertSee($seller->about)
            ->assertSee('бул. Витоша №1, София')
            ->assertSee('demo@obyavi.test')
            ->assertSee('example.com')
            ->assertSee('В obyavi от 2024')
            ->assertSee($count.' обяви', false)
            ->assertSee('BMW 320d, 2016, автоматик')
            ->assertSee('data-seller-list', false)
            ->assertSee('data-ad-row', false)
            ->assertSee('images/sellers/demo-cover.svg', false);

        $this->get(route('ads.show', Ad::query()->where('title', 'BMW 320d, 2016, автоматик')->firstOrFail()))
            ->assertOk()
            ->assertSee('data-seller-link', false)
            ->assertDontSee('Виж профила')
            ->assertSee(route('sellers.show', $seller), false);
    }

    public function test_seller_ads_can_be_filtered_sorted_and_shown_as_cards(): void
    {
        $seller = User::query()->where('email', 'demo@obyavi.test')->firstOrFail();
        $cars = Category::query()->where('slug', 'leki-avtomobili')->firstOrFail();
        $iphone = Ad::query()->where('title', 'iPhone 13, 128 GB')->firstOrFail();

        $this->get(route('sellers.show', $seller).'?category='.$cars->id)
            ->assertOk()
            ->assertSee('BMW 320d, 2016, автоматик')
            ->assertDontSee('iPhone 13, 128 GB');

        $this->get(route('sellers.show', $seller).'?ad='.$iphone->id)
            ->assertOk()
            ->assertSee('iPhone 13, 128 GB')
            ->assertDontSee('BMW 320d, 2016, автоматик');

        $sorted = $this->get(route('sellers.show', $seller).'?sort=price_asc');
        $sorted->assertOk();
        $html = $sorted->getContent();
        $this->assertLessThan(strpos($html, 'BMW 320d, 2016, автоматик'), strpos($html, 'Ъглов диван, три места'));

        $this->get(route('sellers.show', $seller).'?view=grid')
            ->assertOk()
            ->assertSee('data-seller-grid', false)
            ->assertDontSee('data-ad-row', false);

        $this->get(route('sellers.show', $seller).'?sort=year_desc&view=list')
            ->assertOk()
            ->assertSee('data-seller-list', false);

        $this->get('/prodavach/missing')->assertNotFound();
    }

    public function test_a_user_can_publish_a_seller_profile(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'name' => 'Нов продавач',
            'is_verified' => false,
        ]);
        $plovdiv = City::query()->where('slug', 'plovdiv')->firstOrFail();

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Нов продавач',
                'slug' => 'Nov-Prodavach',
                'phone' => '0888 000 111',
                'about' => 'Кратко описание на продавача.',
                'website' => 'https://example.com/shop',
                'address' => 'ул. Тест 2',
                'city_id' => $plovdiv->id,
                'is_verified' => 1,
                'logo' => UploadedFile::fake()->image('logo.jpg'),
                'cover' => UploadedFile::fake()->image('cover.jpg', 1200, 400),
            ])
            ->assertRedirect(route('sellers.show', 'nov-prodavach'));

        $user->refresh();
        $this->assertSame('nov-prodavach', $user->slug);
        $this->assertSame('0888000111', $user->phone);
        $this->assertFalse($user->is_verified);
        $this->assertNotNull($user->avatar);
        Storage::disk('public')->assertExists($user->avatar);
        Storage::disk('public')->assertExists($user->cover);

        $this->get(route('sellers.show', $user))
            ->assertOk()
            ->assertSee('Кратко описание на продавача.')
            ->assertSee('ул. Тест 2, Пловдив')
            ->assertSee('example.com')
            ->assertDontSee('Проверен продавач');
    }

    public function test_profile_edit_requires_a_valid_slug_and_login(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));

        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'name' => 'Без адрес',
                'slug' => 'Лош адрес',
                'phone' => '123',
                'website' => 'example.com',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors(['slug', 'phone', 'website']);
    }
}
