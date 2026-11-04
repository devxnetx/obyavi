<?php

namespace App\Models;

use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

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
        'sold_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'sold_at' => 'datetime',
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

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function isSold(): bool
    {
        return $this->sold_at !== null;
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

    public static function cleanDescription(string $value): string
    {
        $value = trim($value);

        if ($value === '' || ! str_contains($value, '<')) {
            return $value;
        }

        return self::sanitizeHtml($value);
    }

    public static function plainText(string $value): string
    {
        $withBreaks = preg_replace('/<\s*br\s*\/?\s*>/i', "\n", $value) ?? $value;
        $withBreaks = preg_replace('/<\/(p|div|li|h[1-6])>/i', "\n", $withBreaks) ?? $withBreaks;
        $text = html_entity_decode(strip_tags($withBreaks), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\u{00A0}", ' ', $text);
        $text = preg_replace("/[ \t]+\n/", "\n", $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    public function descriptionHtml(): HtmlString
    {
        $value = (string) $this->description;

        if (! str_contains($value, '<')) {
            return new HtmlString(nl2br(e($value), false));
        }

        return new HtmlString(self::sanitizeHtml($value));
    }

    public function plainDescription(): string
    {
        return self::plainText((string) $this->description);
    }

    public static function sanitizeHtml(string $html): string
    {
        $document = new DOMDocument;
        $errors = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"><body>'.$html.'</body>', LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($errors);

        $body = $document->getElementsByTagName('body')->item(0);

        if (! $body instanceof DOMElement) {
            return '';
        }

        self::scrubHtml($body);
        $clean = '';

        foreach ($body->childNodes as $child) {
            $clean .= $document->saveHTML($child);
        }

        return trim($clean);
    }

    private static function scrubHtml(DOMNode $node): void
    {
        $allowed = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'a'];
        $dropped = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math'];

        for ($index = $node->childNodes->length - 1; $index >= 0; $index--) {
            $child = $node->childNodes->item($index);

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, $dropped, true)) {
                $node->removeChild($child);

                continue;
            }

            if ($tag === 'div' || preg_match('/^h[1-6]$/', $tag) === 1) {
                self::scrubHtml($child);
                $paragraph = $child->ownerDocument->createElement('p');

                while ($child->firstChild) {
                    $paragraph->appendChild($child->firstChild);
                }

                $node->replaceChild($paragraph, $child);

                continue;
            }

            if (! in_array($tag, $allowed, true)) {
                self::scrubHtml($child);

                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }

                $node->removeChild($child);

                continue;
            }

            $href = $tag === 'a' ? $child->getAttribute('href') : '';

            while ($child->attributes->length > 0) {
                $child->removeAttribute($child->attributes->item(0)->name);
            }

            if ($tag === 'a') {
                if (! preg_match('/^(https?:|mailto:)/i', $href)) {
                    self::scrubHtml($child);

                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }

                    $node->removeChild($child);

                    continue;
                }

                $child->setAttribute('href', $href);
                $child->setAttribute('rel', 'noopener noreferrer');
            }

            self::scrubHtml($child);
        }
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

    public function scopeSortedBy(Builder $query, string $sort): Builder
    {
        $number = '(select value_number from ad_attribute_values where ad_id = ads.id and attribute_id in (select id from attributes where key = ?) limit 1)';

        return match ($sort) {
            'price_asc' => $query->orderByRaw('price is null')->orderBy('price')->latest('published_at'),
            'price_desc' => $query->orderByRaw('price is null')->orderByDesc('price')->latest('published_at'),
            'year_desc' => $query->orderByRaw($number.' is null', ['year'])->orderByRaw($number.' desc', ['year'])->latest('published_at'),
            'mileage_asc' => $query->orderByRaw($number.' is null', ['mileage'])->orderByRaw($number.' asc', ['mileage'])->latest('published_at'),
            default => $query->latest('published_at'),
        };
    }
}
