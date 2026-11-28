<?php

namespace App\Http\Controllers;

use App\Models\Film;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeedController extends Controller
{
  
    public function __invoke(Request $request): View
    {
        $friendIds = $request->user()->friends()->pluck('users.id');

        $films = Film::with(['user', 'awards'])
            ->whereIn('user_id', $friendIds)
            ->orderByDesc('created_at')
            ->get();

        return view('feed.index', compact('films'));
    }
}
