<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    /** Список всех пользователей (навигация по ним) */
    public function index(Request $request): View
    {
        $users = User::withCount('films')->orderBy('username')->get();
        $friendIds = $request->user()->friends()->pluck('users.id');

        return view('users.index', compact('users', 'friendIds'));
    }

    /** Объекты пользователя по его username: /users/{username} */
    public function show(Request $request, User $user): View
    {
        $me = $request->user();

        $filmsQuery = $user->films()->with(['user', 'awards'])->orderBy('released_at');

        // администратор видит и мягко удалённые объекты
        if ($me->is_admin) {
            $filmsQuery->withTrashed();
        }

        $films = $filmsQuery->get();
        $allUsers = User::orderBy('username')->get(['id', 'name', 'username']);
        $isFriend = $me->id !== $user->id && $me->isFriendWith($user);
        $friends = $user->friends()->orderBy('username')->get();

        return view('users.show', compact('user', 'films', 'allUsers', 'isFriend', 'friends'));
    }
}
