<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddressRequest;
use App\Http\Requests\PurchaseRequest;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\User;
use App\Services\PurchaseService;
use App\Services\StripeCheckout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class PurchaseController extends Controller
{
    public function __construct(private PurchaseService $purchases) {}

    public function show(Request $request, Item $item)
    {
        if ($error = $this->purchases->unavailable($item, $request->user())) {
            return redirect()->route('items.show', $item)->with('error', $error);
        }

        return view('purchases.show', [
            'item' => $item,
            'cardEnabled' => StripeCheckout::enabled(),
            'paymentMethod' => $request->session()->get("payment_method.{$item->id}"),
        ]);
    }

    public function updatePayment(Request $request, Item $item)
    {
        if ($error = $this->purchases->unavailable($item, $request->user())) {
            return response()->json(['message' => $error], 403);
        }
        try {
            $validated = $request->validate([
                'payment_method' => ['required', 'string', Rule::in(array_keys(Purchase::PAYMENT_METHODS))],
            ], [
                'payment_method.required' => '支払い方法を選択してください',
                'payment_method.in' => '無効な支払い方法です',
            ]);
        } catch (ValidationException $e) {
            return response()->json(['message' => '無効な支払い方法です', 'errors' => $e->errors()], 422);
        }

        $request->session()->put("payment_method.{$item->id}", $validated['payment_method']);

        return response()->json($validated);
    }

    public function store(PurchaseRequest $request, Item $item)
    {
        if ($error = $this->purchases->complete($item, $request->user())) {
            if (!$request->expectsJson() && $request->input('screen') === 'order') {
                return redirect()->route('items.show', $item)->with('error', $error);
            }

            return response()->json(['message' => $error], 403);
        }

        return redirect()->route('purchases.success', $item);
    }

    public function editAddress(Request $request, Item $item)
    {
        if ($error = $this->purchases->unavailable($item, $request->user())) {
            return redirect()->route('items.show', $item)->with('error', $error);
        }

        return view('purchases.address', compact('item'));
    }

    public function updateAddress(AddressRequest $request, Item $item)
    {
        if ($error = $this->purchases->unavailable($item, $request->user())) {
            if (!$request->expectsJson() && $request->input('screen') === 'address') {
                return redirect()->route('items.show', $item)->with('error', $error);
            }

            return response()->json(['message' => $error], 403);
        }
        $request->user()->update($request->validated());

        return $request->wantsJson()
            ? response()->json(['message' => '配送先住所を更新しました。'])
            : redirect()->route('purchases.show', $item)->with('success', '配送先住所を更新しました。');
    }

    public function createSession(Request $request, Item $item, StripeCheckout $stripe)
    {
        $buyer = $request->user();
        if ($error = $this->purchases->unavailable($item, $buyer)) {
            return response()->json(['error' => $error], 403);
        }
        if (!StripeCheckout::enabled()) {
            return response()->json(['error' => 'カード決済のテスト環境が設定されていません。'], 503);
        }
        if (!$buyer->hasShippingAddress()) {
            return response()->json(['error' => '配送先住所を登録してください。'], 422);
        }

        try {
            $session = $stripe->createSession([
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'jpy',
                        'product_data' => ['name' => $item->name],
                        'unit_amount' => $item->price,
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'client_reference_id' => (string) $buyer->id,
                'metadata' => [
                    'item_id' => (string) $item->id,
                    'user_id' => (string) $buyer->id,
                ],
                'success_url' => route('purchases.success', $item).'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('purchases.show', $item),
            ]);

            return response()->json(['id' => $session->id, 'url' => $session->url]);
        } catch (Throwable $e) {
            Log::error('Stripe session creation failed', ['exception_type' => $e::class]);
            return response()->json(['error' => '決済処理の準備中にエラーが発生しました。'], 500);
        }
    }

    public function success(Request $request, Item $item, StripeCheckout $stripe): RedirectResponse
    {
        $buyer = $request->user();
        if ($request->query->has('session_id')) {
            $failure = $this->confirmCard($request->query('session_id'), $item, $buyer, $stripe);
            if ($failure) {
                return $failure;
            }
            $message = 'テスト決済で注文を記録しました。実際の支払いや発送はありません。';
        } else {
            $ordered = $buyer->purchases()->where('item_id', $item->id)
                ->where('payment_method', Purchase::PAYMENT_CONVENIENCE_STORE)
                ->where('status', Purchase::DEMO_ORDERED)->exists();
            if (!$ordered) {
                return $this->unknownOrder($item);
            }
            $message = 'デモ注文を受け付けました。実際の支払いや発送はありません。';
        }

        $request->session()->forget("payment_method.{$item->id}");

        return redirect()->route('items.index')->with('success', $message);
    }

    private function unknownOrder(Item $item): RedirectResponse
    {
        return redirect()->route('items.show', $item)->with('error', 'この注文は確認できません。');
    }

    private function confirmCard(mixed $id, Item $item, User $buyer, StripeCheckout $stripe): ?RedirectResponse
    {
        if (!is_string($id) || !preg_match('/\Acs_test_[a-zA-Z0-9_]{1,240}\z/', $id)) {
            return $this->unknownOrder($item);
        }

        $existing = Purchase::where('stripe_session_id', $id)->first();
        if ($existing) {
            return $existing->matchesCardOrder($id, $item, $buyer) ? null : $this->unknownOrder($item);
        }
        if (!StripeCheckout::enabled()) {
            return $this->unknownOrder($item);
        }

        try {
            $session = $stripe->retrieveSession($id);
        } catch (Throwable $e) {
            Log::error('Stripe session retrieval failed', ['exception_type' => $e::class]);

            return redirect()->route('purchases.show', $item)->with('error', '決済結果の確認に失敗しました。');
        }

        if (($session->id ?? null) !== $id || ($session->payment_status ?? null) !== 'paid'
            || ($session->mode ?? null) !== 'payment' || !filled($session->payment_intent ?? null)
            || !is_string($session->payment_intent) || ($session->client_reference_id ?? null) !== (string) $buyer->id
            || ($session->metadata['item_id'] ?? null) !== (string) $item->id
            || ($session->metadata['user_id'] ?? null) !== (string) $buyer->id) {
            return redirect()->route('purchases.show', $item)->with('error', '決済が確認できません。');
        }

        $error = $this->purchases->complete($item, $buyer, $session);
        if (!$error) {
            return null;
        }

        try {
            $stripe->refund($session->payment_intent, $id);
            $message = $error.' テスト決済の返金手続きを行いました。';
        } catch (Throwable $e) {
            Log::critical('Stripe refund failed', ['item' => $item->id, 'exception_type' => $e::class]);
            $message = $error.' テスト決済の返金処理に失敗しました。';
        }

        return redirect()->route('items.show', $item)->with('error', $message);
    }
}
