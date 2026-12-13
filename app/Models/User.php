<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_USER = 'user';
    public const ROLE_ADMIN = 'admin';

    private const AVATAR_COLORS = ['#0F5B4D', '#B45309', '#1D4ED8', '#9D174D', '#6D28D9', '#0E7490', '#B91C1C', '#4D7C0F'];

    /** role and is_suspended are deliberately NOT mass assignable. */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'neighbourhood',
        'bio',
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
            'is_suspended' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    /** Requests this user has made to borrow other people's items. */
    public function borrowings(): HasMany
    {
        return $this->hasMany(BorrowingRequest::class, 'borrower_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];

        return collect($parts)
            ->filter()
            ->take(2)
            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
            ->implode('');
    }

    public function getAvatarColorAttribute(): string
    {
        return self::AVATAR_COLORS[((int) $this->id) % count(self::AVATAR_COLORS)];
    }
}
