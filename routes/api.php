<?php

use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\FilmController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API, ЛР 6 (Laravel Passport, OAuth2 Bearer-токены)
|--------------------------------------------------------------------------
| Все адреса начинаются с /api. Заголовок: Authorization: Bearer <токен>
| Токен выпускается в веб-интерфейсе: «Профиль» -> «API-доступ (OAuth2)».
*/
Route::name('api.')->middleware('auth:api')->group(function () {

    Route::get('user', [UserController::class, 'me'])->name('user');

    // ---- Основная сущность: фильмы ----
    Route::get('films', [FilmController::class, 'index'])->name('films.index');
    Route::get('films/{film}', [FilmController::class, 'show'])->name('films.show');

    // ---- Вспомогательная сущность: комментарии ----
    Route::get('comments', [CommentController::class, 'index'])->name('comments.index');
    Route::get('comments/{comment}', [CommentController::class, 'show'])->name('comments.show');
    Route::get('films/{film}/comments', [CommentController::class, 'indexForFilm'])->name('films.comments.index');
});
