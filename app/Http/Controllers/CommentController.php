<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Film;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function store(Request $request, Film $film): RedirectResponse
    {
        $body = is_string($request->input('body'))
            ? preg_replace('/[ \t]+/u', ' ', trim($request->input('body')))
            : $request->input('body');

        $request->merge(['body' => $body]);

        $data = $request->validate(
            [
                'body' => [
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
                ],
            ],
            [
                'body.required' => 'Напишите текст комментария.',
                'body.min'      => 'Комментарий должен содержать не менее 2 символов.',
                'body.max'      => 'Комментарий не должен превышать 1000 символов.',
            ]
        );

        $film->comments()->create([
            'user_id' => $request->user()->id,   // кто добавил вспомогательную сущность
            'body'    => $data['body'],
        ]);

        return redirect()->route('films.show', $film)->with('success', 'Комментарий добавлен.');
    }

    public function destroy(Comment $comment): RedirectResponse
    {
        Gate::authorize('delete-comment', $comment);

        $filmId = $comment->film_id;
        $comment->delete();

        return redirect()->route('films.show', $filmId)->with('success', 'Комментарий удалён.');
    }
}
