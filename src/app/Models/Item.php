<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'brand_name',
        'description',
        'price',
        'image',
        'condition',
        'user_id',
        'is_sold',
    ];

    protected $casts = [
        'is_sold' => 'boolean',
        'price' => 'integer',
    ];

    // 商品状態の定数
    const CONDITION_GOOD = 'good';
    const CONDITION_FAIR = 'fair';
    const CONDITION_POOR = 'poor';

    // 商品状態の表示名
    const CONDITION_NAMES = [
        self::CONDITION_GOOD => '目立った傷や汚れなし',
        self::CONDITION_FAIR => 'やや傷や汚れあり',
        self::CONDITION_POOR => '状態が悪い',
    ];

    // リレーション
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 商品に関連するカテゴリーを取得
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function categories()
    {
        return $this->belongsToMany(Category::class, 'item_category');
    }

    public function likes()
    {
        return $this->hasMany(Like::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class)->orderBy('created_at', 'desc');
    }

    // アクセサ
    public function getConditionNameAttribute()
    {
        return self::CONDITION_NAMES[$this->condition] ?? $this->condition;
    }

    public function scopeForDisplay(Builder $query, ?User $viewer): void
    {
        $query->with(['user', 'categories'])->withCount('likes');
        if ($viewer) {
            $query->withMax([
                'likes as liked_by_user_id' => fn ($likes) => $likes->where('user_id', $viewer->id),
            ], 'user_id');
        }
    }

    public function isLikedBy(?User $user): bool
    {
        if (!$user) {
            return false;
        }
        if (array_key_exists('liked_by_user_id', $this->attributes) && $user->is(auth()->user())) {
            return (int) $this->liked_by_user_id === $user->id;
        }

        return $this->likes()->where('user_id', $user->id)->exists();
    }
}
