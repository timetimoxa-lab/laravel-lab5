<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Вспомогательная сущность */
class CommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $me = $request->user();
        $attributes = $this->resource->getAttributes();

        return [
            'id'          => $this->id,
            'film_id'     => $this->film_id,
            'body'        => $this->body,
            'author'      => $this->whenLoaded('user', fn () => $this->user ? UserResource::make($this->user) : null),
            'is_mine'     => (bool) $me && $this->user_id === $me->id,

            // лайки комментариев (есть, если в проекте включена система лайков)
            'likes_count' => $this->whenCounted('likes'),
            'liked_by_me' => $this->when(array_key_exists('liked_by_me', $attributes), fn () => (bool) $this->liked_by_me),

            'created_at'  => $this->created_at?->toIso8601String(),
            'updated_at'  => $this->updated_at?->toIso8601String(),
            'links'       => [
                'self' => route('api.comments.show', $this->id),
                'film' => route('api.films.show', $this->film_id),
            ],
        ];
    }
}
