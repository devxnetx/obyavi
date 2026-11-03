<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class AdImage extends Model
{
    protected $fillable = [
        'ad_id',
        'path',
        'sort',
    ];

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }

    public function url(): string
    {
        if (str_starts_with($this->path, 'images/')) {
            return asset($this->path);
        }

        return Storage::disk('public')->url($this->path);
    }
}
