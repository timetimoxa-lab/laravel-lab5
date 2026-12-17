<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentLikeController extends Controller
{
    /**
     * Поставить или снять лайк комментарию (toggle).
     * Поддерживает AJAX (возвращает JSON со счётчиком) и обычную отправку формы.
     */
    public function toggle(Request $request, Comment $comment): JsonResponse|RedirectResponse
    {
        $userId = $request->user()->id;

        $result = $comment->likes()->toggle([$userId]);
        $liked = count($result['attached']) > 0;
        $likesCount = $comment->likes()->count();

        if ($request->expectsJson()) {
            return response()->json([
                'liked'       => $liked,
                'likes_count' => $likesCount,
            ]);
        }

        return back();
    }
}
