<?php

namespace Tests\Feature\Admin;

use App\Models\Cart;
use App\Models\Message;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PostComment;
use App\Models\PostTag;
use App\Models\ProductReview;
use App\Models\User;
use App\Notifications\StatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Orders, blog, reviews, comments, messages and notifications in the redesigned admin:
 * pages render, lists can be searched and filtered, and the forms still post the same fields.
 */
class ContentAdminPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->settings();
        $this->adminUser = $this->admin();
    }

    private function page(string $url): TestResponse
    {
        return $this->actingAs($this->adminUser)->get($url)->assertOk()
            ->assertDontSee('sb-admin-2', false)
            ->assertDontSee('summernote', false)
            ->assertDontSee('dataTables', false)
            ->assertDontSee('sweetalert', false);
    }

    /** @return list<mixed> sorted values of $field for the items of the list's paginator */
    private function listed(string $url, string $var, string $field): array
    {
        return collect($this->page($url)->viewData($var)->items())->pluck($field)->sort()->values()->all();
    }

    private function postCategory(string $title = 'News', string $status = 'active'): PostCategory
    {
        return PostCategory::create(['title' => $title, 'slug' => \Illuminate\Support\Str::slug($title), 'status' => $status]);
    }

    private function blogPost(array $attributes = []): Post
    {
        $title = $attributes['title'] ?? 'Post '.\Illuminate\Support\Str::random(5);

        return Post::create(array_merge([
            'title' => $title, 'slug' => \Illuminate\Support\Str::slug($title), 'summary' => '<div>Summary</div>',
            'description' => '<div>Body</div>', 'status' => 'active', 'photo' => '/storage/photos/1/blog.jpg',
            'post_cat_id' => $attributes['post_cat_id'] ?? $this->postCategory('Cat '.\Illuminate\Support\Str::random(4))->id,
        ], $attributes));
    }

    // ---- Orders -----------------------------------------------------------------------------

    public function test_order_list_search_and_filters(): void
    {
        $customer = $this->customer();
        $this->order($customer, ['order_number' => 'ORD-AAA111', 'first_name' => 'Jane', 'last_name' => 'Doe', 'email' => 'jane@example.com']);
        $this->order($customer, ['order_number' => 'ORD-BBB222', 'first_name' => 'Ram', 'last_name' => 'Shrestha', 'email' => 'ram@example.com', 'status' => 'delivered', 'payment_status' => 'paid']);
        $this->order($customer, ['order_number' => 'ORD-CCC333', 'first_name' => 'Sita', 'last_name' => 'Doe', 'email' => 'sita@example.org', 'status' => 'cancel']);

        $numbers = fn (string $query) => $this->listed('/admin/order'.$query, 'orders', 'order_number');

        $this->assertSame(['ORD-AAA111', 'ORD-BBB222', 'ORD-CCC333'], $numbers(''));
        $this->assertSame(['ORD-BBB222'], $numbers('?search=bbb2'));
        $this->assertSame(['ORD-AAA111'], $numbers('?search=jane+doe'));
        $this->assertSame(['ORD-AAA111', 'ORD-CCC333'], $numbers('?search=doe'));
        $this->assertSame(['ORD-CCC333'], $numbers('?search=example.org'));
        $this->assertSame([], $numbers('?search=%25'));            // LIKE wildcards are matched literally
        $this->assertSame(['ORD-BBB222'], $numbers('?status=delivered'));
        $this->assertSame(['ORD-AAA111', 'ORD-CCC333'], $numbers('?payment=unpaid'));
        $this->assertSame(['ORD-AAA111', 'ORD-BBB222', 'ORD-CCC333'], $numbers('?status=bogus'));

        $this->page('/admin/order')
            ->assertSee('Order number, name or email')
            ->assertSee('name="payment"', false)
            ->assertSee('Cancelled')
            ->assertSee(route('order.show', 1), false);
    }

    public function test_order_page_shows_items_totals_customer_and_status_form(): void
    {
        $customer = $this->customer(['name' => 'Jane Account']);
        $product = $this->product(['title' => 'Linen Shirt', 'size' => 'M,XL']);
        $order = $this->order($customer, [
            'sub_total' => 90, 'shipping_charge' => 10, 'coupon' => 5, 'total_amount' => 95, 'quantity' => 2,
            'address2' => 'Flat <b>2</b>', 'post_code' => '44600', 'payment_method' => 'paypal', 'payment_status' => 'paid',
        ]);
        Cart::create(['user_id' => $customer->id, 'product_id' => $product->id, 'order_id' => $order->id,
            'quantity' => 2, 'price' => 45, 'amount' => 90, 'size' => 'XL']);

        $this->page("/admin/order/{$order->id}")
            ->assertSee('Linen Shirt')
            ->assertSee('<td>XL</td>', false)
            ->assertSeeInOrder(['$90.00', '$10.00', '$5.00', '$95.00'])
            ->assertSee('Flat &lt;b&gt;2&lt;/b&gt;', false)
            ->assertSee('mailto:jane@example.com', false)
            ->assertSee('tel:+9779800000000', false)
            ->assertSee('PayPal')
            ->assertSee('Jane Account')
            ->assertSee(route('order.pdf', $order->id), false)
            ->assertSee('action="'.route('order.update', $order->id).'"', false)
            ->assertSee('name="status"', false);

        $this->page("/admin/order/{$order->id}/edit")
            ->assertSee('action="'.route('order.update', $order->id).'"', false)
            ->assertSee('name="_method" value="PATCH"', false);

        $this->actingAs($this->adminUser)->patch("/admin/order/{$order->id}", ['status' => 'delivered'])
            ->assertRedirect(route('order.show', $order->id))
            ->assertSessionHas('success');
        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertSame(48, $product->fresh()->stock);

        // Delivered orders are final in the form.
        $html = $this->page("/admin/order/{$order->id}")->getContent();
        $this->assertMatchesRegularExpression('/<option value="cancel"\s+disabled>Cancelled</', $html);
        $this->assertMatchesRegularExpression('/<option value="delivered" selected\s*>Delivered</', $html);

        $this->actingAs($this->adminUser)->get('/admin/order/999/edit')->assertNotFound();
    }

    // ---- Posts ------------------------------------------------------------------------------

    public function test_post_list_search_and_filters(): void
    {
        $news = $this->postCategory('News');
        $guides = $this->postCategory('Guides');
        $this->blogPost(['title' => 'Summer collection is here', 'post_cat_id' => $news->id, 'added_by' => $this->adminUser->id]);
        $this->blogPost(['title' => 'How to wash linen', 'post_cat_id' => $guides->id]);
        $this->blogPost(['title' => 'Draft about shoes', 'post_cat_id' => $news->id, 'status' => 'inactive']);

        $titles = fn (string $query) => $this->listed('/admin/post'.$query, 'posts', 'title');

        $this->assertSame(['Draft about shoes', 'How to wash linen', 'Summer collection is here'], $titles(''));
        $this->assertSame(['How to wash linen'], $titles('?search=linen'));
        $this->assertSame(['Draft about shoes', 'Summer collection is here'], $titles('?category='.$news->id));
        $this->assertSame(['Draft about shoes'], $titles('?status=inactive'));

        $this->page('/admin/post')->assertSee('Search posts')->assertSee('Guides')->assertSee($this->adminUser->name);
    }

    public function test_post_create_and_edit_forms_keep_their_fields(): void
    {
        $news = $this->postCategory('News');
        PostTag::create(['title' => 'Fashion', 'slug' => 'fashion', 'status' => 'active']);
        PostTag::create(['title' => 'Linen', 'slug' => 'linen', 'status' => 'active']);

        $this->page('/admin/post/create')
            ->assertSee('action="'.route('post.store').'"', false)
            ->assertSee('name="tags[]" value="Fashion"', false)
            ->assertSee('<trix-editor', false)
            ->assertSee('name="quote"', false)
            ->assertSee('name="added_by"', false)
            ->assertSee('name="post_cat_id"', false)
            ->assertSee('name="photo"', false);

        $this->actingAs($this->adminUser)->post('/admin/post', [
            'title' => 'Hello world', 'summary' => '<div>Short</div>', 'description' => '<div>Long</div>',
            'quote' => '<div>Quote</div>', 'photo' => '/storage/photos/1/a.jpg', 'tags' => ['Fashion', 'Linen'],
            'post_cat_id' => $news->id, 'status' => 'active',
        ])->assertRedirect(route('post.index'))->assertSessionHas('success');

        $post = Post::where('title', 'Hello world')->firstOrFail();
        $this->assertSame('Fashion,Linen', $post->tags);
        $this->assertSame($this->adminUser->id, (int) $post->added_by);

        $this->page("/admin/post/{$post->id}/edit")
            ->assertSee('value="Hello world"', false)
            ->assertSee('value="Linen" class="peer sr-only" checked', false)
            ->assertSee(route('blog.detail', $post->slug), false);

        $this->actingAs($this->adminUser)->patch("/admin/post/{$post->id}", [
            'title' => 'Hello again', 'summary' => '<div>Short</div>', 'tags' => ['Linen'],
            'post_cat_id' => $news->id, 'added_by' => $this->adminUser->id, 'status' => 'inactive',
        ])->assertRedirect(route('post.index'));

        $post->refresh();
        $this->assertSame(['Hello again', 'Linen', 'inactive'], [$post->title, $post->tags, $post->status]);

        $this->actingAs($this->adminUser)->post('/admin/post', ['title' => ''])
            ->assertSessionHasErrors(['title', 'summary', 'post_cat_id', 'status']);
    }

    public function test_post_categories_and_tags(): void
    {
        $news = $this->postCategory('News');
        $this->postCategory('Hidden things', 'inactive');
        $this->blogPost(['post_cat_id' => $news->id]);
        PostTag::create(['title' => 'Fashion', 'slug' => 'fashion', 'status' => 'active']);
        PostTag::create(['title' => 'Old tag', 'slug' => 'old-tag', 'status' => 'inactive']);

        $this->assertSame(['Hidden things', 'News'], $this->listed('/admin/post-category', 'postCategories', 'title'));
        $this->assertSame(['News'], $this->listed('/admin/post-category?search=new', 'postCategories', 'title'));
        $this->assertSame(['Hidden things'], $this->listed('/admin/post-category?status=inactive', 'postCategories', 'title'));
        $this->assertSame(['Fashion'], $this->listed('/admin/post-tag?search=fash', 'postTags', 'title'));
        $this->assertSame(['Old tag'], $this->listed('/admin/post-tag?status=inactive', 'postTags', 'title'));

        $this->page('/admin/post-category')->assertSee('Published posts')->assertSee(route('blog.category', 'news'), false);
        $this->page('/admin/post-tag')->assertSee(route('blog.tag', 'fashion'), false);
        $this->page('/admin/post-category/create')->assertSee('action="'.route('post-category.store').'"', false);
        $this->page('/admin/post-tag/create')->assertSee('action="'.route('post-tag.store').'"', false);

        $this->actingAs($this->adminUser)->post('/admin/post-category', ['title' => 'Guides', 'status' => 'active'])
            ->assertRedirect(route('post-category.index'));
        $this->actingAs($this->adminUser)->post('/admin/post-tag', ['title' => 'Linen', 'status' => 'inactive'])
            ->assertRedirect(route('post-tag.index'));
        $this->assertDatabaseHas('post_categories', ['title' => 'Guides', 'slug' => 'guides', 'status' => 'active']);
        $tag = PostTag::where('title', 'Linen')->firstOrFail();
        $this->assertSame('inactive', $tag->status);

        $this->page("/admin/post-category/{$news->id}/edit")->assertSee('value="News"', false)->assertSee('name="_method" value="PATCH"', false);
        $this->page("/admin/post-tag/{$tag->id}/edit")->assertSee('value="Linen"', false);

        $this->actingAs($this->adminUser)->patch("/admin/post-category/{$news->id}", ['title' => 'Newsroom', 'status' => 'inactive'])
            ->assertRedirect(route('post-category.index'));
        $this->actingAs($this->adminUser)->patch("/admin/post-tag/{$tag->id}", ['title' => 'Linen care', 'status' => 'active'])
            ->assertRedirect(route('post-tag.index'));
        $this->assertSame(['Newsroom', 'inactive'], [$news->fresh()->title, $news->fresh()->status]);
        $this->assertSame(['Linen care', 'active'], [$tag->fresh()->title, $tag->fresh()->status]);
    }

    // ---- Reviews and comments ---------------------------------------------------------------

    public function test_reviews_list_filters_and_edit(): void
    {
        $shirt = $this->product(['title' => 'Linen Shirt']);
        $hat = $this->product(['title' => 'Straw Hat']);
        $ram = $this->customer(['name' => 'Ram Customer']);
        $great = ProductReview::create(['user_id' => $ram->id, 'product_id' => $shirt->id, 'rate' => 5, 'review' => 'Great <script>x</script>', 'status' => 'active']);
        ProductReview::create(['user_id' => $this->customer()->id, 'product_id' => $hat->id, 'rate' => 2, 'review' => 'Too small', 'status' => 'inactive']);

        $texts = fn (string $query) => $this->listed('/admin/review'.$query, 'reviews', 'review');

        $this->assertSame(['Great <script>x</script>', 'Too small'], $texts(''));
        $this->assertSame(['Too small'], $texts('?rating=2'));
        $this->assertSame(['Great <script>x</script>'], $texts('?status=active'));
        $this->assertSame(['Too small'], $texts('?search=straw'));
        $this->assertSame(['Great <script>x</script>'], $texts('?search=ram+customer'));

        $this->page('/admin/review')
            ->assertSee('Linen Shirt')
            ->assertSee('5 out of 5 stars')
            ->assertSee('Great &lt;script&gt;x&lt;/script&gt;', false)
            ->assertDontSee('<script>x</script>', false);

        $this->page("/admin/review/{$great->id}/edit")
            ->assertSee('Ram Customer')
            ->assertSee('action="'.route('review.update', $great->id).'"', false)
            ->assertSee('name="review"', false);

        $this->actingAs($this->adminUser)->patch("/admin/review/{$great->id}", ['review' => 'Great', 'status' => 'inactive'])
            ->assertRedirect(route('review.index'));
        $this->assertSame(['Great', 'inactive'], [$great->fresh()->review, $great->fresh()->status]);
    }

    public function test_comments_list_filters_edit_and_delete(): void
    {
        $post = $this->blogPost(['title' => 'Washing linen']);
        $other = $this->blogPost(['title' => 'Summer news']);
        $sita = $this->customer(['name' => 'Sita Reader']);
        $first = PostComment::create(['user_id' => $sita->id, 'post_id' => $post->id, 'comment' => 'Very helpful', 'status' => 'active']);
        PostComment::create(['user_id' => $this->customer()->id, 'post_id' => $other->id, 'comment' => 'Spam spam', 'status' => 'inactive']);

        $texts = fn (string $query) => $this->listed('/admin/comment'.$query, 'comments', 'comment');

        $this->assertSame(['Spam spam', 'Very helpful'], $texts(''));
        $this->assertSame(['Spam spam'], $texts('?status=inactive'));
        $this->assertSame(['Very helpful'], $texts('?search=washing'));
        $this->assertSame(['Very helpful'], $texts('?search=sita'));

        $this->page('/admin/comment')->assertSee('Washing linen')->assertSee('Sita Reader');
        $this->page("/admin/comment/{$first->id}/edit")
            ->assertSee('action="'.route('comment.update', $first->id).'"', false)
            ->assertSee('Very helpful');

        $this->actingAs($this->adminUser)->patch("/admin/comment/{$first->id}", ['comment' => 'Helpful', 'status' => 'inactive'])
            ->assertRedirect(route('comment.index'));
        $this->assertSame(['Helpful', 'inactive'], [$first->fresh()->comment, $first->fresh()->status]);

        $this->actingAs($this->adminUser)->delete("/admin/comment/{$first->id}")->assertRedirect(route('comment.index'));
        $this->assertNull($first->fresh());
    }

    // ---- Messages and notifications ---------------------------------------------------------

    public function test_messages_list_and_page(): void
    {
        $unread = Message::create(['name' => 'Asha', 'email' => 'asha@example.com', 'phone' => '+977 980-1234567',
            'subject' => 'Where is my parcel?', 'message' => "Hello <b>team</b>\nOrder ORD-1 is late."]);
        Message::create(['name' => 'Bikash', 'email' => 'bikash@example.com', 'subject' => 'Thanks', 'message' => 'All good.', 'read_at' => now()]);

        $this->assertSame(['Asha', 'Bikash'], $this->listed('/admin/message', 'messages', 'name'));
        $this->assertSame(['Asha'], $this->listed('/admin/message?read=unread', 'messages', 'name'));
        $this->assertSame(['Bikash'], $this->listed('/admin/message?read=read', 'messages', 'name'));
        $this->assertSame(['Asha'], $this->listed('/admin/message?search=parcel', 'messages', 'name'));
        $this->assertSame(['Bikash'], $this->listed('/admin/message?search=bikash%40', 'messages', 'name'));

        $this->page('/admin/message')->assertSee('font-semibold text-stone-900', false)->assertSee('Where is my parcel?');

        $this->page("/admin/message/{$unread->id}")
            ->assertSee('mailto:asha@example.com', false)
            ->assertSee('tel:+9779801234567', false)
            ->assertSee('Where is my parcel?')
            ->assertSee('Hello &lt;b&gt;team&lt;/b&gt;', false);
        $this->assertNotNull($unread->fresh()->read_at);

        $this->actingAs($this->adminUser)->delete("/admin/message/{$unread->id}")->assertRedirect();
        $this->assertNull($unread->fresh());
    }

    public function test_notifications_list(): void
    {
        $this->adminUser->notify(new StatusNotification(['title' => 'New order created', 'actionURL' => '/admin/order', 'fas' => 'fa-file']));
        $this->adminUser->notify(new StatusNotification(['title' => 'New comment created', 'actionURL' => '/admin/comment', 'fas' => 'fa-comment']));
        $this->adminUser->notifications()->where('data', 'like', '%comment%')->update(['read_at' => now()]);
        $this->admin()->notify(new StatusNotification(['title' => 'Someone else', 'actionURL' => '/admin', 'fas' => 'fa-x']));

        $titles = fn (string $query) => collect($this->page('/admin/notifications'.$query)->viewData('notifications')->items())
            ->map(fn ($n) => $n->data['title'])->sort()->values()->all();

        $this->assertSame(['New comment created', 'New order created'], $titles(''));
        $this->assertSame(['New order created'], $titles('?read=unread'));
        $this->assertSame(['New comment created'], $titles('?read=read'));

        $this->page('/admin/notifications')->assertSee('New order created')->assertDontSee('Someone else');
    }
}
