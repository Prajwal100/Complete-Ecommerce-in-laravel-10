<?php

namespace Tests\Feature\Security;

use App\Models\Post;
use App\Models\PostComment;
use App\Models\ProductReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Critical 3: review and comment management was open to guests. */
class ReviewCommentAdminAccessTest extends TestCase
{
    use RefreshDatabase;

    private function review(): ProductReview
    {
        return ProductReview::create([
            'user_id' => $this->customer()->id, 'product_id' => $this->product()->id,
            'rate' => 5, 'review' => 'Great', 'status' => 'active',
        ]);
    }

    private function comment(): PostComment
    {
        $catId = DB::table('post_categories')->insertGetId(['title' => 'News', 'slug' => 'news', 'status' => 'active']);
        $post = Post::create(['title' => 'Hello', 'slug' => 'hello', 'summary' => 's', 'description' => 'd', 'post_cat_id' => $catId, 'status' => 'active', 'photo' => '/x.jpg']);

        return PostComment::create(['user_id' => $this->customer()->id, 'post_id' => $post->id, 'comment' => 'Hi', 'status' => 'active']);
    }

    public function test_old_public_resource_urls_are_gone(): void
    {
        $review = $this->review();

        $this->get('/review')->assertNotFound();
        $this->get("/review/{$review->id}/edit")->assertNotFound();
        $this->delete("/review/{$review->id}")->assertStatus(404);
        $this->get('/comment')->assertNotFound();
        $this->assertNotNull($review->fresh());
    }

    public function test_guests_and_customers_cannot_manage_reviews_or_comments(): void
    {
        $review = $this->review();
        $comment = $this->comment();

        $this->get('/admin/review')->assertRedirect();
        $this->patch("/admin/review/{$review->id}", ['status' => 'inactive', 'review' => 'x'])->assertRedirect();
        $this->delete("/admin/comment/{$comment->id}")->assertRedirect();

        $customer = $this->customer();
        $this->actingAs($customer)->get('/admin/review')->assertRedirect(route('user'));
        $this->actingAs($customer)->delete("/admin/review/{$review->id}")->assertRedirect(route('user'));
        $this->actingAs($customer)->patch("/admin/comment/{$comment->id}", ['comment' => 'x', 'status' => 'inactive'])->assertRedirect(route('user'));

        $this->assertSame('Great', $review->fresh()->review);
        $this->assertSame('Hi', $comment->fresh()->comment);
    }

    public function test_admin_can_moderate(): void
    {
        $review = $this->review();
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/review')->assertOk();
        $this->actingAs($admin)->patch("/admin/review/{$review->id}", ['status' => 'inactive', 'review' => 'Edited'])->assertRedirect();
        $this->assertSame('inactive', $review->fresh()->status);
    }

    public function test_review_store_only_accepts_rating_and_text(): void
    {
        $product = $this->product(['title' => 'Shoe']);
        $user = $this->customer();
        $other = $this->customer();

        $this->post("/product/{$product->slug}/review", ['rate' => 5])->assertRedirect(route('login.form'));

        $this->actingAs($user)->post("/product/{$product->slug}/review", [
            'rate' => 4, 'review' => 'Nice', 'user_id' => $other->id, 'status' => 'inactive', 'product_id' => 999,
        ])->assertRedirect();

        $review = ProductReview::firstOrFail();
        $this->assertSame($user->id, (int) $review->user_id);
        $this->assertSame($product->id, (int) $review->product_id);
        $this->assertSame('active', $review->status);

        $this->actingAs($user)->post("/product/{$product->slug}/review", ['rate' => 9])->assertSessionHasErrors('rate');
    }
}
