<?php

namespace App\Services;

use App\Models\Ad;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use App\Models\User;
use App\Support\TimeAgo;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Conversations
{
    public const SOLD_PLACEHOLDER = 'Обявата вече е продадена.';

    /**
     * @var array<string, string>
     */
    public const PROMPTS = [
        'interest' => 'Интересувам се от тази обява.',
        'available' => 'Още ли е налична?',
        'price' => 'Каква е последната цена?',
    ];

    public function unreadCount(User $user): int
    {
        return Message::query()
            ->where('user_id', '!=', $user->id)
            ->whereHas('conversation', function ($query) use ($user) {
                $query->where('buyer_id', $user->id)->orWhere('seller_id', $user->id);
            })
            ->whereRaw(
                'messages.id > coalesce((select last_read_message_id from conversation_participants where conversation_id = messages.conversation_id and user_id = ?), 0)',
                [$user->id],
            )
            ->count();
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function start(User $buyer, Ad $ad, string $body, array $files = []): Conversation
    {
        abort_unless($ad->published_at, 404);
        abort_if($ad->user_id === $buyer->id, 403);

        if ($ad->sold_at) {
            throw ValidationException::withMessages([
                'body' => self::SOLD_PLACEHOLDER,
            ]);
        }

        return DB::transaction(function () use ($buyer, $ad, $body, $files) {
            $conversation = Conversation::query()->firstOrCreate(
                ['ad_id' => $ad->id, 'buyer_id' => $buyer->id],
                ['seller_id' => $ad->user_id],
            );

            if ($conversation->wasRecentlyCreated) {
                $conversation->participants()->createMany([
                    ['user_id' => $buyer->id],
                    ['user_id' => $ad->user_id],
                ]);
            }

            $this->write($buyer, $conversation, $body, $files);

            return $conversation;
        });
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function reply(User $user, Conversation $conversation, string $body, array $files = []): Message
    {
        abort_unless($conversation->includes($user), 403);

        return DB::transaction(function () use ($user, $conversation, $body, $files) {
            return $this->write($user, $conversation, $body, $files);
        });
    }

    public function markSold(User $user, Ad $ad): void
    {
        abort_unless($ad->published_at, 404);
        abort_unless($ad->user_id === $user->id, 403);

        if ($ad->sold_at) {
            return;
        }

        DB::transaction(function () use ($ad) {
            $ad->update(['sold_at' => now()]);
            Conversation::query()
                ->where('ad_id', $ad->id)
                ->whereNull('closed_at')
                ->update(['closed_at' => now()]);
        });
    }

    public function markRead(User $user, Conversation $conversation, ?int $messageId): void
    {
        if (! $messageId || ! $conversation->includes($user)) {
            return;
        }

        $participant = ConversationParticipant::query()->firstOrCreate(
            ['conversation_id' => $conversation->id, 'user_id' => $user->id],
        );

        $already = (int) $participant->last_read_message_id;

        if ($messageId > $already) {
            $participant->update([
                'last_read_message_id' => $messageId,
                'last_read_at' => now(),
            ]);
        }
    }

    public function seenLabel(User $viewer, Conversation $conversation): ?string
    {
        $otherId = (int) $conversation->buyer_id === (int) $viewer->id
            ? (int) $conversation->seller_id
            : (int) $conversation->buyer_id;
        $last = Message::query()
            ->where('conversation_id', $conversation->id)
            ->orderByDesc('id')
            ->first();

        if (! $last || (int) $last->user_id !== (int) $viewer->id) {
            return null;
        }

        $read = ConversationParticipant::query()
            ->where('conversation_id', $conversation->id)
            ->where('user_id', $otherId)
            ->first();

        if (! $read || ! $read->last_read_at || (int) $read->last_read_message_id < (int) $last->id) {
            return null;
        }

        if ($read->last_read_at->lt($last->created_at)) {
            return null;
        }

        return 'Видяно '.TimeAgo::short($read->last_read_at);
    }

    public static function fileRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! $value instanceof UploadedFile) {
                $fail('Качете снимка или видео.');

                return;
            }

            $extension = strtolower($value->getClientOriginalExtension());
            $mime = strtolower((string) ($value->getMimeType() ?: $value->getClientMimeType()));
            $image = in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)
                && str_starts_with($mime, 'image/')
                && $mime !== 'image/svg+xml';
            $video = in_array($extension, ['mp4', 'webm', 'mov'], true)
                && (str_starts_with($mime, 'video/') || $mime === 'application/octet-stream');

            if ($image && $value->getSize() > 5 * 1024 * 1024) {
                $fail('Всяка снимка трябва да е до 5 MB.');

                return;
            }

            if ($video && $value->getSize() > 30 * 1024 * 1024) {
                $fail('Всяко видео трябва да е до 30 MB.');

                return;
            }

            if (! $image && ! $video) {
                $fail('Качете снимка или видео.');
            }
        };
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    private function write(User $user, Conversation $conversation, string $body, array $files): Message
    {
        $conversation->loadMissing('ad');
        $body = trim($body);

        if ($conversation->isClosed()) {
            throw ValidationException::withMessages([
                'body' => self::SOLD_PLACEHOLDER,
            ]);
        }

        if ($body === '' && $files === []) {
            throw ValidationException::withMessages([
                'body' => 'Напишете съобщение или прикачете файл.',
            ]);
        }

        $message = $conversation->messages()->create([
            'user_id' => $user->id,
            'body' => $body !== '' ? $body : null,
        ]);

        foreach (array_values($files) as $file) {
            $message->attachments()->create($this->storeFile($conversation, $file));
        }

        $conversation->update(['last_message_at' => $message->created_at]);
        $this->markRead($user, $conversation, $message->id);

        return $message->load('attachments');
    }

    /**
     * @return array{path: string, kind: string, mime: string, name: string}
     */
    private function storeFile(Conversation $conversation, UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $mime = strtolower((string) ($file->getMimeType() ?: $file->getClientMimeType()));
        $image = str_starts_with($mime, 'image/') && $mime !== 'image/svg+xml';
        $name = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $name = trim(mb_substr($name, 0, 120));

        if ($name === '' || $name === '.' || $name === '..') {
            $name = ($image ? 'snimka' : 'video').'.'.$extension;
        }

        if (! $image) {
            $mime = match ($extension) {
                'webm' => 'video/webm',
                'mov' => 'video/quicktime',
                default => str_starts_with($mime, 'video/') ? $mime : 'video/mp4',
            };
        }

        return [
            'path' => $file->store('messages/'.$conversation->id, 'local'),
            'kind' => $image ? 'image' : 'video',
            'mime' => $mime,
            'name' => $name,
        ];
    }
}
