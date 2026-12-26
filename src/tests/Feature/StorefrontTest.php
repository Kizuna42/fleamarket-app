<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_can_compare_price_and_condition_before_signing_in(): void
    {
        $item = Item::factory()->create(['name' => '革のバッグ', 'price' => 12600, 'condition' => 'fair']);
        $this->get('/')->assertOk()->assertSee('革のバッグ')->assertSee('12,600')
            ->assertSee($item->condition_name)->assertDontSee('cdn.jsdelivr.net')
            ->assertSee(route('items.show', $item));
        $this->get('/?search=ポット')->assertSee('条件に合う商品がありません')->assertSee('条件をクリア');
        $this->get('/?tab=mylist')->assertSee('ログインしてマイリストを見る');
    }

    public function test_grid_keeps_like_state_without_loading_detail_relations(): void
    {
        $viewer = User::factory()->create();
        $item = Item::factory()->create();
        $item->likes()->create(['user_id' => $viewer->id]);

        $response = $this->actingAs($viewer)->get('/?tab=mylist')->assertOk();
        $card = $response->viewData('items')->sole();
        $this->assertTrue($card->is($item));
        $this->assertTrue($card->isLikedBy($viewer));
        $this->assertSame(1, (int) $card->likes_count);
        $this->assertFalse($card->relationLoaded('user'));
        $this->assertFalse($card->relationLoaded('categories'));
    }

    public function test_detail_shares_the_like_query_for_total_and_viewer_state(): void
    {
        $other = User::factory()->create();
        $viewer = User::factory()->create();
        $item = Item::factory()->create();
        $item->likes()->create(['user_id' => $other->id]);
        $url = route('items.show', $item);

        $this->get($url)->assertOk()->assertSee('いいね 1');
        $this->actingAs($viewer);
        foreach ([false, true] as $liked) {
            if ($liked) {
                $item->likes()->create(['user_id' => $viewer->id]);
            }
            $db = $item->getConnection();
            $db->flushQueryLog();
            $db->enableQueryLog();
            try {
                $response = $this->get($url)->assertOk();
            } finally {
                $db->disableQueryLog();
            }
            $response->assertSee('aria-pressed="'.($liked ? 'true' : 'false').'"', false)
                ->assertSee('<span data-count>'.($liked ? 2 : 1).'</span>', false);
            $queries = collect($db->getQueryLog())->filter(fn ($query) => str_contains($query['query'], 'likes'));
            $this->assertCount(1, $queries);
        }
    }

    public function test_detail_loads_only_display_attributes_for_seller_and_commenter(): void
    {
        $seller = User::factory()->create(['name' => '出品者', 'avatar' => null]);
        $author = User::factory()->create(['name' => '質問者', 'avatar' => 'profile.jpg']);
        $item = Item::factory()->for($seller)->create();
        $item->comments()->create(['user_id' => $author->id, 'content' => '付属品はありますか？']);

        $response = $this->get(route('items.show', $item))->assertOk()
            ->assertSee($seller->name)->assertSee($author->name)->assertSee('profile.jpg');
        $detail = $response->viewData('item');
        foreach ([$detail->user, $detail->comments->sole()->user] as $person) {
            $this->assertEqualsCanonicalizing(['id', 'name', 'avatar'], array_keys($person->getAttributes()));
        }
    }

    public function test_only_available_items_have_a_purchase_action(): void
    {
        $buyer = User::factory()->create();
        $item = Item::factory()->create();
        $this->actingAs($buyer)->get(route('items.show', $item))
            ->assertOk()->assertSee('購入手続きへ');
        $this->actingAs($item->user)->get(route('items.show', $item))
            ->assertDontSee('購入手続きへ')->assertSee('出品中の商品です');
        $item->update(['is_sold' => true]);
        $this->actingAs($buyer)->get(route('items.show', $item))
            ->assertDontSee('購入手続きへ')->assertSee('売り切れ');
    }

    public function test_checkout_explains_demo_and_shows_missing_address_without_paid_option(): void
    {
        config(['services.stripe.secret' => null]);
        $buyer = User::factory()->create(['address' => null, 'postal_code' => null]);
        $item = Item::factory()->create();
        $this->actingAs($buyer)->get(route('purchases.show', $item))
            ->assertOk()->assertSee('実際の支払いや発送はありません')
            ->assertSee('配送先を登録')->assertSee('テスト環境が未設定')
            ->assertDontSee('id="place-order"', false);
    }

    public function test_forms_return_to_the_listing_or_comment_list_without_javascript(): void
    {
        $item = Item::factory()->create();
        $user = User::factory()->create();
        $this->actingAs($user)->from('/')->post(route('items.like.toggle', $item), ['screen' => 'catalogue'])
            ->assertRedirect('/');
        $this->get('/?tab=mylist')->assertSee($item->name);
        $this->post(route('items.comments.store', $item), ['screen' => 'item', 'content' => '箱はありますか？'])
            ->assertRedirect(route('items.show', $item).'#comments');
        $this->get(route('items.show', $item))->assertSee('箱はありますか？');
    }

    public function test_invalid_comments_return_to_the_product_with_a_readable_error(): void
    {
        $item = Item::factory()->create();
        $url = route('items.show', $item);
        $this->actingAs(User::factory()->create())->from($url)
            ->post(route('items.comments.store', $item), ['screen' => 'item', 'content' => '  '])
            ->assertRedirect($url.'#comments')->assertSessionHasErrors('content');
        $this->get($url)->assertSee('コメントを入力してください');
        $this->postJson(route('items.comments.store', $item), ['screen' => 'item', 'content' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors('content');
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_favorite_action_on_page_two_keeps_the_page_but_filter_changes_do_not(): void
    {
        $buyer = User::factory()->create();
        $item = Item::factory()->create(['price' => 20000]);
        Item::factory(12)->create(['price' => 3000]);
        $params = ['tab' => 'recommend', 'sort' => 'low', 'page' => 2];
        $action = route('items.like.toggle', ['item' => $item] + $params);
        $this->actingAs($buyer)->get(route('items.index', $params))
            ->assertOk()->assertSee('action="'.e($action).'"', false)
            ->assertDontSee('name="page"', false);
        $this->post($action, ['screen' => 'catalogue'])->assertRedirect(route('items.index', $params));
    }

    public function test_price_sort_and_available_filter_are_applied_together(): void
    {
        Item::factory()->create(['name' => 'てぬぐい', 'price' => 500, 'is_sold' => false]);
        Item::factory()->create(['name' => 'やかん', 'price' => 3000, 'is_sold' => false]);
        Item::factory()->create(['name' => '売切の湯呑み', 'price' => 200, 'is_sold' => true]);
        $this->get('/?sort=low&available=1')->assertOk()->assertSeeInOrder(['てぬぐい', 'やかん'])
            ->assertDontSee('売切の湯呑み');
        $this->get('/?sort=high')->assertOk()->assertSeeInOrder(['やかん', 'てぬぐい', '売切の湯呑み']);
        $this->get('/?sort=unrecognized')->assertRedirect('/')->assertSessionHas('error');
    }
}
