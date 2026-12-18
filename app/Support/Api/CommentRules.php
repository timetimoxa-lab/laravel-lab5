<?php

namespace App\Support\Api;

use Closure;

/** Правила для комментария: те же, что в CommentController веб-версии (2–1000 символов, фильтр спецсимволов) */
class CommentRules
{
    public static function sanitize(array $input): array
    {
        if (isset($input['body']) && is_string($input['body'])) {
            return ['body' => preg_replace('/[ \t]+/u', ' ', trim($input['body']))];
        }

        return [];
    }

    public static function body(): array
    {
        return [
            'required',
            'string',
            'min:2',
            'max:1000',
            function (string $attribute, mixed $value, Closure $fail): void {
                $text = trim((string) $value);

                if (preg_match('/[^\p{L}\p{N}\s\-\.,:;«»"\'()!?—–@#$%&]/u', $text)) {
                    $fail('Комментарий содержит запрещённые технические символы (<, >, \\, /, ^, *, _, =, +, ~, |, [, ], {, }).');

                    return;
                }
                if (preg_match('/([!?,\-:;@#$%&])\1{1,}/u', $text)) {
                    $fail('Не допускаются повторяющиеся подряд спецсимволы (например, «!!», «??», «--»).');

                    return;
                }
                if (preg_match_all('/[\p{L}\p{N}]/u', $text) < 2) {
                    $fail('Комментарий не может состоять только из спецсимволов или одного символа.');
                }
            },
        ];
    }

    public static function messages(): array
    {
        return [
            'body.required' => 'Напишите текст комментария.',
            'body.min'      => 'Комментарий должен содержать не менее 2 символов.',
            'body.max'      => 'Комментарий не должен превышать 1000 символов.',
        ];
    }
}
