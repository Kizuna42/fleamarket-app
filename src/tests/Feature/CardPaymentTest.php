<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Purchase;
use App\Models\User;
use App\Services\StripeCheckout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Stripe\Checkout\Session;
use Tests\TestCase;

/**
 * 支払い方法ごとの購入フロー（Stripe への実通信は StripeCheckout をモックして行わない）
 */
class CardPaymentTest extends TestCase
{
    use RefreshDatabase;

    private $buyer;
    private $seller;
    private $item;

    public function setUp(): void
    {
        parent::setUp();
        config(['services.stripe.secret' => 'sk_test_mock']);

        $this->buyer = User::factory()->create([
            'postal_code' => '1234567',
            'address' => '東京都渋谷区1-2-3',
        ]);
        $this->seller = User::factory()->create();
        $this->item = Item::factory()->create([
            'user_id' => $this->seller->id,
            'is_sold' => false,
            'price' => 3000,
        ]);
    }

    private function paidSession(array $overrides = []): Session
    {
        return Session::constructFrom(array_merge([
            'id' => 'cs_test_123',
            'amount_total' => 3000,
            'currency' => 'jpy',
            'client_reference_id' => (string) $this->buyer->id,
            'mode' => 'payment',
            'payment_status' => 'paid',
            'payment_intent' => 'pi_test_123',
            'metadata' => [
                'item_id' => (string) $this->item->id,
                'user_id' => (string) $this->buyer->id,
            ],
        ], $overrides));
    }

    public function test_購入画面の支払い方法の選択肢はサーバー側の定数と一致する()
    {
        $response = $this->actingAs($this->buyer)->get(route('purchases.show', $this->item));

        $response->assertStatus(200);
        foreach (Purchase::PAYMENT_METHODS as $value => $label) {
            $response->assertSee('value="' . $value . '"', false);
            $response->assertSee($label);
        }
        $response->assertSee(json_encode(route('purchases.create-session', $this->item)), false);
    }

    public function test_カード払いはStripeCheckoutのセッションを作成してURLを返す()
    {
        $this->mock(StripeCheckout::class, function ($mock) {
            $mock->shouldReceive('createSession')
                ->once()
                ->with(Mockery::on(function (array $params) {
                    return $params['mode'] === 'payment'
                        && $params['line_items'][0]['price_data']['currency'] === 'jpy'
                        && $params['line_items'][0]['price_data']['unit_amount'] === 3000
                        && $params['metadata']['item_id'] === (string) $this->item->id
                        && $params['metadata']['user_id'] === (string) $this->buyer->id
                        && $params['success_url'] === route('purchases.success', $this->item) . '?session_id={CHECKOUT_SESSION_ID}'
                        && $params['cancel_url'] === route('purchases.show', $this->item);
                }))
                ->andReturn(Session::constructFrom([
                    'id' => 'cs_test_123',
                    'url' => 'https://checkout.stripe.com/c/pay/cs_test_123',
                ]));
        });

        $response = $this->actingAs($this->buyer)
            ->postJson(route('purchases.create-session', $this->item));

        $response->assertStatus(200)
            ->assertJson([
                'id' => 'cs_test_123',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_123',
            ]);

        // セッション作成の時点では購入は確定しない
        $this->assertDatabaseMissing('purchases', ['item_id' => $this->item->id]);
    }

    public function test_自分の商品や売り切れの商品ではセッションを作成しない()
    {
        $this->mock(StripeCheckout::class, function ($mock) {
            $mock->shouldNotReceive('createSession');
        });

        $this->actingAs($this->seller)
            ->postJson(route('purchases.create-session', $this->item))
            ->assertStatus(403);

        $this->item->update(['is_sold' => true]);

        $this->actingAs($this->buyer)
            ->postJson(route('purchases.create-session', $this->item))
            ->assertStatus(403);
    }

    public function test_Stripeでエラーが起きた場合は500を返す()
    {
        $this->mock(StripeCheckout::class, function ($mock) {
            $mock->shouldReceive('createSession')->once()->andThrow(new \RuntimeException('network error'));
        });

        $this->actingAs($this->buyer)
            ->postJson(route('purchases.create-session', $this->item))
            ->assertStatus(500)
            ->assertJson(['error' => '決済処理の準備中にエラーが発生しました。']);
    }

    public function test_未認証ユーザーはセッションを作成できない()
    {
        $this->post(route('purchases.create-session', $this->item))
            ->assertRedirect('/login');
    }

