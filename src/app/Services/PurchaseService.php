<?php

namespace App\Services;

use App\Models\Item;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Stripe\Checkout\Session;

class PurchaseService
{
    public function unavailable(Item $item, User $buyer): ?string
    {
        if ($item->user_id === $buyer->id) {
            return '自分の出品した商品は購入できません。';
        }
        if ($item->is_sold || Purchase::where('item_id', $item->id)->exists()) {
            return 'この商品は既に売り切れです。';
        }

        return null;
    }

    public function complete(Item $item, User $buyer, ?Session $payment = null): ?string
    {
        return DB::transaction(function () use ($item, $buyer, $payment) {
            $locked = Item::lockForUpdate()->findOrFail($item->id);

            // 同じセッションの同時帰着は、先行処理が確定した本人の同じ注文だけを成功とする。
            if ($payment && Purchase::where('stripe_session_id', $payment->id)->first()
                ?->matchesCardOrder($payment->id, $locked, $buyer)) {
                return null;
            }
            if ($reason = $this->unavailable($locked, $buyer)) {
                return $reason;
            }
            if ($payment && (($payment->currency ?? null) !== 'jpy' || ($payment->amount_total ?? null) !== $locked->price)) {
                return '決済金額または通貨が商品価格と一致しません。';
            }
            if (!$buyer->hasShippingAddress()) {
                if (!$payment) {
                    throw ValidationException::withMessages(['address' => '配送先住所を登録してください。']);
                }

                return '配送先住所を登録してください。';
            }

            $buyer->purchases()->create([
                'item_id' => $locked->id,
                'price' => $locked->price,
                'payment_method' => $payment ? Purchase::PAYMENT_CREDIT_CARD : Purchase::PAYMENT_CONVENIENCE_STORE,
                'stripe_session_id' => $payment?->id,
                ...$buyer->only('postal_code', 'address', 'building_name'),
                'status' => $payment ? Purchase::COMPLETED : Purchase::DEMO_ORDERED,
            ]);
            $locked->update(['is_sold' => true]);

            return null;
        }, 3);
    }
}
