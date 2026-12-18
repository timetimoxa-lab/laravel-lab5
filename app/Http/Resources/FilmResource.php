<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\ResolvesFriendship;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Основная сущность */
class FilmResource extends JsonResource
{
    use ResolvesFriendship;

    public function toArray(Request $request): array
    {
        $me = $request->user();

        return [
            'id'                => $this->id,
            'title'             => $this->title,
            'original_title'    => $this->original_title,
            'genre'             => $this->genre,
            'genres'            => array_values(array_filter(array_map('trim', explode(',', (string) $this->genre)))),
            'role'              => $this->role,
            'released_at'       => $this->released_at?->toDateString(),
            'year'              => $this->release_year,
            'short_description' => $this->short_description,
            'description'       => $this->description,
            'poster_url'        => $this->poster_url,
            'accent_color'      => $this->accent_color,

            'owner'             => $this->whenLoaded('user', fn () => $this->user ? UserResource::make($this->user) : null),
            // владелец фильма — друг пользователя, по токену которого выполнен запрос
            'is_friend'         => $this->isFriendOf($request, $this->user_id),
            'is_mine'           => (bool) $me && $this->user_id === $me->id,
            // что разрешено этому пользователю (те же Gates, что и в веб-версии)
            'abilities'         => $me ? [
                'update' => $me->can('update-film', $this->resource),
                'delete' => $me->can('delete-film', $this->resource),
            ] : null,

            'awards'            => AwardResource::collection($this->whenLoaded('awards')),
            'comments_count'    => $this->whenCounted('comments'),
            'comments'          => CommentResource::collection($this->whenLoaded('comments')),

            // мягко удалённый фильм (виден только администратору через ?trashed=)
            'deleted_at'        => $this->when($this->deleted_at !== null, fn () => $this->deleted_at->toIso8601String()),
            'created_at'        => $this->created_at?->toIso8601String(),
            'updated_at'        => $this->updated_at?->toIso8601String(),

            'links'             => [
                'self'     => route('api.films.show', $this->id),
                'comments' => route('api.films.comments.index', $this->id),
                'web'      => route('films.show', $this->id),
            ],
        ];
    }
}
