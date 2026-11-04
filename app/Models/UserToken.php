<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class UserToken extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'token_hash',
        'last_used_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function issue(User $user, string $name = 'mobile'): string
    {
        $plain = 'ot_'.Str::random(48);

        static::query()->create([
            'user_id' => $user->id,
            'name' => $name,
            'token_hash' => hash('sha256', $plain),
        ]);

        return $plain;
    }

    public static function findPlain(string $plain): ?self
    {
        if (! str_starts_with($plain, 'ot_')) {
            return null;
        }

        return static::query()
            ->with('user')
            ->where('token_hash', hash('sha256', $plain))
            ->first();
    }
}
