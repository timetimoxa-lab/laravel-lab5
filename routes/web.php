<?php

use App\Http\Controllers\CommentController;
use App\Http\Controllers\CommentLikeController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\FilmController;
use App\Http\Controllers\FriendController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/films');

Route::middleware('auth')->group(function () {

    // Breeze после входа/регистрации ведёт на route('dashboard')
    Route::get('/dashboard', fn () => redirect()->route('films.index'))->name('dashboard');

    // ---- Фильмы (CRUD) ----
    // Мгновенная проверка дубликатов (AJAX) — обязательно ДО Route::resource('films', ...)
    Route::get('films/check-duplicate', [FilmController::class, 'checkDuplicate'])
        ->name('films.check-duplicate');

    // withTrashed(['show']) — админ может открыть страницу мягко удалённого фильма
    Route::resource('films', FilmController::class)->withTrashed(['show']);
    Route::patch('films/{film}/restore', [FilmController::class, 'restore'])->withTrashed()->name('films.restore');
    Route::delete('films/{film}/force', [FilmController::class, 'forceDestroy'])->withTrashed()->name('films.force-destroy');

    // ---- Комментарии и лайки комментариев ----
    Route::post('films/{film}/comments', [CommentController::class, 'store'])->name('comments.store');
    Route::delete('comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
    Route::post('comments/{comment}/like', [CommentLikeController::class, 'toggle'])->name('comments.like');

    // ---- Пользователи: ссылки по username, а не по ID ----
    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/{user:username}', [UserController::class, 'show'])->name('users.show');

    // ---- Дружба (M-N) ----
    Route::post('users/{user:username}/friend', [FriendController::class, 'store'])->name('friends.store');
    Route::delete('users/{user:username}/friend', [FriendController::class, 'destroy'])->name('friends.destroy');

    // ---- Лента друзей ----
    Route::get('feed', FeedController::class)->name('feed');

    // ---- Профиль (Breeze) ----
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// login, register, logout, forgot-password и т.д. (добавляет Breeze)
require __DIR__ . '/auth.php';

// ЛР 6: выпуск OAuth2-токенов в профиле
require __DIR__ . '/profile-tokens.php';
