<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Closure;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $blacklistRule = function (string $attribute, mixed $value, Closure $fail): void {
            if (User::containsReservedWord((string) $value)) {
                $fail('Использование зарезервированных слов (например, «admin») запрещено — администратор в системе только один.');
            }
        };

        $request->validate([
            'name'     => ['required', 'string', 'min:2', 'max:255', $blacklistRule],
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[A-Za-z0-9_]+$/', 'unique:' . User::class, $blacklistRule],
            'email'    => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'username.regex' => 'Username может содержать только латинские буквы, цифры и «_».',
        ]);

        $user = User::create([
            'name'     => $request->name,
            'username' => $request->username,
            'email'    => $request->email,
            'password' => $request->password,   // хэшируется кастом 'hashed' в модели
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('films.index');
    }
}
