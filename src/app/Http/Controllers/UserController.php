<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileRequest;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class UserController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $tab = $request->query('tab') === 'buy' ? 'buy' : 'sell';
        $query = Item::forDisplay($user);

        if ($tab === 'buy') {
            $query->join('purchases', 'purchases.item_id', '=', 'items.id')
                ->where('purchases.user_id', $user->id)
                ->addSelect('purchases.status as purchase_status', 'purchases.price as purchase_price')
                ->latest('purchases.created_at')->orderByDesc('purchases.id');
        } else {
            $query->where('items.user_id', $user->id)
                ->latest('items.created_at')->orderByDesc('items.id');
        }

        $items = $query->paginate(12)->appends(['tab' => $tab]);

        return view('users.show', compact('user', 'items', 'tab'));
    }

    public function edit(Request $request)
    {
        return view('users.edit', ['user' => $request->user()]);
    }

    public function update(ProfileRequest $request)
    {
        $user = $request->user();
        $data = $request->safe()->except('avatar');
        $previous = $user->avatar;
        $path = null;
        try {
            if ($request->hasFile('avatar')) {
                $path = $request->file('avatar')->store('avatars', 'public');
                if (!$path) {
                    throw new \RuntimeException('プロフィール画像を保存できませんでした。');
                }
                $data['avatar'] = basename($path);
            }
            $user->update($data);
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            Log::error('Profile update failed', ['exception_type' => $e::class]);

            return back()->withInput()->with('error', 'プロフィールの保存に失敗しました。');
        }

        if ($path && $previous) {
            Storage::disk('public')->delete('avatars/'.basename($previous));
        }

        return redirect()->route('users.show')->with('success', 'プロフィールを更新しました。');
    }
}
