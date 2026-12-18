<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /api/comments/{id}/like — поставить/снять лайк.
 * Маршрут подключается только если в проекте есть система лайков (Comment::likes()).
 */
class CommentLikeController extends Controller
{
    public function toggle(Request $request, Comment $comment): JsonResponse
    {
        $result = $comment->likes()->toggle($request->user()->id);

        return response()->json([
            'liked'       => count($result['attached']) > 0,
            'likes_count' => $comment->likes()->count(),
        ]);
    }
}
