<?php

namespace App\Http\Resources\Concerns;

use Illuminate\Http\Request;

/**
 * Признак «друг»: является ли пользователь $userId другом того, чьим токеном выполнен запрос.
 * Список друзей загружается один раз на запрос (а не по запросу на каждую запись).
 */
trait ResolvesFriendship
{
    protected function isFriendOf(Request $request, ?int $userId): bool
    {
        $me = $request->user();
        if (! $me || ! $userId) {
            return false;
        }

        $ids = $request->attributes->get('api_friend_ids');
        if ($ids === null) {
            $ids = $me->friends()->pluck('users.id')->all();
            $request->attributes->set('api_friend_ids', $ids);
        }

        return in_array($userId, $ids, true);
    }
}
