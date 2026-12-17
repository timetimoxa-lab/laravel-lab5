<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

class User extends Authenticatable implements OAuthenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /** Единственный фиксированный администратор системы */
    public const FIXED_ADMIN_USERNAME = 'admin';

    /** Чёрный список зарезервированных слов для регистрации и смены имени */
    public const RESERVED_BLACKLIST = [
        'admin',
        'админ',
        'moderator',
        'модератор',
        'root',
        'superuser',
        'support',
        'system',
    ];

    // is_admin намеренно НЕ в $fillable: права не могут быть переданы из формы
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

    /**
     * Жёсткая фиксация единственного администратора на уровне модели Eloquent.
     * Нельзя создать второго админа, выдать is_admin другому пользователю,
     * переименовать, разжаловать или удалить фиксированного администратора.
     */
    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            $wantsAdmin = (bool) $user->is_admin;
            $wasAdmin = $user->exists && (bool) $user->getOriginal('is_admin');

            if ($wantsAdmin) {
                if (mb_strtolower((string) $user->username, 'UTF-8') !== self::FIXED_ADMIN_USERNAME) {
                    throw new DomainException(
                        'Администратор в системе фиксированный и может быть только один (@' . self::FIXED_ADMIN_USERNAME . ').'
                    );
                }

                $otherAdminExists = self::query()
                    ->where('is_admin', true)
                    ->when($user->exists, fn ($q) => $q->where('id', '!=', $user->id))
                    ->exists();

                if ($otherAdminExists) {
                    throw new DomainException(
                        'В системе уже существует единственный администратор. Создать второго администратора невозможно.'
                    );
                }
            }

            if ($wasAdmin) {
                if (! $wantsAdmin) {
                    throw new DomainException('Нельзя снять права с единственного фиксированного администратора.');
                }

                if ($user->isDirty('username') && mb_strtolower((string) $user->username, 'UTF-8') !== self::FIXED_ADMIN_USERNAME) {
                    throw new DomainException('Нельзя изменить username фиксированного администратора.');
                }
            }
        });

        static::deleting(function (User $user): void {
            if ($user->is_admin) {
                throw new DomainException('Нельзя удалить единственного фиксированного администратора.');
            }
        });
    }

    /** Проверка, является ли пользователь тем самым единственным фиксированным админом */
    public function isFixedAdmin(): bool
    {
        return (bool) $this->is_admin
            && mb_strtolower((string) $this->username, 'UTF-8') === self::FIXED_ADMIN_USERNAME;
    }

    /** Проверка строки на наличие запрещённых слов (включая admin1, adm1n, super_admin, Админ123) */
    public static function containsReservedWord(?string $value): bool
    {
        $raw = mb_strtolower(trim((string) $value), 'UTF-8');
        if ($raw === '') {
            return false;
        }

        $clean = preg_replace('/[\s_\-\.]+/u', '', $raw) ?? '';
        $deLeet = strtr($clean, [
            '0' => 'o',
            '1' => 'i',
            '3' => 'e',
            '4' => 'a',
            '@' => 'a',
        ]);

        foreach (self::RESERVED_BLACKLIST as $word) {
            if (str_contains($clean, $word) || str_contains($deLeet, $word)) {
                return true;
            }
        }

        return false;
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

    /** Комментарии, которые лайкнул пользователь (M-N) */
    public function likedComments(): BelongsToMany
    {
        return $this->belongsToMany(Comment::class, 'comment_likes')->withTimestamps();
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
