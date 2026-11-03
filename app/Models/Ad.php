<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Ad extends Model
{
    protected $fillable = [
        'user_id',
        'category_id',
        'city_id',
        'title',
        'slug',
        'description',
        'price',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'views_count' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function values(): HasMany
    {
        return $this->hasMany(AdAttributeValue::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(AdImage::class)->orderBy('sort');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(AdReport::class);
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at');
    }

    public function scopeWithFavorite(Builder $query): Builder
    {
        if (! auth()->check()) {
            return $query;
        }

        return $query->withExists([
            'favoritedBy as favorited' => fn (Builder $favorites) => $favorites->whereKey(auth()->id()),
        ]);
    }

    public function scopeWithCard(Builder $query): Builder
    {
        return $query->withFavorite()->with([
            'city',
            'category.parent',
            'images',
            'values.attribute',
            'values.option',
        ]);
    }

    public function priceLabel(): string
    {
        if ($this->price === null) {
            return 'По договаряне';
        }

        return number_format($this->price, 0, ',', ' ').' €';
    }

    public function cardFacts(): Collection
    {
        return $this->values
            ->filter(fn (AdAttributeValue $value) => $value->attribute?->show_on_card)
            ->sortBy(fn (AdAttributeValue $value) => $value->attribute->sort)
            ->values();
    }

    public function pageFacts(): Collection
    {
        return $this->values
            ->filter(fn (AdAttributeValue $value) => $value->attribute?->show_on_page)
            ->sortBy(fn (AdAttributeValue $value) => $value->attribute->sort)
            ->values();
    }
}
