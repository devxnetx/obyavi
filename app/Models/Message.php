<?php

namespace App\Models;

use App\Support\ChatEmoji;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class Message extends Model
{
    protected $fillable = [
        'conversation_id',
        'user_id',
        'body',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MessageAttachment::class);
    }

    public function bodyHtml(): HtmlString
    {
        return ChatEmoji::html($this->body);
    }

    public function preview(): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', ChatEmoji::plain($this->body)) ?? '');

        if ($text !== '') {
            return Str::limit($text, 80);
        }

        $kind = $this->attachments->first()?->kind;

        return match ($kind) {
            'video' => 'Видео',
            'image' => 'Снимка',
            default => '',
        };
    }
}
