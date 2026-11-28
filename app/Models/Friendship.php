<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Связь «user_id добавил в друзья friend_id».
 * Событие «обоюдной дружбы»: при создании связи A -> B автоматически
 * создаётся обратная B -> A, а при удалении удаляются обе.
 */
class Friendship extends Model
{
    protected $fillable = ['user_id', 'friend_id'];

    protected static function booted(): void
    {
        static::created(function (Friendship $friendship) {
            // firstOrCreate не создаст дубль, поэтому обратное событие created
            // не зациклится: связь A -> B к этому моменту уже есть
            static::firstOrCreate([
                'user_id'   => $friendship->friend_id,
                'friend_id' => $friendship->user_id,
            ]);
        });

        static::deleted(function (Friendship $friendship) {
            // массовое удаление не вызывает события модели -> рекурсии нет
            static::where('user_id', $friendship->friend_id)
                ->where('friend_id', $friendship->user_id)
                ->delete();
        });
    }
}
