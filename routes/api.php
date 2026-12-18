<?php

use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\CommentLikeController;
use App\Http\Controllers\Api\FilmController;
use App\Http\Controllers\Api\UserController;
use App\Models\Comment;
use Illuminate\Support\Facades\Route;


Route::name('api.')->middleware('auth:api')->group(function () {

    Route::get('user', [UserController::class, 'me'])->name('user');
    Route::get('friends', [UserController::class, 'friends'])->name('friends');

    // ---- Основная сущность: фильмы ----
    Route::get('films', [FilmController::class, 'index'])->name('films.index');
    Route::post('films', [FilmController::class, 'store'])->name('films.store');
    Route::get('films/{film}', [FilmController::class, 'show'])->name('films.show');
    Route::match(['put', 'patch'], 'films/{film}', [FilmController::class, 'update'])->name('films.update');

    // ---- Вспомогательная сущность: комментарии ----
    Route::get('comments', [CommentController::class, 'index'])->name('comments.index');
    Route::post('comments', [CommentController::class, 'store'])->name('comments.store');
    Route::get('comments/{comment}', [CommentController::class, 'show'])->name('comments.show');
    Route::match(['put', 'patch'], 'comments/{comment}', [CommentController::class, 'update'])->name('comments.update');

    // комментарии конкретного фильма
    Route::get('films/{film}/comments', [CommentController::class, 'indexForFilm'])->name('films.comments.index');
    Route::post('films/{film}/comments', [CommentController::class, 'storeForFilm'])->name('films.comments.store');

    // лайки комментариев (если в проекте есть система лайков)
    if (method_exists(Comment::class, 'likes')) {
        Route::post('comments/{comment}/like', [CommentLikeController::class, 'toggle'])->name('comments.like');
    }
});
