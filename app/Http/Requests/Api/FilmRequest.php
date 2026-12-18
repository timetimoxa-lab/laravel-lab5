<?php

namespace App\Http\Requests\Api;

use App\Support\Api\FilmRules;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/films   — создание (право create-film)
 * PUT /api/films/id — полное обновление (право update-film: владелец или администратор)
 * PATCH             — частичное обновление
 */
class FilmRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        return $this->isMethod('POST')
            ? $user->can('create-film')
            : $user->can('update-film', $this->route('film'));
    }

    protected function failedAuthorization(): void
    {
        throw new AuthorizationException('У вас нет прав изменять этот фильм: редактировать может только владелец или администратор.');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(FilmRules::sanitize($this->all()));
    }

    public function rules(): array
    {
        return FilmRules::rules(
            posterRequired: $this->isMethod('POST'),
            ignoreId: $this->route('film')?->id,
            partial: $this->isMethod('PATCH'),
        );
    }

    public function messages(): array
    {
        return FilmRules::messages();
    }

    public function attributes(): array
    {
        return FilmRules::attributes();
    }
}
