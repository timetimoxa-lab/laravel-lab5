<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Film;
use App\Support\Api\CommentRules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/** REST API вспомогательной сущности (комментарии). В каждый комментарий добавляются данные фильма. */
class CommentController extends Controller
{
    /** GET /api/comments */
    public function index(Request $request): AnonymousResourceCollection
    {
        $params = $request->validate([
            'film_id'      => ['nullable', 'integer'],
            'user'         => ['nullable', 'string', 'max:50'],
            'friends_only' => ['nullable', 'boolean'],
            'order'        => ['nullable', 'in:asc,desc'],
            'per_page'     => ['nullable', 'integer', 'between:1,50'],
        ]);

        $query = $this->query($request);

        if (! empty($params['film_id'])) {
            $query->where('film_id', $params['film_id']);
        }
        if (! empty($params['user'])) {
            $query->whereHas('user', fn ($q) => $q->where('username', $params['user']));
        }
        if ($request->boolean('friends_only')) {
            $query->whereIn('user_id', $request->user()->friends()->pluck('users.id'));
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
        $found = $this->query($request)->findOrFail($comment->id);

        return CommentResource::make($found);
    }

    /** POST /api/comments  { "film_id": 1, "body": "..." } */
    public function store(Request $request): JsonResponse
    {
        $request->merge(CommentRules::sanitize($request->all()));

        $filmId = $request->validate(
            ['film_id' => ['required', 'integer', Rule::exists('films', 'id')->whereNull('deleted_at')]],
            ['film_id.required' => 'Укажите film_id.', 'film_id.exists' => 'Фильм не найден.'],
        )['film_id'];

        return $this->create($request, Film::findOrFail($filmId));
    }

    /** POST /api/films/{film}/comments  { "body": "..." } */
    public function storeForFilm(Request $request, Film $film): JsonResponse
    {
        $request->merge(CommentRules::sanitize($request->all()));

        return $this->create($request, $film);
    }

    /** PUT|PATCH /api/comments/{id} — менять текст может только автор */
    public function update(Request $request, Comment $comment): CommentResource
    {
        abort_unless($request->user()->id === $comment->user_id, 403, 'Редактировать можно только свои комментарии.');

        $request->merge(CommentRules::sanitize($request->all()));
        $data = $request->validate(['body' => CommentRules::body()], CommentRules::messages());

        $comment->update(['body' => $data['body']]);

        return CommentResource::make($this->query($request)->findOrFail($comment->id));
    }

    private function create(Request $request, Film $film): JsonResponse
    {
        $data = $request->validate(['body' => CommentRules::body()], CommentRules::messages());

        $comment = $film->comments()->create([
            'user_id' => $request->user()->id,   // автор — владелец токена
            'body'    => $data['body'],
        ]);

        return CommentResource::make($this->query($request)->findOrFail($comment->id))
            ->response()
            ->setStatusCode(201)
            ->header('Location', route('api.comments.show', $comment));
    }

    /** Комментарии вместе с автором и данными фильма (основная сущность) */
    private function query(Request $request): Builder
    {
        $query = Comment::query()->with(['user', 'film.user', 'film.awards']);

        // лайки комментариев — только если в проекте есть система лайков (Comment::likes())
        if (method_exists(Comment::class, 'likes')) {
            $me = $request->user();
            $query->withCount('likes')
                ->withExists(['likes as liked_by_me' => fn ($l) => $l->where('users.id', $me->id)]);
        }

        return $query;
    }
}
