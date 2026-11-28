<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // is_admin намеренно НЕ в $fillable: флаг ставится только вручную (tinker, сидер)
    protected $fillable = ['name', 'username', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_admin'          => 'boolean',
        ];
    }

    /** Объекты (фильмы) пользователя */
    public function films(): HasMany
    {
        return $this->hasMany(Film::class);
    }

    /** Комментарии пользователя */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** Друзья: users <-> users через таблицу friendships (M-N) */
    public function friends(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'friendships', 'user_id', 'friend_id')->withTimestamps();
    }

    public function isFriendWith(User $other): bool
    {
        return $this->friends()->where('users.id', $other->id)->exists();
    }
}
