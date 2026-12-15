<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\User;
use App\Services\StripeCheckout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Stripe\Checkout\Session;
use Stripe\Refund;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;
    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.stripe.secret' => 'sk_test_mock']);
        $this->buyer = User::factory()->create(['postal_code' => '1234567', 'address' => 'テスト町']);
        $this->item = Item::factory()->create(['name' => '時計', 'price' => 3000]);
        $this->actingAs($this->buyer);
    }

    public function test_success_requires_a_matching_order(): void
    {
        $this->get(route('purchases.success', $this->item))
            ->assertSessionMissing('success')->assertSessionHas('error');

        Purchase::factory()->create(['item_id' => $this->item->id]);
        $this->get(route('purchases.success', $this->item))
            ->assertSessionMissing('success')->assertSessionHas('error');
    }

    public function test_paid_session_cannot_be_replayed_for_another_item(): void
    {
        Purchase::factory()->create(['user_id' => $this->buyer->id, 'stripe_session_id' => 'cs_test_abc']);
        $this->mock(StripeCheckout::class)->shouldNotReceive('retrieveSession');
        $this->get(route('purchases.success', $this->item).'?session_id=cs_test_abc')
            ->assertSessionMissing('success')->assertSessionHas('error');
    }

    public function test_paid_incorrect_totals_or_currencies_are_refunded_without_a_sale(): void
    {
        $gateway = $this->mock(StripeCheckout::class);
        foreach ([[2999, 'jpy'], [3000, 'usd']] as $n => [$total, $currency]) {
            $id = "cs_test_$n";
            $gateway->shouldReceive('retrieveSession')->once()->with($id)->andReturn(Session::constructFrom([
                'id' => $id, 'payment_status' => 'paid', 'payment_intent' => "pi_test_$n",
                'amount_total' => $total, 'currency' => $currency, 'mode' => 'payment',
                'client_reference_id' => (string) $this->buyer->id,
                'metadata' => ['user_id' => (string) $this->buyer->id, 'item_id' => (string) $this->item->id],
            ]));
            $gateway->shouldReceive('refund')->once()->with("pi_test_$n", $id)
                ->andReturn(Refund::constructFrom(['id' => "re_test_$n"]));
            $this->get(route('purchases.success', $this->item).'?session_id='.$id)
                ->assertSessionMissing('success')->assertSessionHas('error');
            $this->assertDatabaseCount('purchases', 0);
            $this->assertFalse($this->item->fresh()->is_sold);
        }
    }

    public function test_unconfigured_card_checkout_does_not_contact_stripe(): void
    {
        config(['services.stripe.secret' => null]);
        $this->mock(StripeCheckout::class)->shouldNotReceive('createSession');
        $this->postJson(route('purchases.create-session', $this->item))->assertStatus(503);
    }

    public function test_checkout_requires_shipping_details(): void
    {
        $this->buyer->update(['postal_code' => null, 'address' => null]);
        $this->post(route('purchases.store', $this->item), ['payment_method' => 'convenience_store'])
            ->assertSessionHasErrors(['address']);
        $this->assertDatabaseCount('purchases', 0);
        $this->assertFalse($this->item->fresh()->is_sold);
    }

    public function test_sold_item_cannot_change_shipping_or_payment(): void
    {
        $this->item->update(['is_sold' => true]);
        $this->postJson(route('purchases.address.store', $this->item), ['postal_code' => '2222222', 'address' => '変更'])
            ->assertForbidden();
        $this->assertSame('テスト町', $this->buyer->fresh()->address);
        $this->postJson(route('purchases.update-payment', $this->item), ['payment_method' => 'credit_card'])
            ->assertForbidden();
    }

    public function test_likes_render_without_per_item_queries(): void
    {
        Item::factory(11)->create();
        $this->buyer->likedItems()->attach($this->item);
        $items = $this->get('/')->assertOk()->viewData('items');
        $this->assertCount(12, $items);
        DB::enableQueryLog();
        foreach ($items as $item) {
            $liked = $item->is($this->item);
            $this->assertSame($liked, $item->isLikedBy($this->buyer));
            $this->assertSame((int) $liked, $item->likes_count);
        }
        $this->assertCount(0, DB::getQueryLog());
    }

    public function test_search_treats_zero_and_wildcards_as_literal_characters(): void
    {
        Item::factory()->create(['name' => '50%_off']);
        foreach (['0', '%', '_'] as $term) {
            $this->get(route('items.index', ['search' => $term]))->assertOk()
                ->assertSee('50%_off')->assertDontSee('時計');
        }
    }

    public function test_filters_and_favorite_tab_survive_pagination(): void
    {
        $category = Category::factory()->create();
        $items = Item::factory(13)->create(['name' => '本']);
        foreach ($items as $item) {
            $item->categories()->attach($category);
        }
        $this->buyer->likedItems()->attach($items);
        $filters = ['tab' => 'mylist', 'category' => $category->id, 'search' => '本'];
        $page = $this->get(route('items.index', $filters))->assertOk()->viewData('items');
        parse_str(parse_url($page->nextPageUrl(), PHP_URL_QUERY), $params);
        $this->assertEquals($filters + ['page' => 2], $params);
        $this->assertCount(1, $this->get($page->nextPageUrl())->viewData('items'));
    }

    public function test_uploads_with_the_same_name_are_independent_without_a_brand(): void
    {
        Storage::fake('public');
        $category = Category::factory()->create();
        $this->freezeTime();
        foreach (['A', 'B'] as $name) {
            $this->post('/sell', [
                'name' => $name, 'description' => '説明', 'price' => 123, 'condition' => 'good',
                'categories' => [$category->id], 'image' => UploadedFile::fake()->image('test.jpg'),
            ])->assertSessionHas('success');
        }
        $this->assertCount(2, Storage::disk('public')->allFiles('items'));
        $this->assertCount(2, $this->buyer->items()->distinct()->pluck('image'));
    }

    public function test_seeding_twice_does_not_touch_the_first_user_or_duplicate_inventory(): void
    {
        $this->seed();
        $this->seed();
        $this->assertDatabaseCount('categories', 14);
        $this->assertDatabaseCount('items', 11);
        $this->assertSame(0, $this->buyer->items()->count());
    }

    public function test_demo_order_uses_server_price_and_address_and_has_a_distinct_state(): void
    {
        $this->post(route('purchases.store', $this->item), [
            'payment_method' => Purchase::PAYMENT_CONVENIENCE_STORE,
            'price' => 1, 'user_id' => $this->item->user_id, 'address' => '別の住所',
        ])->assertRedirect(route('purchases.success', $this->item));
        $this->get(route('purchases.success', $this->item))->assertRedirect(route('items.index'))
            ->assertSessionHas('success', fn ($message) => str_contains($message, 'デモ注文'));
        $this->buyer->update(['address' => '変更後']);
        $this->assertDatabaseHas('purchases', [
            'item_id' => $this->item->id, 'user_id' => $this->buyer->id, 'price' => 3000,
            'address' => 'テスト町', 'status' => 'demo_ordered', 'stripe_session_id' => null,
        ]);
        $this->actingAs($this->item->user)->get('/mypage?tab=buy')->assertDontSee('時計');
    }

    public function test_existing_order_blocks_a_second_sale_even_with_stale_stock(): void
    {
        Purchase::factory()->create(['item_id' => $this->item->id]);
        $this->post(route('purchases.store', $this->item), ['payment_method' => 'convenience_store'])
            ->assertForbidden();
        $this->assertDatabaseCount('purchases', 1);
        $this->get(route('purchases.show', $this->item))->assertRedirect(route('items.show', $this->item));
    }

    public function test_payment_selection_is_scoped_to_one_item(): void
    {
        $this->postJson(route('purchases.update-payment', $this->item), ['payment_method' => 'credit_card'])
            ->assertOk();
        $this->get(route('purchases.show', $this->item))->assertViewHas('paymentMethod', 'credit_card');
        $this->assertNull($this->get(route('purchases.show', Item::factory()->create()))
            ->assertOk()->viewData('paymentMethod'));
    }

    public function test_invalid_filters_are_rejected_and_cannot_break_pagination(): void
    {
        foreach (['search' => ['時計'], 'category' => -1, 'page' => 'abc', 'tab' => 'other'] as $field => $value) {
            $this->get(route('items.index', [$field => $value]))
                ->assertRedirect(route('items.index'))->assertSessionHas('error');
        }
    }

    public function test_profile_upload_and_validation_keep_the_prior_image_on_rejection(): void
    {
        Storage::fake('public');
        $profile = ['name' => '注文者', 'postal_code' => '0000001', 'address' => 'テスト町'];
        $this->put(route('users.update'), $profile + ['avatar' => UploadedFile::fake()->image('file.png')])
            ->assertRedirect(route('users.show'));
        $avatar = $this->buyer->fresh()->avatar;
        Storage::disk('public')->assertExists('avatars/'.$avatar);
        $this->put(route('users.update'), ['postal_code' => 'abcdefg', 'avatar' => UploadedFile::fake()->image('new.png')] + $profile)
            ->assertSessionHasErrors('postal_code');
        $this->assertSame($avatar, $this->buyer->fresh()->avatar);
        Storage::disk('public')->assertExists('avatars/'.$avatar);
    }

    public function test_invalid_listing_creates_no_file_or_item(): void
    {
        Storage::fake('public');
        $category = Category::factory()->create();
        $this->post('/sell', [
            'name' => '商品', 'price' => 100000000, 'description' => str_repeat('あ', 5001),
            'categories' => [$category->id, $category->id], 'condition' => 'unknown',
            'image' => UploadedFile::fake()->image('file.jpg')->size(2049),
        ])->assertSessionHasErrors(['price', 'description', 'condition', 'categories.0', 'image']);
        $this->assertDatabaseCount('items', 1);
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_card_session_must_match_reference_and_session_id(): void
    {
        $gateway = $this->mock(StripeCheckout::class);
        $gateway->shouldNotReceive('refund');
        foreach ([['id' => 'cs_test_other'], ['client_reference_id' => '0'], ['mode' => 'setup']] as $override) {
            $gateway->shouldReceive('retrieveSession')->once()->with('cs_test_1')
                ->andReturn(Session::constructFrom($override + [
                    'id' => 'cs_test_1', 'payment_status' => 'paid', 'payment_intent' => 'pi_test_1',
                    'amount_total' => 3000, 'currency' => 'jpy', 'mode' => 'payment',
                    'client_reference_id' => (string) $this->buyer->id,
                    'metadata' => ['user_id' => (string) $this->buyer->id, 'item_id' => (string) $this->item->id],
                ]));
            $this->get(route('purchases.success', $this->item).'?session_id=cs_test_1')
                ->assertSessionMissing('success')->assertSessionHas('error');
            $this->assertDatabaseCount('purchases', 0);
        }
    }

    public function test_comments_return_actionable_japanese_errors(): void
    {
        $this->postJson(route('items.comments.store', $this->item), ['content' => ' '])
            ->assertUnprocessable()->assertJsonPath('errors.content.0', 'コメントを入力してください');
    }
}
