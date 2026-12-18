<?php

namespace App\Support\Api;

use App\Models\Film;
use Closure;

/**
 * Правила валидации фильма для REST API.
 * Совпадают с правилами веб-формы (FilmController): фильтрация спецсимволов,
 * лимиты символов и слов, защита от дубликатов. Поэтому API нельзя использовать
 * для обхода ограничений веб-версии.
 */
class FilmRules
{
    private const TEXT_FIELDS = ['title', 'original_title', 'genre', 'role', 'short_description', 'description'];

    /** Лишние пробелы убираем до проверки (как в веб-версии) */
    public static function sanitize(array $input): array
    {
        $clean = [];

        foreach (self::TEXT_FIELDS as $field) {
            if (isset($input[$field]) && is_string($input[$field])) {
                $clean[$field] = preg_replace('/[ \t]+/u', ' ', trim($input[$field]));
            }
        }

        return $clean;
    }

    public static function rules(bool $posterRequired, ?int $ignoreId = null, bool $partial = false): array
    {
        $safeText = self::safeText();

        $rules = [
            'title' => ['required', 'string', 'min:2', 'max:150', $safeText, self::uniqueNormalized('title', $ignoreId)],
            'original_title' => ['nullable', 'string', 'min:2', 'max:150', $safeText, self::uniqueNormalized('original_title', $ignoreId)],
            'genre' => ['required', 'string', 'min:2', 'max:100', $safeText],
            'role' => ['required', 'string', 'min:2', 'max:120', $safeText],
            'released_at' => ['required', 'date', 'after_or_equal:1900-01-01', 'before_or_equal:today'],
            'short_description' => ['required', 'string', 'min:20', 'max:300', $safeText, self::minWords(4)],
            'description' => ['required', 'string', 'min:50', 'max:3000', $safeText, self::minWords(10)],
            'accent_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'poster' => [$posterRequired ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:4096'],
        ];

        // PATCH: можно прислать только изменяемые поля
        if ($partial) {
            foreach ($rules as $field => $fieldRules) {
                array_unshift($rules[$field], 'sometimes');
            }
        }

        return $rules;
    }

    public static function messages(): array
    {
        return [
            'required'                    => 'Поле «:attribute» обязательно для заполнения.',
            'min.string'                  => 'Поле «:attribute» должно содержать не менее :min символов.',
            'max.string'                  => 'Поле «:attribute» не должно превышать :max символов.',
            'date'                        => 'Поле «:attribute» должно быть корректной датой.',
            'released_at.after_or_equal'  => 'Дата не может быть раньше 01.01.1900.',
            'released_at.before_or_equal' => 'Дата не может быть в будущем.',
            'accent_color.regex'          => 'Цвет должен быть в формате #RRGGBB.',
            'poster.image'                => 'Файл должен быть изображением.',
            'poster.mimes'                => 'Допустимые форматы постера: jpg, jpeg, png.',
            'poster.max'                  => 'Размер постера не должен превышать 4 МБ.',
        ];
    }

    public static function attributes(): array
    {
        return [
            'title'             => 'Название',
            'original_title'    => 'Оригинальное название',
            'genre'             => 'Жанр',
            'role'              => 'Роль',
            'released_at'       => 'Дата выхода',
            'short_description' => 'Краткое описание',
            'description'       => 'Описание',
            'accent_color'      => 'Цвет карточки',
            'poster'            => 'Постер',
        ];
    }

    /** Ключ для сравнения названий: без регистра, знаков и лишних пробелов, «ё» = «е» */
    public static function normalizeKey(?string $value): string
    {
        $text = mb_strtolower(trim((string) $value), 'UTF-8');
        $text = str_replace('ё', 'е', $text);
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text) ?? '';
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';

        return trim($text);
    }

    /** Запрещённые технические символы, повторы спецсимволов, «одни спецсимволы» */
    private static function safeText(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $text = trim((string) $value);
            if ($text === '') {
                return;
            }

            if (preg_match('/[^\p{L}\p{N}\s\-\.,:;«»"\'()!?—–@#$%&]/u', $text)) {
                $fail('Поле содержит запрещённые технические символы (<, >, \\, /, ^, *, _, =, +, ~, |, [, ], {, }).');

                return;
            }

            if (preg_match('/([!?,\-:;@#$%&])\1{1,}/u', $text)) {
                $fail('Не допускаются повторяющиеся подряд спецсимволы (например, «!!», «??», «--», «@@», «##»).');

                return;
            }

            if (preg_match_all('/[\p{L}\p{N}]/u', $text) < 2) {
                $fail('Спецсимволы не могут быть единственным содержимым поля — введите минимум 2 буквы или цифры.');
            }
        };
    }

    private static function minWords(int $minWords): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($minWords): void {
            $text = trim((string) $value);
            if ($text === '') {
                return;
            }

            $count = preg_match_all('/[\p{L}\p{N}]+/u', $text);
            if ($count < $minWords) {
                $fail("Поле должно содержать не менее {$minWords} слов (сейчас: {$count}).");
            }
        };
    }

    /** Фильм с таким названием уже есть (название сравнивается и с оригинальным названием) */
    private static function uniqueNormalized(string $column, ?int $ignoreId): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($column, $ignoreId): void {
            $norm = self::normalizeKey((string) $value);
            if ($norm === '') {
                return;
            }
            $compact = str_replace(' ', '', $norm);

            $existing = Film::with('user:id,username')
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->get(['id', 'user_id', 'title', 'original_title', 'released_at']);

            foreach ($existing as $film) {
                $title = self::normalizeKey($film->title);
                $original = self::normalizeKey($film->original_title);

                if ($column === 'title') {
                    $match = $title === $norm
                        || str_replace(' ', '', $title) === $compact
                        || ($original !== '' && $original === $norm);
                } else {
                    $match = ($original !== '' && ($original === $norm || str_replace(' ', '', $original) === $compact))
                        || $title === $norm;
                }

                if ($match) {
                    $year = $film->released_at ? " ({$film->released_at->year})" : '';
                    $owner = $film->user ? " (добавил @{$film->user->username})" : '';
                    $fail("Дубликат: фильм «{$film->title}»{$year}{$owner} уже существует в базе.");

                    return;
                }
            }
        };
    }
}
