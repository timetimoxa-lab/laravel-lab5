<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /** GET /api/user — владелец токена */
    public function me(Request $request): UserResource
    {
        return UserResource::make($request->user()->loadCount('films'));
    }
}