    public function test_決済完了後に戻ると購入がカード払いで確定する()
    {
        $this->mock(StripeCheckout::class, function ($mock) {
            $mock->shouldReceive('retrieveSession')->once()->with('cs_test_123')->andReturn($this->paidSession());
        });

        $response = $this->actingAs($this->buyer)
            ->get(route('purchases.success', $this->item) . '?session_id=cs_test_123');

        $response->assertRedirect(route('items.index'));
        $this->assertDatabaseHas('purchases', [
            'user_id' => $this->buyer->id,
            'item_id' => $this->item->id,
            'price' => 3000,
            'payment_method' => Purchase::PAYMENT_CREDIT_CARD,
            'stripe_session_id' => 'cs_test_123',
            'postal_code' => '1234567',
        ]);
        $this->assertDatabaseHas('items', ['id' => $this->item->id, 'is_sold' => true]);

        // 再読み込みしても二重に登録されない
        $this->actingAs($this->buyer)
            ->get(route('purchases.success', $this->item) . '?session_id=cs_test_123')
            ->assertRedirect(route('items.index'));
        $this->assertSame(1, Purchase::where('item_id', $this->item->id)->count());
    }

    public function test_決済後に他の購入者が先に購入していた場合は返金して購入を確定しない()
    {
        $otherBuyer = User::factory()->create(['postal_code' => '1234567', 'address' => 'テスト町']);
        $this->actingAs($otherBuyer)
            ->post(route('purchases.store', $this->item), [
                'payment_method' => Purchase::PAYMENT_CONVENIENCE_STORE,
            ]);

        $this->mock(StripeCheckout::class, function ($mock) {
            $mock->shouldReceive('retrieveSession')->once()->andReturn($this->paidSession());
            $mock->shouldReceive('refund')->once()->with('pi_test_123', 'cs_test_123')
                ->andReturn(\Stripe\Refund::constructFrom(['id' => 're_test_123']));
        });

        $this->actingAs($this->buyer)
            ->get(route('purchases.success', $this->item) . '?session_id=cs_test_123')
            ->assertRedirect(route('items.show', $this->item))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('purchases', [
            'user_id' => $this->buyer->id,
            'item_id' => $this->item->id,
        ]);
        $this->assertSame(1, Purchase::where('item_id', $this->item->id)->count());
    }

    public function test_同じ購入者の2つ目の決済セッションは返金する()
    {
        $this->mock(StripeCheckout::class, function ($mock) {
            $mock->shouldReceive('retrieveSession')->once()->with('cs_test_123')->andReturn($this->paidSession());
            $mock->shouldReceive('retrieveSession')->once()->with('cs_test_456')->andReturn($this->paidSession([
                'id' => 'cs_test_456',
                'payment_intent' => 'pi_test_456',
            ]));
            $mock->shouldReceive('refund')->once()->with('pi_test_456', 'cs_test_456')
                ->andReturn(\Stripe\Refund::constructFrom(['id' => 're_test_456']));
        });

        $this->actingAs($this->buyer)
            ->get(route('purchases.success', $this->item) . '?session_id=cs_test_123')
            ->assertRedirect(route('items.index'));

        $this->actingAs($this->buyer)
            ->get(route('purchases.success', $this->item) . '?session_id=cs_test_456')
            ->assertRedirect(route('items.show', $this->item))
            ->assertSessionHas('error');

        $this->assertSame(1, Purchase::where('item_id', $this->item->id)->count());
        $this->assertDatabaseHas('purchases', ['item_id' => $this->item->id, 'stripe_session_id' => 'cs_test_123']);
    }

    public function test_未払いのセッションでは購入が確定しない()
    {
        $this->mock(StripeCheckout::class, function ($mock) {
            $mock->shouldReceive('retrieveSession')->once()->andReturn($this->paidSession(['payment_status' => 'unpaid']));
        });

        $this->actingAs($this->buyer)
            ->get(route('purchases.success', $this->item) . '?session_id=cs_test_123')
            ->assertRedirect(route('purchases.show', $this->item));

        $this->assertDatabaseMissing('purchases', ['item_id' => $this->item->id]);
        $this->assertDatabaseHas('items', ['id' => $this->item->id, 'is_sold' => false]);
    }

    public function test_他人の決済セッションでは購入が確定しない()
    {
        $other = User::factory()->create();
        $this->mock(StripeCheckout::class, function ($mock) use ($other) {
            $mock->shouldReceive('retrieveSession')->once()->andReturn($this->paidSession([
                'metadata' => ['item_id' => (string) $this->item->id, 'user_id' => (string) $other->id],
            ]));
        });

        $this->actingAs($this->buyer)
            ->get(route('purchases.success', $this->item) . '?session_id=cs_test_123')
            ->assertRedirect(route('purchases.show', $this->item));

        $this->assertDatabaseMissing('purchases', ['item_id' => $this->item->id]);
    }

