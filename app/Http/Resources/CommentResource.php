<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\ResolvesFriendship;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Вспомогательная сущность: в вывод добавляются данные основной (film) */
class CommentResource extends JsonResource
{
    use ResolvesFriendship;

    public function toArray(Request $request): array
    {
        $me = $request->user();
        $attributes = $this->resource->getAttributes();

        return [
            'id'         => $this->id,
            'film_id'    => $this->film_id,
            'body'       => $this->body,
            'author'     => $this->whenLoaded('user', fn () => $this->user ? UserResource::make($this->user) : null),
            // автор комментария — друг пользователя, по токену которого выполнен запрос
            'is_friend'  => $this->isFriendOf($request, $this->user_id),
            'is_mine'    => (bool) $me && $this->user_id === $me->id,

            // лайки комментариев (есть, если в проекте включена система лайков)
            'likes_count'  => $this->whenCounted('likes'),
            'liked_by_me'  => $this->when(array_key_exists('liked_by_me', $attributes), fn () => (bool) $this->liked_by_me),

            // данные основной сущности
            'film'       => $this->whenLoaded('film', fn () => $this->film ? FilmResource::make($this->film) : null),

            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'links'      => [
                'self' => route('api.comments.show', $this->id),
            ],
        ];
    }
}
