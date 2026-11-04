<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\Conversation;
use App\Models\MessageAttachment;
use App\Models\User;
use App\Support\ChatEmoji;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_a_buyer_starts_a_chat_about_an_ad_and_the_seller_sees_it_unread(): void
    {
        $seller = User::query()->where('email', 'demo@obyavi.test')->firstOrFail();
        $buyer = User::factory()->create(['name' => 'Купувач']);
        $ad = Ad::query()->where('title', 'BMW 320d, 2016, автоматик')->firstOrFail();

        $this->get(route('ads.show', $ad))
            ->assertOk()
            ->assertSee(route('messages.compose', $ad), false)
            ->assertDontSee('data-messages-link', false);

        $this->get(route('messages.compose', $ad))->assertRedirect(route('login'));

        $this->actingAs($buyer)->get(route('ads.show', $ad))
            ->assertOk()
            ->assertSee('Изпрати съобщение')
            ->assertSee('data-chat-anchor', false)
            ->assertSee('bottom-full', false)
            ->assertDontSee('<dialog data-chat-start', false)
            ->assertSee('Интересувам се от тази обява.')
            ->assertSee('Още ли е налична?')
            ->assertSee('Каква е последната цена?')
            ->assertSee('Започни сам');

        $this->actingAs($buyer)->post(route('messages.start', $ad), [
            'prompt' => 'interest',
        ])->assertRedirect();

        $conversation = Conversation::query()->firstOrFail();
        $this->assertSame($buyer->id, $conversation->buyer_id);
        $this->assertSame($seller->id, $conversation->seller_id);
        $this->assertSame($ad->id, $conversation->ad_id);

        $sentAt = $conversation->messages()->firstOrFail()->created_at;

        $this->actingAs($buyer)->get(route('messages.index'))
            ->assertOk()
            ->assertSee('h-dvh', false)
            ->assertSee('data-chat-list', false)
            ->assertSee('data-chat-pane', false)
            ->assertSee('text-[10px]', false)
            ->assertSee('data-chat-sent', false)
            ->assertSee('сега')
            ->assertDontSee('>Съобщения<', false)
            ->assertDontSee('Вашите съобщения')
            ->assertDontSee('<footer', false)
            ->assertDontSee('aria-label="Профил"', false);

        $this->actingAs($buyer)->get(route('messages.show', $conversation))
            ->assertOk()
            ->assertSee('Интересувам се от тази обява.')
            ->assertSee('data-chat-log', false)
            ->assertSee('data-chat-day', false)
            ->assertSee('data-chat-presence', false)
            ->assertSee('data-chat-seen', false)
            ->assertSee('Днес '.$sentAt->format('H:i'), false)
            ->assertDontSee('data-chat-ago', false)
            ->assertDontSee('Видяно')
            ->assertDontSee($sentAt->format('d.m H:i'), false)
            ->assertSee('data-chat-screen', false)
            ->assertSee('data-open', false)
            ->assertSee('h-dvh', false)
            ->assertDontSee('<footer', false)
            ->assertDontSee('aria-label="Профил"', false)
            ->assertDontSee('max-h-[32rem]', false);

        $this->actingAs($buyer)->getJson(route('messages.poll', ['conversation' => $conversation, 'after' => 0]))
            ->assertOk()
            ->assertJsonPath('messages.0.day', 'Днес '.$sentAt->format('H:i'))
            ->assertJsonMissingPath('messages.0.ago')
            ->assertJsonPath('seen', null)
            ->assertJsonMissingPath('messages.0.time');

        $sellerHome = $this->actingAs($seller)->get('/')->assertOk()->getContent();
        $this->assertLessThan(strpos($sellerHome, 'data-messages-link'), strpos($sellerHome, 'data-account-menu'));
        $this->assertLessThan(strpos($sellerHome, 'data-open-drawer="compare"'), strpos($sellerHome, 'data-messages-link'));
        $this->assertMatchesRegularExpression('/data-unread-count(?![^>]*\bhidden\b)[^>]*>\s*1\s*</', $sellerHome);

        $this->actingAs($seller)->get(route('messages.show', $conversation))->assertOk()->assertSee('Купувач');
        $this->actingAs($buyer)->get(route('messages.show', $conversation))
            ->assertOk()
            ->assertSee('Видяно сега');
        $afterRead = $this->actingAs($seller)->get('/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/data-unread-count[^>]*\bhidden\b/', $afterRead);

        $this->actingAs($buyer)->postJson(route('messages.store', $conversation), [
            'body' => 'На линия съм.',
        ])->assertOk()
            ->assertJsonPath('message.text', 'На линия съм.')
            ->assertJsonPath('message.mine', true)
            ->assertJsonMissingPath('message.ago');

        $this->actingAs($buyer)->get(route('ads.show', $ad))
            ->assertOk()
            ->assertSee('Продължи разговора')
            ->assertDontSee('>Изпрати съобщение<', false);
    }

    public function test_messages_keep_photos_video_and_turn_shortcodes_into_emoji(): void
    {
        Storage::fake('local');
        $seller = User::query()->where('email', 'demo@obyavi.test')->firstOrFail();
        $buyer = User::factory()->create();
        $ad = Ad::query()->where('title', 'iPhone 13, 128 GB')->firstOrFail();

        $this->assertSame('Здравей 😃', ChatEmoji::plain('Здравей :D'));
        $this->assertSame('HD', ChatEmoji::plain('HD'));
        $this->assertStringContainsString('&lt;script&gt;', ChatEmoji::html('<script>alert(1)</script> :D')->toHtml());

        $this->actingAs($buyer)->post(route('messages.start', $ad), [
            'body' => 'HD :D <script>alert(1)</script>',
            'attachments' => [
                UploadedFile::fake()->image('chat.jpg'),
                UploadedFile::fake()->create('clip.mp4', 120, 'video/mp4'),
            ],
        ])->assertRedirect();

        $conversation = Conversation::query()->where('ad_id', $ad->id)->firstOrFail();
        $page = $this->actingAs($buyer)->get(route('messages.show', $conversation));
        $page->assertOk()
            ->assertSee('HD 😃', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('<img', false)
            ->assertSee('<video', false);

        $photo = MessageAttachment::query()->where('kind', 'image')->firstOrFail();
        $video = MessageAttachment::query()->where('kind', 'video')->firstOrFail();

        $this->actingAs($buyer)->get(route('messages.attachment', $photo))->assertOk();
        $this->actingAs($seller)->get(route('messages.attachment', $video))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('messages.attachment', $photo))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('messages.show', $conversation))->assertForbidden();
    }

    public function test_marking_an_ad_sold_from_the_profile_locks_every_chat_about_it(): void
    {
        $seller = User::query()->where('email', 'demo@obyavi.test')->firstOrFail();
        $buyer = User::factory()->create();
        $other = User::factory()->create();
        $ad = Ad::query()->where('title', 'BMW 320d, 2016, автоматик')->firstOrFail();

        $this->actingAs($seller)->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('Моите обяви');

        $this->actingAs($seller)->get(route('profile.ads'))
            ->assertOk()
            ->assertSee('Моите обяви')
            ->assertSee('Обяви', false)
            ->assertSee($ad->title)
            ->assertSee('Маркирай като продадена');

        $this->actingAs($buyer)->post(route('messages.start', $ad), [
            'body' => 'Пиша си сам.',
        ])->assertRedirect();

        $conversation = Conversation::query()->where('buyer_id', $buyer->id)->firstOrFail();

        $this->actingAs($other)->post(route('ads.sold', $ad))->assertForbidden();
        $this->actingAs($seller)->post(route('messages.start', $ad), ['prompt' => 'interest'])->assertForbidden();

        $this->actingAs($seller)->from(route('profile.ads'))->post(route('ads.sold', $ad))
            ->assertRedirect(route('profile.ads'));

        $this->assertNotNull($ad->fresh()->sold_at);
        $this->assertNotNull($conversation->fresh()->closed_at);

        $this->actingAs($buyer)->get(route('messages.show', $conversation))
            ->assertOk()
            ->assertSee('Обявата вече е продадена.')
            ->assertSee('disabled', false);

        $this->actingAs($buyer)->post(route('messages.store', $conversation), [
            'body' => 'Още тук ли е?',
        ])->assertSessionHasErrors('body');

        $this->actingAs($other)->from(route('ads.show', $ad))->post(route('messages.start', $ad), [
            'prompt' => 'available',
        ])->assertRedirect(route('ads.show', $ad))->assertSessionHasErrors('body');

        $this->assertSame(1, Conversation::query()->count());

        $this->actingAs($buyer)->get(route('ads.show', $ad))
            ->assertOk()
            ->assertSee('Обявата е продадена.')
            ->assertSee('>Продадена<', false);
    }
}
