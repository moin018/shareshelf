<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Item extends Model
{
    use HasFactory;

    public const CONDITIONS = [
        'new' => 'Brand new',
        'like_new' => 'Like new',
        'good' => 'Good',
        'fair' => 'Fair',
    ];

    protected $fillable = [
        'category_id',
        'title',
        'description',
        'item_condition',
        'photo_path',
        'is_available',
        'is_hidden',
    ];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'is_hidden' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Remove the uploaded photo from disk whenever the item is deleted.
        static::deleting(function (Item $item) {
            if ($item->photo_path) {
                Storage::disk('public')->delete($item->photo_path);
            }
        });
    }

    /* ---------------------------------------------------------------- relations */

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(BorrowingRequest::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    /** The loan that is currently out (picked up, not yet returned). */
    public function activeLoan(): HasOne
    {
        return $this->hasOne(BorrowingRequest::class)->where('status', 'active');
    }

    /* ------------------------------------------------------------------ scopes */

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_hidden', false);
    }

    /** Search by title, description or category name. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $w) use ($term) {
            $w->where('title', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")
                ->orWhereHas('category', fn (Builder $c) => $c->where('name', 'like', "%{$term}%"));
        });
    }

    /* --------------------------------------------------------------- accessors */

    protected function photoUrl(): Attribute
    {
        return Attribute::get(
            fn () => $this->photo_path ? asset('storage/'.$this->photo_path) : null
        );
    }

    protected function conditionLabel(): Attribute
    {
        return Attribute::get(
            fn () => self::CONDITIONS[$this->item_condition] ?? ucfirst((string) $this->item_condition)
        );
    }

    public function isBorrowable(): bool
    {
        return $this->is_available && ! $this->is_hidden;
    }
}
