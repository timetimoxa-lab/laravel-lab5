<?php

namespace App\Http\Controllers;

use App\Models\Friendship;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FriendController extends Controller
{
    /** Добавить в друзья (обратная связь создаётся событием модели Friendship) */
    public function store(Request $request, User $user): RedirectResponse
    {
        $me = $request->user();
        abort_if($me->id === $user->id, 422, 'Нельзя добавить в друзья самого себя.');

        Friendship::firstOrCreate(['user_id' => $me->id, 'friend_id' => $user->id]);

        return back()->with('success', 'Пользователь ' . $user->username . ' добавлен в друзья.');
    }

    /** Удалить из друзей (удаляются обе связи) */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        Friendship::where('user_id', $request->user()->id)
            ->where('friend_id', $user->id)
            ->first()
            ?->delete();

        return back()->with('success', 'Пользователь ' . $user->username . ' удалён из друзей.');
    }
}
