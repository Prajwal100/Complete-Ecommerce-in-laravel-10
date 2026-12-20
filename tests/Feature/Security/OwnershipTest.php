<?php

namespace Tests\Feature\Security;

use App\Models\Cart;
use App\Models\Post;
use App\Models\PostComment;
use App\Models\ProductReview;
use App\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** High 6 and 7: other users' carts, wishlists, orders, reviews and comments. */
class OwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_rows_of_other_users_cannot_be_changed_or_removed(): void
    {
        $victim = $this->customer();
        $cart = $this->cartRow($victim, $this->product(), 1);
        $me = $this->customer();

        $this->get("/cart-delete/{$cart->id}")->assertStatus(405); // no more GET deletes
        $this->delete("/cart-delete/{$cart->id}")->assertRedirect(route('login.form'));
        $this->actingAs($me)->delete("/cart-delete/{$cart->id}");
        $this->actingAs($me)->post('/cart-update', ['quant' => [5], 'qty_id' => [$cart->id]]);

        $this->assertSame(1, $cart->fresh()->quantity);

        $this->actingAs($victim)->delete("/cart-delete/{$cart->id}");
        $this->assertNull($cart->fresh());
    }

    public function test_wishlist_rows_of_other_users_cannot_be_removed(): void
    {
        $victim = $this->customer();
        $product = $this->product();
        $row = Wishlist::create(['user_id' => $victim->id, 'product_id' => $product->id, 'price' => 1, 'amount' => 1, 'quantity' => 1]);

        $this->get("/wishlist-delete/{$row->id}")->assertStatus(405);
        $this->actingAs($this->customer())->delete("/wishlist-delete/{$row->id}");
        $this->assertNotNull($row->fresh());
    }

    public function test_orders_of_other_users_cannot_be_seen_or_deleted(): void
    {
        $order = $this->order($this->customer());
        $me = $this->customer();

        $this->actingAs($me)->get("/user/order/show/{$order->id}")->assertNotFound();
        $this->actingAs($me)->delete("/user/order/delete/{$order->id}")->assertNotFound();
        $this->assertNotNull($order->fresh());
    }

    public function test_reviews_and_comments_of_other_users_cannot_be_edited_or_deleted(): void
    {
        $victim = $this->customer();
        $review = ProductReview::create(['user_id' => $victim->id, 'product_id' => $this->product()->id, 'rate' => 5, 'review' => 'Mine', 'status' => 'active']);
        $catId = DB::table('post_categories')->insertGetId(['title' => 'N', 'slug' => 'n', 'status' => 'active']);
        $post = Post::create(['title' => 'P', 'slug' => 'p', 'summary' => 's', 'description' => 'd', 'post_cat_id' => $catId, 'status' => 'active', 'photo' => '/x.jpg']);
        $comment = PostComment::create(['user_id' => $victim->id, 'post_id' => $post->id, 'comment' => 'Mine', 'status' => 'active']);
        $me = $this->customer();

        $this->actingAs($me)->get("/user/user-review/edit/{$review->id}")->assertNotFound();
        $this->actingAs($me)->patch("/user/user-review/update/{$review->id}", ['review' => 'x'])->assertNotFound();
        $this->actingAs($me)->delete("/user/user-review/delete/{$review->id}")->assertNotFound();
        $this->actingAs($me)->get("/user/user-post/comment/edit/{$comment->id}")->assertNotFound();
        $this->actingAs($me)->patch("/user/user-post/comment/udpate/{$comment->id}", ['comment' => 'x'])->assertNotFound();
        $this->actingAs($me)->delete("/user/user-post/comment/delete/{$comment->id}")->assertNotFound();

        $this->assertSame('Mine', $review->fresh()->review);
        $this->assertSame('Mine', $comment->fresh()->comment);
    }

    public function test_customer_cannot_change_status_of_own_review(): void
    {
        $me = $this->customer();
        $review = ProductReview::create(['user_id' => $me->id, 'product_id' => $this->product()->id, 'rate' => 5, 'review' => 'Mine', 'status' => 'inactive']);

        $this->actingAs($me)->patch("/user/user-review/update/{$review->id}", ['review' => 'Edited', 'status' => 'active', 'user_id' => 999]);

        $review->refresh();
        $this->assertSame('Edited', $review->review);
        $this->assertSame('inactive', $review->status);
        $this->assertSame($me->id, (int) $review->user_id);
    }

    public function test_cart_pages_need_a_real_login_not_a_session_flag(): void
    {
        $this->withSession(['user' => 'someone@example.com'])->get('/cart')->assertRedirect(route('login.form'));
        $this->withSession(['user' => 'someone@example.com'])->get('/checkout')->assertRedirect(route('login.form'));
    }

    public function test_inactive_account_is_signed_out(): void
    {
        $user = $this->customer();
        $user->forceFill(['status' => 'inactive'])->save();

        $this->actingAs($user)->get('/cart')->assertRedirect(route('login.form'));
        $this->assertGuest();
    }

    public function test_logout_is_post_only(): void
    {
        $this->actingAs($this->customer())->get('/user/logout')->assertStatus(405);
        $this->post('/user/logout')->assertRedirect(route('home'));
        $this->assertGuest();
    }
}
