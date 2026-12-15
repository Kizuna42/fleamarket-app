<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LikeController extends Controller
{
    public function toggle(Request $request, Item $item)
    {
        $state = DB::transaction(function () use ($request, $item) {
            $locked = Item::lockForUpdate()->findOrFail($item->id);
            $user = $request->user();
            $liked = $locked->isLikedBy($user);

            if ($liked) {
                $locked->likes()->where('user_id', $user->id)->delete();
            } else {
                $locked->likes()->create(['user_id' => $user->id]);
            }

            return ['is_liked' => !$liked, 'likes_count' => $locked->likes()->count()];
        }, 3);

        if (!$request->expectsJson() && $request->input('screen') === 'catalogue') {
            $filters = $request->only(['search', 'tab', 'category', 'available', 'sort', 'page']);

            return redirect()->route('items.index', $filters);
        }
        if (!$request->expectsJson() && $request->input('screen') === 'item') {
            return redirect()->route('items.show', $item);
        }

        return response()->json($state);
    }
}
