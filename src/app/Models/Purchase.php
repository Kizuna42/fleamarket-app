<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    use HasFactory;

    public const DEMO_ORDERED = 'demo_ordered';
    public const COMPLETED = 'completed';

    // 支払い方法（フロント・サーバー共通の値）
    public const PAYMENT_CONVENIENCE_STORE = 'convenience_store';
    public const PAYMENT_CREDIT_CARD = 'credit_card';

    public const PAYMENT_METHODS = [
        self::PAYMENT_CONVENIENCE_STORE => 'コンビニ払い',
        self::PAYMENT_CREDIT_CARD => 'クレジットカード',
    ];

    protected $fillable = [
        'user_id',
        'item_id',
        'price',
        'status',
        'payment_method',
        'stripe_session_id',
        'postal_code',
        'address',
        'building_name',
    ];

    public function matchesCardOrder(string $sessionId, Item $item, User $buyer): bool
    {
        return $this->stripe_session_id === $sessionId && $this->item_id === $item->id
            && $this->user_id === $buyer->id && $this->status === self::COMPLETED
            && $this->payment_method === self::PAYMENT_CREDIT_CARD;
    }

    // 購入者
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // 購入された商品
    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    // 配送先の完全な住所を取得
    public function getFullAddressAttribute()
    {
        return sprintf(
            '〒%s %s',
            $this->postal_code,
            $this->address
        );
    }
}
