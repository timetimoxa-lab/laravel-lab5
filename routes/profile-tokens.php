<?php

use App\Http\Controllers\ApiTokenController;
use Illuminate\Support\Facades\Route;

// Подключается из routes/web.php (одна строка require). Доступно только авторизованным через веб.
Route::middleware('auth')->group(function () {
    Route::post('/profile/api-tokens', [ApiTokenController::class, 'store'])->name('profile.api-tokens.store');
    Route::delete('/profile/api-tokens/{token}', [ApiTokenController::class, 'destroy'])->name('profile.api-tokens.destroy');
});
