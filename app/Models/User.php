<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar',
        'phone',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function ads(): HasMany
    {
        return $this->hasMany(Ad::class);
    }

    public function favorites(): BelongsToMany
    {
        return $this->belongsToMany(Ad::class, 'favorites')->withTimestamps();
    }

    public function phoneDigits(): string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->phone) ?? '';

        if (str_starts_with($digits, '359') && strlen($digits) >= 11) {
            $digits = '0'.substr($digits, 3);
        }

        return $digits;
    }

    public function phoneDisplay(): ?string
    {
        $digits = $this->phoneDigits();

        if (strlen($digits) === 10) {
            return substr($digits, 0, 4).' '.substr($digits, 4, 3).' '.substr($digits, 7);
        }

        return $digits !== '' ? $digits : null;
    }

    public function phoneTel(): ?string
    {
        $digits = $this->phoneDigits();

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '359'.substr($digits, 1);
        }

        return '+'.$digits;
    }
}
