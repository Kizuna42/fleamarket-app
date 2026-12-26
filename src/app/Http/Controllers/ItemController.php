<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExhibitionRequest;
use App\Models\Category;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Throwable;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        $filters = Validator::make($request->query(), [
            'sort' => 'nullable|string|in:newest,low,high',
            'available' => 'nullable|boolean',
            'tab' => 'nullable|string|in:recommend,mylist',
            'search' => 'nullable|string|max:255',
            'category' => 'nullable|integer|min:1',
            'page' => 'nullable|integer|min:1|max:1000000',
        ]);
        if ($filters->fails()) {
            return redirect()->route('items.index')->with('error', '検索条件を確認してください。');
        }

        $params = $filters->validated();
        $tab = $params['tab'] ?? 'recommend';
        $search = $params['search'] ?? '';
        $category = $params['category'] ?? null;
        $sort = $params['sort'] ?? 'newest';
        $available = (bool) ($params['available'] ?? false);
        $viewer = $request->user();
        $query = Item::forDisplay($viewer);

        if ($viewer) {
            $query->where('items.user_id', '!=', $viewer->id);
        }
        if ($tab === 'mylist') {
            $query->whereHas('likes', fn ($likes) => $likes->where('user_id', $viewer?->id));
        }
        if ($search !== '') {
            $literal = strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']);
            $query->whereRaw("items.name LIKE ? ESCAPE '!'", ["%{$literal}%"]);
        }
        if ($category !== null) {
            $query->whereHas('categories', fn ($categories) => $categories->whereKey($category));
        }

        if ($available) {
            $query->where('items.is_sold', false);
        }
        if ($sort === 'low' || $sort === 'high') {
            $query->orderBy('items.price', $sort === 'low' ? 'asc' : 'desc');
        }
        $items = $query->latest('items.created_at')->orderByDesc('items.id')->paginate(12)->appends($params);
        $categories = Category::orderBy('name')->get();

        return view('items.index', compact('items', 'tab', 'search', 'category', 'categories', 'sort', 'available'));
    }

    public function show(Item $item)
    {
        $counts = ['likes'];
        if ($viewer = auth()->user()) {
            $counts['likes as my_likes_count'] = fn ($likes) => $likes->where('user_id', $viewer->id);
        }
        $item->load(['user:id,name,avatar', 'categories', 'comments.user:id,name,avatar'])->loadCount($counts);

        return view('items.show', [
            'item' => $item,
            'likesCount' => $item->likes_count,
            'commentsCount' => $item->comments->count(),
        ]);
    }

    public function create()
    {
        return view('items.create', ['categories' => Category::orderBy('name')->get()]);
    }

    public function store(ExhibitionRequest $request)
    {
        $path = null;

        try {
            $path = $request->file('image')->store('items', 'public');
            if (!$path) {
                throw new \RuntimeException('商品画像を保存できませんでした。');
            }
            $item = DB::transaction(function () use ($request, $path) {
                $item = $request->user()->items()->create([
                    ...$request->safe()->except(['image', 'categories']),
                    'image' => '/storage/'.$path,
                ]);
                $item->categories()->attach($request->validated('categories'));

                return $item;
            });
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            Log::error('Listing creation failed', ['exception_type' => $error::class]);

            return back()->withInput()->with('error', '商品の出品に失敗しました。もう一度お試しください。');
        }

        return redirect()->route('items.show', $item)->with('success', '商品を出品しました。');
    }
}
