@extends('layouts.app')

@section('title', $film->title)

@section('content')
    <main class="container pb-5">
        <div class="film-header mb-4"
             style="--theme-main: {{ $film->accent_color }}; --theme-contrast: {{ $film->accent_text_color }}">
            <h1 class="h3 mb-0">
                {{ $film->title }} ({{ $film->release_year }})
                @if ($film->trashed())<span class="badge text-bg-danger ms-2">Удалён</span>@endif
            </h1>
        </div>

        <div class="row g-4">
            <div class="col-8 col-sm-6 col-md-4 mx-auto mx-md-0">
                <img src="{{ $film->poster_url }}" class="img-fluid rounded poster-img"
                     alt="Постер фильма «{{ $film->title }}»"
                     data-bs-toggle="tooltip" data-bs-title="{{ $film->title }}">
            </div>

            <div class="col-12 col-md-8">
                <dl class="facts row mb-3">
                    <dt class="col-sm-4">Оригинал</dt><dd class="col-sm-8">{{ $film->original_title ?? '—' }}</dd>
                    <dt class="col-sm-4">Дата выхода</dt><dd class="col-sm-8">{{ $film->released_at->format('d.m.Y') }}</dd>
                    <dt class="col-sm-4">Роль</dt><dd class="col-sm-8">{{ $film->role }}</dd>
                    <dt class="col-sm-4">Жанр</dt><dd class="col-sm-8">{{ $film->genre }}</dd>
                    <dt class="col-sm-4">Добавил</dt>
                    <dd class="col-sm-8">
                        @if ($film->user)
                            <a href="{{ route('users.show', $film->user->username) }}">&#64;{{ $film->user->username }}</a>
                        @else
                            —
                        @endif
                    </dd>
                </dl>

                <p>{{ $film->description }}</p>

                <h2 class="h6 mt-4">Номинации и премии</h2>
                @if ($film->awards->isEmpty())
                    <p class="text-secondary">Данных о наградах нет.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead><tr><th>Год</th><th>Фильм</th><th>Премия</th><th>Статус</th></tr></thead>
                            <tbody>
                                @foreach ($film->awards as $award)
                                    <tr>
                                        <td>{{ $award->award_year }}</td>
                                        <td>{{ $film->title }}</td>
                                        <td>{{ $award->award_name }}: {{ $award->category }}</td>
                                        <td>
                                            @if ($award->is_winner)
                                                <span class="badge text-bg-success">Победа</span>
                                            @else
                                                <span class="badge text-bg-secondary">Номинация</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                {{-- Кнопки действий: показываются только при наличии прав --}}
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a href="{{ url()->previous() === url()->current() ? route('films.index') : url()->previous() }}"
                       class="btn btn-outline-secondary">
                        <i class="fa-solid fa-arrow-left me-1"></i>Назад
                    </a>

                    @if (! $film->trashed())
                        @can('update-film', $film)
                            <a href="{{ route('films.edit', $film) }}" class="btn btn-primary">
                                <i class="fa-solid fa-pen me-1"></i>Редактировать
                            </a>
                        @endcan
                        @can('delete-film', $film)
                            <form action="{{ route('films.destroy', $film) }}" method="POST"
                                  onsubmit="return confirm('Удалить фильм «{{ $film->title }}»?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger">
                                    <i class="fa-solid fa-trash me-1"></i>Удалить
                                </button>
                            </form>
                        @endcan
                    @else
                        @can('restore-film', $film)
                            <form action="{{ route('films.restore', $film) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-success">
                                    <i class="fa-solid fa-rotate-left me-1"></i>Восстановить
                                </button>
                            </form>
                        @endcan
                        @can('force-delete-film', $film)
                            <form action="{{ route('films.force-destroy', $film) }}" method="POST"
                                  onsubmit="return confirm('Удалить навсегда? Это необратимо.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger">
                                    <i class="fa-solid fa-ban me-1"></i>Удалить навсегда
                                </button>
                            </form>
                        @endcan
                    @endif
                </div>
            </div>
        </div>

        {{-- ================= Комментарии (ЛР 5) ================= --}}
        @unless ($film->trashed())
            <section class="mt-5">
                <h2 class="h5 mb-3">Комментарии ({{ $film->comments->count() }})</h2>

                @forelse ($film->comments as $comment)
                    @php($byFriend = $friendIds->contains($comment->user_id))
                    @php($isLiked = $comment->isLikedBy(auth()->user()))
                    @php($likesCount = $comment->likes->count())
                    <div class="card mb-2 {{ $byFriend ? 'border-warning border-2 bg-warning-subtle' : '' }}">
                        <div class="card-body py-2">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    @if ($byFriend)
                                        <i class="fa-solid fa-user-group text-warning-emphasis me-1" title="Комментарий друга"></i>
                                    @endif
                                    <strong>
                                        @if ($comment->user)
                                            <a href="{{ route('users.show', $comment->user->username) }}">&#64;{{ $comment->user->username }}</a>
                                        @else
                                            удалённый пользователь
                                        @endif
                                    </strong>
                                    @if ($byFriend)<span class="badge text-bg-warning ms-1">друг</span>@endif
                                    <span class="text-secondary small ms-2">{{ $comment->created_at->format('d.m.Y H:i') }}</span>
                                </div>
                                <div class="d-flex align-items-center gap-1">
                                    <form action="{{ route('comments.like', $comment) }}" method="POST"
                                          class="js-comment-like-form" data-comment-id="{{ $comment->id }}">
                                        @csrf
                                        <button type="submit"
                                                class="btn btn-sm {{ $isLiked ? 'btn-danger' : 'btn-outline-danger' }} js-like-btn"
                                                title="{{ $isLiked ? 'Убрать лайк' : 'Поставить лайк' }}"
                                                aria-pressed="{{ $isLiked ? 'true' : 'false' }}">
                                            <i class="{{ $isLiked ? 'fa-solid' : 'fa-regular' }} fa-heart me-1 js-like-icon"></i>
                                            <span class="js-like-count">{{ $likesCount }}</span>
                                        </button>
                                    </form>
                                    @can('delete-comment', $comment)
                                        <form action="{{ route('comments.destroy', $comment) }}" method="POST"
                                              onsubmit="return confirm('Удалить комментарий?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Удалить комментарий">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                            <p class="mb-0 mt-1">{{ $comment->body }}</p>
                        </div>
                    </div>
                @empty
                    <p class="text-secondary">Комментариев пока нет. Будьте первым!</p>
                @endforelse

                {{-- Форма добавления комментария: доступна любому авторизованному пользователю --}}
                <form method="POST" action="{{ route('comments.store', $film) }}" class="mt-3 needs-validation" novalidate>
                    @csrf
                    <label for="body" class="form-label">Ваш комментарий</label>
                    <textarea id="body" name="body" rows="3" maxlength="1000" required
                              class="form-control @error('body') is-invalid @enderror">{{ old('body') }}</textarea>
                    <div class="invalid-feedback">@error('body') {{ $message }} @else Напишите текст комментария. @enderror</div>
                    <button type="submit" class="btn btn-primary mt-2">
                        <i class="fa-solid fa-paper-plane me-1"></i>Отправить
                    </button>
                </form>
            </section>
        @endunless
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.js-comment-like-form').forEach((form) => {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = form.querySelector('.js-like-btn');
                const icon = form.querySelector('.js-like-icon');
                const countEl = form.querySelector('.js-like-count');
                if (!btn || btn.dataset.loading === '1') return;

                btn.dataset.loading = '1';
                try {
                    const tokenInput = form.querySelector('input[name="_token"]');
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': tokenInput ? tokenInput.value : '',
                        },
                    });
                    if (!res.ok) {
                        form.submit();
                        return;
                    }
                    const data = await res.json();
                    const liked = Boolean(data.liked);

                    btn.classList.toggle('btn-danger', liked);
                    btn.classList.toggle('btn-outline-danger', !liked);
                    btn.setAttribute('aria-pressed', liked ? 'true' : 'false');
                    btn.title = liked ? 'Убрать лайк' : 'Поставить лайк';

                    if (icon) {
                        icon.classList.toggle('fa-solid', liked);
                        icon.classList.toggle('fa-regular', !liked);
                    }
                    if (countEl) {
                        countEl.textContent = String(data.likes_count);
                    }
                } catch (_) {
                    form.submit();
                } finally {
                    delete btn.dataset.loading;
                }
            });
        });
    });
    </script>
@endsection
