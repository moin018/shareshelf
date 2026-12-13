<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    /** Curated Bootstrap Icons an admin can pick from. */
    public const ICONS = [
        'bi-book' => 'Book',
        'bi-camera' => 'Camera',
        'bi-tools' => 'Tools',
        'bi-bicycle' => 'Bicycle',
        'bi-controller' => 'Game controller',
        'bi-music-note-beamed' => 'Music',
        'bi-cup-hot' => 'Kitchen',
        'bi-lightning-charge' => 'Electronics',
        'bi-projector' => 'Projector',
        'bi-balloon' => 'Party',
        'bi-backpack' => 'Backpack',
        'bi-laptop' => 'Laptop',
        'bi-house' => 'Home',
        'bi-brush' => 'Art',
        'bi-flower1' => 'Garden',
        'bi-box-seam' => 'General',
    ];

    protected $fillable = ['name', 'slug', 'icon', 'color'];

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }
}
