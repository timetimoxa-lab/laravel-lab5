<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Film;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** REST API вспомогательной сущности (комментарии): получение списка и записи */
class CommentController extends Controller
{
    /** GET /api/comments */
    public function index(Request $request): AnonymousResourceCollection
    {
        $params = $request->validate([
            'film_id'  => ['nullable', 'integer'],
            'user'     => ['nullable', 'string', 'max:50'],
            'order'    => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ]);

        $query = $this->query($request);

        if (! empty($params['film_id'])) {
            $query->where('film_id', $params['film_id']);
        }
        if (! empty($params['user'])) {
            $query->whereHas('user', fn ($q) => $q->where('username', $params['user']));
        }

        $query->orderBy('created_at', $params['order'] ?? 'desc')->orderBy('id', 'desc');

        return CommentResource::collection($query->paginate($params['per_page'] ?? 15)->withQueryString());
    }

    /** GET /api/films/{film}/comments */
    public function indexForFilm(Request $request, Film $film): AnonymousResourceCollection
    {
        $query = $this->query($request)->where('film_id', $film->id)->orderBy('created_at')->orderBy('id');

        return CommentResource::collection($query->paginate(50)->withQueryString());
    }

    /** GET /api/comments/{id} */
    public function show(Request $request, Comment $comment): CommentResource
    {
        return CommentResource::make($this->query($request)->findOrFail($comment->id));
    }

    private function query(Request $request): Builder
    {
        $query = Comment::query()->with('user');

        // лайки комментариев — только если в проекте есть система лайков (Comment::likes())
        if (method_exists(Comment::class, 'likes')) {
            $me = $request->user();
            $query->withCount('likes')
                ->withExists(['likes as liked_by_me' => fn ($l) => $l->where('users.id', $me->id)]);
        }

        return $query;
    }
}