    public function test_別の商品の決済セッションでは購入が確定しない()
    {
        $otherItem = Item::factory()->create(['user_id' => $this->seller->id]);
        $this->mock(StripeCheckout::class, function ($mock) use ($otherItem) {
            $mock->shouldReceive('retrieveSession')->once()->andReturn($this->paidSession([
                'metadata' => ['item_id' => (string) $otherItem->id, 'user_id' => (string) $this->buyer->id],
            ]));
        });

        $this->actingAs($this->buyer)
            ->get(route('purchases.success', $this->item) . '?session_id=cs_test_123')
            ->assertRedirect(route('purchases.show', $this->item));

        $this->assertDatabaseMissing('purchases', ['item_id' => $this->item->id]);
    }

    public function test_カード払いを決済なしで購入確定することはできない()
    {
        $this->mock(StripeCheckout::class, function ($mock) {
            $mock->shouldNotReceive('createSession');
            $mock->shouldNotReceive('retrieveSession');
        });

        $this->actingAs($this->buyer)
            ->from(route('purchases.show', $this->item))
            ->post(route('purchases.store', $this->item), [
                'payment_method' => Purchase::PAYMENT_CREDIT_CARD,
            ])
            ->assertRedirect(route('purchases.show', $this->item))
            ->assertSessionHasErrors('payment_method');

        $this->assertDatabaseMissing('purchases', ['item_id' => $this->item->id]);
        $this->assertDatabaseHas('items', ['id' => $this->item->id, 'is_sold' => false]);
    }

    public function test_コンビニ払いは購入ボタンで購入が確定する()
    {
        $this->actingAs($this->buyer)
            ->post(route('purchases.store', $this->item), [
                'payment_method' => Purchase::PAYMENT_CONVENIENCE_STORE,
            ])
            ->assertRedirect(route('purchases.success', $this->item));

        $this->assertDatabaseHas('purchases', [
            'user_id' => $this->buyer->id,
            'item_id' => $this->item->id,
            'payment_method' => Purchase::PAYMENT_CONVENIENCE_STORE,
        ]);
    }

    public function test_支払い方法の更新はサーバー側の定数の値を受け付ける()
    {
        foreach (array_keys(Purchase::PAYMENT_METHODS) as $method) {
            $this->actingAs($this->buyer)
                ->post(route('purchases.update-payment', $this->item), ['payment_method' => $method])
                ->assertStatus(200)
                ->assertJson(['payment_method' => $method]);
        }

        // 旧フロントの値は受け付けない
        $this->actingAs($this->buyer)
            ->post(route('purchases.update-payment', $this->item), ['payment_method' => 'credit'])
            ->assertStatus(422);
    }

    public function test_決済確認中に価格が変わった場合は再取得して返金する(): void
    {
        $gateway = $this->mock(StripeCheckout::class);
        $gateway->shouldReceive('retrieveSession')->once()->andReturnUsing(function () {
            $this->item->update(['price' => 4000]);

            return $this->paidSession();
        });
        $gateway->shouldReceive('refund')->once()->with('pi_test_123', 'cs_test_123')
            ->andReturn(\Stripe\Refund::constructFrom(['id' => 're_test_123']));

        $this->actingAs($this->buyer)
            ->get(route('purchases.success', $this->item).'?session_id=cs_test_123')
            ->assertRedirect(route('items.show', $this->item))
            ->assertSessionHas('error', fn ($message) => str_contains($message, '返金手続き'));
        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseHas('items', ['id' => $this->item->id, 'price' => 4000, 'is_sold' => false]);
    }

    public function test_返金失敗を成功として知らせない(): void
    {
        $this->item->update(['is_sold' => true]);
        $gateway = $this->mock(StripeCheckout::class);
        $gateway->shouldReceive('retrieveSession')->once()->andReturn($this->paidSession());
        $gateway->shouldReceive('refund')->once()->andThrow(new \RuntimeException('test failure'));

        $this->actingAs($this->buyer)
            ->get(route('purchases.success', $this->item).'?session_id=cs_test_123')
            ->assertSessionMissing('success')
            ->assertSessionHas('error', fn ($message) => str_contains($message, '返金処理に失敗'));
        $this->assertDatabaseCount('purchases', 0);
    }
}
