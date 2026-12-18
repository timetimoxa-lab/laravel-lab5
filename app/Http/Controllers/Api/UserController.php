<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    /** GET /api/user — владелец токена */
    public function me(Request $request): UserResource
    {
        return UserResource::make($request->user()->loadCount(['films', 'friends']));
    }

    /** GET /api/friends — друзья владельца токена */
    public function friends(Request $request): AnonymousResourceCollection
    {
        return UserResource::collection($request->user()->friends()->orderBy('username')->get());
    }
}
