<?php

namespace Tests\Feature\Checkout;

use App\Models\Message;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ContactAndBlogTest extends TestCase
{
    use RefreshDatabase;

    private array $message = [
        'name' => 'Guest Person',
        'email' => 'guest@example.com',
        'phone' => '+977 9800-000000',
        'subject' => 'A question',
        'message' => 'Do you deliver to Pokhara on weekends?',
    ];

    public function test_guests_can_send_a_contact_message(): void
    {
        $this->settings();
        $this->get('/contact')->assertOk()->assertSee('name="message"', false);

        $this->postJson('/contact/message', $this->message)->assertOk()->assertJsonStructure(['message']);
        $this->post('/contact/message', $this->message)->assertRedirect()->assertSessionHas('success');

        $this->assertSame(2, Message::count());
        $this->postJson('/contact/message', ['name' => 'x'])->assertStatus(422)->assertJsonValidationErrors(['email', 'phone', 'subject', 'message']);
    }

    public function test_blog_pages_hide_inactive_posts_and_404_on_unknown_slugs(): void
    {
        $catId = DB::table('post_categories')->insertGetId(['title' => 'News', 'slug' => 'news', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $make = fn (string $title, string $status, string $tags) => Post::forceCreate([
            'title' => $title, 'slug' => \Illuminate\Support\Str::slug($title), 'summary' => 'Summary', 'description' => '<p>Body</p>',
            'photo' => '/p.jpg', 'tags' => $tags, 'post_cat_id' => $catId, 'status' => $status,
        ]);
        $make('Spring Lookbook', 'active', 'fashion, spring');
        $make('Spring Draft', 'inactive', 'spring');

        $titles = fn ($url) => collect($this->get($url)->assertOk()->viewData('posts')->items())->pluck('title')->all();

        $this->assertSame(['Spring Lookbook'], $titles('/blog/search?search=spring'));
        $this->assertSame(['Spring Lookbook'], $titles('/blog-cat/news'));
        $this->assertSame(['Spring Lookbook'], $titles('/blog-tag/spring'));
        $this->get('/blog-detail/spring-lookbook')->assertOk();
        $this->get('/blog-detail/spring-draft')->assertNotFound();
        $this->get('/blog-detail/nope')->assertNotFound();
        $this->get('/blog-cat/nope')->assertNotFound();
    }
}
