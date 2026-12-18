<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\FilmRequest;
use App\Http\Resources\FilmResource;
use App\Models\Comment;
use App\Models\Film;
use App\Support\Api\PosterStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;

/** REST API основной сущности (фильмы) */
class FilmController extends Controller
{
    /** GET /api/films — список с фильтрами, сортировкой и постраничным выводом */
    public function index(Request $request): AnonymousResourceCollection
    {
        $params = $request->validate([
            'search'       => ['nullable', 'string', 'max:100'],
            'user'         => ['nullable', 'string', 'max:50'],
            'genre'        => ['nullable', 'string', 'max:50'],
            'year'         => ['nullable', 'integer', 'between:1900,2100'],
            'friends_only' => ['nullable', 'boolean'],
            'trashed'      => ['nullable', 'in:only,with'],
            'sort'         => ['nullable', 'in:title,released_at,created_at'],
            'order'        => ['nullable', 'in:asc,desc'],
            'per_page'     => ['nullable', 'integer', 'between:1,50'],
        ]);

        $me = $request->user();
        $query = Film::query()->with(['user', 'awards'])->withCount('comments');

        // удалённые фильмы видит только единственный фиксированный администратор (как в веб-версии)
        if (isset($params['trashed'])) {
            abort_unless($me->isFixedAdmin(), 403, 'Удалённые фильмы доступны только администратору.');
            $params['trashed'] === 'only' ? $query->onlyTrashed() : $query->withTrashed();
        }

        if (! empty($params['search'])) {
            $like = '%' . $params['search'] . '%';
            $query->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('original_title', 'like', $like));
        }
        if (! empty($params['user'])) {
            $query->whereHas('user', fn ($q) => $q->where('username', $params['user']));
        }
        if (! empty($params['genre'])) {
            $query->where('genre', 'like', '%' . $params['genre'] . '%');
        }
        if (! empty($params['year'])) {
            $query->whereYear('released_at', $params['year']);
        }
        if ($request->boolean('friends_only')) {
            $query->whereIn('user_id', $me->friends()->pluck('users.id'));
        }

        $query->orderBy($params['sort'] ?? 'released_at', $params['order'] ?? 'asc')->orderBy('id');

        return FilmResource::collection(
            $query->paginate($params['per_page'] ?? 15)->withQueryString()
        );
    }

    /** GET /api/films/{id} — одна запись; ?include=comments добавляет комментарии */
    public function show(Request $request, Film $film): FilmResource
    {
        $film->load(['user', 'awards'])->loadCount('comments');

        if ($request->query('include') === 'comments') {
            $me = $request->user();
            $likes = method_exists(Comment::class, 'likes');

            $film->load(['comments' => function ($q) use ($likes, $me) {
                $q->with('user');
                if ($likes) {
                    $q->withCount('likes')
                        ->withExists(['likes as liked_by_me' => fn ($l) => $l->where('users.id', $me->id)]);
                }
            }]);
        }

        return FilmResource::make($film);
    }

    /** POST /api/films — создать (multipart/form-data, поле poster — файл) */
    public function store(FilmRequest $request): JsonResponse
    {
        $data = Arr::except($request->validated(), ['poster']);
        $data['poster_path'] = PosterStorage::store($request->file('poster'));

        // через связь: в films.user_id записывается владелец токена
        $film = $request->user()->films()->create($data);
        $film->load(['user', 'awards'])->loadCount('comments');

        return FilmResource::make($film)
            ->response()
            ->setStatusCode(201)
            ->header('Location', route('api.films.show', $film));
    }

    /** PUT|PATCH /api/films/{id} — обновить (владелец или администратор) */
    public function update(FilmRequest $request, Film $film): FilmResource
    {
        $data = Arr::except($request->validated(), ['poster']);

        if ($request->hasFile('poster')) {
            PosterStorage::delete($film->poster_path);
            $data['poster_path'] = PosterStorage::store($request->file('poster'));
        }

        $film->update($data);
        $film->load(['user', 'awards'])->loadCount('comments');

        return FilmResource::make($film);
    }
}
