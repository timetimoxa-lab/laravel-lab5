<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FilmResource;
use App\Models\Comment;
use App\Models\Film;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** REST API основной сущности (фильмы): получение списка и записи */
class FilmController extends Controller
{
    /** GET /api/films — список с фильтрами, сортировкой и постраничным выводом */
    public function index(Request $request): AnonymousResourceCollection
    {
        $params = $request->validate([
            'search'   => ['nullable', 'string', 'max:100'],
            'user'     => ['nullable', 'string', 'max:50'],
            'genre'    => ['nullable', 'string', 'max:50'],
            'year'     => ['nullable', 'integer', 'between:1900,2100'],
            'trashed'  => ['nullable', 'in:only,with'],
            'sort'     => ['nullable', 'in:title,released_at,created_at'],
            'order'    => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ]);

        $query = Film::query()->with(['user', 'awards'])->withCount('comments');

        // удалённые фильмы видит только единственный фиксированный администратор (как в веб-версии)
        if (isset($params['trashed'])) {
            abort_unless($request->user()->isFixedAdmin(), 403, 'Удалённые фильмы доступны только администратору.');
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
}
