<?php

namespace App\Http\Controllers;

use App\Http\Requests\CommentRequest;
use App\Models\Item;

class CommentController extends Controller
{
    public function store(CommentRequest $request, Item $item)
    {
        $user = $request->user();
        $comment = $item->comments()->create([
            'user_id' => $user->id,
            'content' => $request->validated('content'),
        ]);

        if (!$request->expectsJson() && $request->input('screen') === 'item') {
            return redirect(route('items.show', $item).'#comments');
        }

        return response()->json([
            'comment' => $comment,
            'comments_count' => $item->comments()->count(),
            'user_name' => $user->name,
            'user_avatar' => $user->avatar ? 'avatars/'.basename($user->avatar) : null,
            'created_at' => $comment->created_at->format('Y/m/d H:i'),
            'content' => $comment->content,
        ]);
    }
}
