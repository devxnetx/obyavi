<?php

namespace App\Models;

use App\Support\TimeAgo;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'slug',
        'email',
        'password',
        'avatar',
        'phone',
        'about',
        'website',
        'address',
        'city_id',
        'cover',
        'is_verified',
        'verified_at',
        'member_since_year',
        'subscribe_price_digest',
        'subscribe_new_listings_digest',
        'subscribe_news',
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
            'verified_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'is_verified' => 'boolean',
            'subscribe_price_digest' => 'boolean',
            'subscribe_new_listings_digest' => 'boolean',
            'subscribe_news' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function searchHistories(): HasMany
    {
        return $this->hasMany(SearchHistory::class);
    }

    public function apiKeys(): HasMany
    {
        return $this->hasMany(UserApiKey::class);
    }

    public function ads(): HasMany
    {
        return $this->hasMany(Ad::class);
    }

    public function favorites(): BelongsToMany
    {
        return $this->belongsToMany(Ad::class, 'favorites')->withTimestamps();
    }

    public function viewedAds(): BelongsToMany
    {
        return $this->belongsToMany(Ad::class, 'ad_views')->withPivot('viewed_at');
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

    public function coverUrl(): ?string
    {
        return $this->assetUrl($this->cover);
    }

    public function logoUrl(): ?string
    {
        return $this->assetUrl($this->avatar);
    }

    public function presenceLabel(): ?string
    {
        return TimeAgo::presence($this->last_seen_at);
    }

    public function touchPresence(): void
    {
        if ($this->last_seen_at && $this->last_seen_at->greaterThan(now()->subMinute())) {
            return;
        }

        $this->timestamps = false;
        $this->forceFill(['last_seen_at' => now()])->saveQuietly();
    }

    public function locationLabel(): ?string
    {
        $this->loadMissing('city');

        $parts = array_filter([$this->address, $this->city?->name]);

        return $parts === [] ? null : implode(', ', $parts);
    }

    public function websiteLabel(): ?string
    {
        if (! filled($this->website)) {
            return null;
        }

        $host = parse_url($this->website, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return $this->website;
        }

        return preg_replace('/^www\./', '', $host) ?: $host;
    }

    public function memberSinceYear(): int
    {
        return $this->member_since_year ?? (int) $this->created_at->year;
    }

    private function assetUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, 'images/')) {
            return asset($path);
        }

        return Storage::disk('public')->url($path);
    }
}
