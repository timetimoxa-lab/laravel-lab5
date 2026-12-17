<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Веб-интерфейс выпуска OAuth2-токенов Laravel Passport.
 * Пользователь входит через сайт, в профиле создаёт личный токен (personal access token)
 * и использует его как Bearer-токен для REST API.
 */
class ApiTokenController extends Controller
{
    private const MAX_TOKENS = 10;

    /** POST /profile/api-tokens — выпустить токен */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('apiToken', [
            'name' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[\p{L}\p{N} ._\-]+$/u'],
        ], [
            'name.required' => 'Укажите название токена (например, «Postman»).',
            'name.min'      => 'Название должно содержать не менее 3 символов.',
            'name.max'      => 'Название не должно превышать 50 символов.',
            'name.regex'    => 'Допустимы буквы, цифры, пробел и символы . _ -',
        ]);

        $user = $request->user();

        if ($user->tokens()->where('revoked', false)->count() >= self::MAX_TOKENS) {
            return back()->withErrors(['name' => 'Достигнут предел: ' . self::MAX_TOKENS . ' активных токенов. Отзовите ненужные.'], 'apiToken');
        }

        try {
            $token = $user->createToken(trim($data['name']));
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['name' => $this->hint($e)], 'apiToken');
        }

        // Значение токена показывается только один раз (в flash-сессии)
        return redirect()->to(route('profile.edit') . '#api')->with('new_token', [
            'name'  => trim($data['name']),
            'value' => $token->accessToken,
        ]);
    }

    /** DELETE /profile/api-tokens/{token} — отозвать токен */
    public function destroy(Request $request, string $token): RedirectResponse
    {
        $request->user()->tokens()->whereKey($token)->firstOrFail()->revoke();

        return redirect()->to(route('profile.edit') . '#api')->with('success', 'Токен отозван.');
    }

    /** Понятная подсказка вместо технической ошибки Passport */
    private function hint(Throwable $e): string
    {
        $message = mb_strtolower($e->getMessage());

        if (str_contains($message, 'personal access client')) {
            return 'Не создан клиент для личных токенов. Выполните в терминале: php artisan passport:client --personal';
        }
        if (str_contains($message, 'key')) {
            return 'Не найдены ключи шифрования Passport. Выполните в терминале: php artisan passport:keys';
        }

        return 'Не удалось выпустить токен: ' . $e->getMessage();
    }
}
