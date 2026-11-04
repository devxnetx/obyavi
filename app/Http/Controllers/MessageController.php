<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\User;
use App\Services\Conversations;
use App\Support\ChatEmoji;
use App\Support\TimeAgo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MessageController extends Controller
{
    public function index(Request $request): View
    {
        return view('messages.index', $this->inboxData($request, true));
    }

    public function show(Request $request, Conversation $conversation, Conversations $conversations): View
    {
        $this->guard($request, $conversation);
        $conversation->load(['ad.images', 'buyer', 'seller']);
        $messages = $conversation->messages()->with(['attachments', 'user'])->orderBy('id')->get();
        $conversations->markRead($request->user(), $conversation, $messages->last()?->id);

        return view('messages.show', [
            ...$this->inboxData($request),
            'conversation' => $conversation,
            'messages' => $messages,
            'other' => $conversation->otherUser($request->user()),
            'seenLabel' => $conversations->seenLabel($request->user(), $conversation),
        ]);
    }

    /**
     * @return array{threads: LengthAwarePaginator<int, Conversation>, unread: array<int, int>, user: User}
     */
    private function inboxData(Request $request, bool $filterAd = false): array
    {
        $user = $request->user();
        $query = Conversation::query()
            ->where(fn ($inner) => $inner->where('buyer_id', $user->id)->orWhere('seller_id', $user->id))
            ->with(['ad.images', 'buyer', 'seller', 'latestMessage.attachments'])
            ->latest('last_message_at')
            ->latest('id');

        if ($filterAd && $request->filled('obiava')) {
            $query->whereHas('ad', fn ($ads) => $ads->where('slug', $request->string('obiava')->toString()));
        }

        $threads = $query->paginate(20)->withQueryString();

        if (! $filterAd) {
            $threads->withPath(route('messages.index'));
        }

        return [
            'threads' => $threads,
            'unread' => $this->unreadByConversation($user->id, $threads->getCollection()->modelKeys()),
            'user' => $user,
        ];
    }

    public function compose(Request $request, Ad $ad): RedirectResponse
    {
        abort_unless($ad->published_at, 404);

        if ($ad->user_id === $request->user()->id) {
            return redirect()->route('messages.index', ['obiava' => $ad->slug]);
        }

        if ($ad->sold_at) {
            return redirect()->route('ads.show', $ad)->with('status', Conversations::SOLD_PLACEHOLDER);
        }

        $existing = Conversation::query()
            ->where('ad_id', $ad->id)
            ->where('buyer_id', $request->user()->id)
            ->first();

        if ($existing) {
            return redirect()->route('messages.show', $existing);
        }

        return redirect()->route('ads.show', $ad)->with('open_chat', true);
    }

    public function start(Request $request, Ad $ad, Conversations $conversations): RedirectResponse
    {
        abort_unless($ad->published_at, 404);
        $data = $this->validateMessage($request);
        $body = isset($data['prompt']) ? Conversations::PROMPTS[$data['prompt']] : trim((string) ($data['body'] ?? ''));

        try {
            $conversation = $conversations->start($request->user(), $ad, $body, $data['attachments'] ?? []);
        } catch (ValidationException $exception) {
            return back()->with('open_chat', true)->withErrors($exception->errors())->withInput();
        }

        return redirect()->route('messages.show', $conversation);
    }

    public function store(Request $request, Conversation $conversation, Conversations $conversations): RedirectResponse|JsonResponse
    {
        $this->guard($request, $conversation);
        $data = $this->validateMessage($request, false);
        $message = $conversations->reply(
            $request->user(),
            $conversation,
            trim((string) ($data['body'] ?? '')),
            $data['attachments'] ?? [],
        );

        if (! $request->expectsJson()) {
            return redirect()->route('messages.show', $conversation);
        }

        $request->user()->touchPresence();
        $previous = Message::query()
            ->where('conversation_id', $conversation->id)
            ->where('id', '<', $message->id)
            ->orderByDesc('id')
            ->first();
        $lastDay = $previous?->created_at?->toDateString();

        return response()->json([
            'closed' => $conversation->isClosed(),
            'unread' => $conversations->unreadCount($request->user()),
            'presence' => $conversation->otherUser($request->user())->presenceLabel(),
            'seen' => $conversations->seenLabel($request->user(), $conversation),
            'message' => $this->messagePayload($message, $request->user()->id, $lastDay),
        ]);
    }

    public function poll(Request $request, Conversation $conversation, Conversations $conversations): JsonResponse
    {
        $this->guard($request, $conversation);
        $request->user()->touchPresence();
        $after = max(0, (int) $request->query('after', 0));
        $messages = $conversation->messages()
            ->with('attachments')
            ->where('id', '>', $after)
            ->orderBy('id')
            ->get();
        $latest = $conversation->messages()->max('id');
        $conversations->markRead($request->user(), $conversation, $latest ? (int) $latest : null);
        $previous = Message::query()
            ->where('conversation_id', $conversation->id)
            ->where('id', '<=', $after)
            ->orderByDesc('id')
            ->first();
        $lastDay = $previous?->created_at?->toDateString();
        $viewerId = $request->user()->id;

        return response()->json([
            'closed' => $conversation->isClosed(),
            'unread' => $conversations->unreadCount($request->user()),
            'presence' => $conversation->otherUser($request->user())->presenceLabel(),
            'seen' => $conversations->seenLabel($request->user(), $conversation),
            'messages' => $messages->map(function (Message $message) use (&$lastDay, $viewerId) {
                return $this->messagePayload($message, $viewerId, $lastDay);
            })->values(),
        ]);
    }

    public function attachment(Request $request, MessageAttachment $attachment): StreamedResponse
    {
        $attachment->load('message.conversation');
        $this->guard($request, $attachment->message->conversation);
        $name = str_replace(['"', "\r", "\n"], '', $attachment->name);

        return Storage::disk('local')->response($attachment->path, $name, [
            'Content-Type' => $attachment->mime,
            'Content-Disposition' => 'inline; filename="'.$name.'"',
        ]);
    }

    /**
     * @return array{prompt?: string, body?: string, attachments?: array<int, UploadedFile>}
     */
    private function validateMessage(Request $request, bool $prompts = true): array
    {
        $rules = [
            'body' => ['nullable', 'string', 'max:2000'],
            'attachments' => ['nullable', 'array', 'max:4'],
            'attachments.*' => [Conversations::fileRule()],
        ];

        if ($prompts) {
            $rules['prompt'] = ['nullable', Rule::in(array_keys(Conversations::PROMPTS))];
        }

        $validator = validator($request->all(), $rules, [
            'body.max' => 'Съобщението е до 2000 символа.',
            'attachments.max' => 'Можете да изпратите до 4 файла.',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                throw new ValidationException($validator);
            }

            $redirect = back()->withErrors($validator)->withInput();

            if ($prompts) {
                $redirect->with('open_chat', true);
            }

            throw new HttpResponseException($redirect);
        }

        return $validator->validated();
    }

    private function guard(Request $request, Conversation $conversation): void
    {
        abort_unless($conversation->includes($request->user()), 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function messagePayload(Message $message, int $viewerId, ?string &$lastDay): array
    {
        $dayKey = $message->created_at->toDateString();
        $row = [
            'id' => $message->id,
            'mine' => $message->user_id === $viewerId,
            'text' => ChatEmoji::plain($message->body),
            'attachments' => $message->attachments->map(fn (MessageAttachment $file) => [
                'url' => $file->url(),
                'kind' => $file->kind,
                'name' => $file->name,
            ])->values(),
        ];

        if ($dayKey !== $lastDay) {
            $row['day'] = TimeAgo::day($message->created_at);
            $row['dayKey'] = $dayKey;
            $lastDay = $dayKey;
        }

        return $row;
    }

    /**
     * @param  array<int, int|string>  $ids
     * @return array<int, int>
     */
    private function unreadByConversation(int $userId, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return Message::query()
            ->selectRaw('conversation_id, count(*) as aggregate')
            ->where('user_id', '!=', $userId)
            ->whereIn('conversation_id', $ids)
            ->whereRaw(
                'messages.id > coalesce((select last_read_message_id from conversation_participants where conversation_id = messages.conversation_id and user_id = ?), 0)',
                [$userId],
            )
            ->groupBy('conversation_id')
            ->pluck('aggregate', 'conversation_id')
            ->map(fn ($count) => (int) $count)
            ->all();
    }
}
