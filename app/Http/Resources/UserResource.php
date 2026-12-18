<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\ResolvesFriendship;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    use ResolvesFriendship;

    public function toArray(Request $request): array
    {
        $me = $request->user();
        $isMe = $me && $me->id === $this->id;

        return [
            'id'       => $this->id,
            'username' => $this->username,
            'name'     => $this->name,
            'is_admin' => (bool) $this->is_admin,
            // email показываем только владельцу токена
            'email'    => $this->when($isMe, fn () => $this->email),
            // признак «друг» не имеет смысла для самого себя
            'is_friend'     => $this->when($me && ! $isMe, fn () => $this->isFriendOf($request, $this->id)),
            'films_count'   => $this->whenCounted('films'),
            'friends_count' => $this->whenCounted('friends'),
        ];
    }
}
