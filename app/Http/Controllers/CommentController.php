<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Film;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
   
    public function store(Request $request, Film $film): RedirectResponse
    {
        $data = $request->validate(
            ['body' => ['required', 'string', 'max:1000']],
            [
                'body.required' => 'Напишите текст комментария.',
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
