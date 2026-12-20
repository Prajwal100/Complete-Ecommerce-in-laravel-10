<?php

namespace Tests\Feature\Nepvox;

use App\Http\Controllers\ProductAudioController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** The optional "Listen to this product" button (off by default). */
class ListenButtonTest extends TestCase
{
    use RefreshDatabase;

    public function test_button_is_hidden_and_endpoint_off_by_default(): void
    {
        $this->settings();
        $product = $this->product(['title' => 'Blue Shirt']);
        Http::fake();

        $this->get("/product-detail/{$product->slug}")->assertOk()->assertDontSee('Listen to this product');
        $this->post("/product-detail/{$product->slug}/audio")->assertNotFound();

        // turned on but no key: still hidden
        $this->settings(['listen_button_enabled' => true, 'nepvox_voice_id' => 'en-US-AndrewNeural']);
        $this->get("/product-detail/{$product->slug}")->assertDontSee('Listen to this product');
        $this->post("/product-detail/{$product->slug}/audio")->assertNotFound();

        Http::assertNothingSent();
    }

    public function test_with_key_the_button_shows_and_audio_is_generated_once_and_cached(): void
    {
        $this->settings(['listen_button_enabled' => true, 'nepvox_api_key' => 'nvx-test-key', 'nepvox_voice_id' => 'en-US-AndrewNeural']);
        $product = $this->product(['title' => 'Blue Shirt', 'description' => '<p>Soft <b>cotton</b>.</p>']);
        Http::fake(['nepvox.com/api/tts' => Http::response([
            'status' => true, 'message' => 'Conversion created successfully',
            'data' => ['audio_url' => 'https://cdn.nepvox.com/audio/1.mp3', 'conversion_id' => 1],
        ])]);

        $this->get("/product-detail/{$product->slug}")->assertOk()->assertSee('Listen to this product')
            ->assertSee('rel="sponsored nofollow noopener"', false);

        $this->post("/product-detail/{$product->slug}/audio")->assertOk()->assertJson(['audio_url' => 'https://cdn.nepvox.com/audio/1.mp3']);
        $this->post("/product-detail/{$product->slug}/audio")->assertOk();

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://nepvox.com/api/tts'
                && $request->hasHeader('Authorization', 'Bearer nvx-test-key')
                && $request['voice'] === 'en-US-AndrewNeural'
                && $request['userVoiceName'] === 'Blue Shirt'
                && str_contains($request['text'], 'Soft cotton.')
                && ! str_contains($request['text'], '<');
        });
    }

    public function test_api_failure_returns_a_friendly_error(): void
    {
        $this->settings(['listen_button_enabled' => true, 'nepvox_api_key' => 'bad', 'nepvox_voice_id' => 'en-US-AndrewNeural']);
        $product = $this->product();
        Http::fake(['nepvox.com/*' => Http::response(['status' => false, 'message' => 'Unauthenticated.'], 401)]);

        $this->post("/product-detail/{$product->slug}/audio")->assertStatus(503)->assertJsonPath('message', 'Audio is not available right now. Please try again later.');
    }

    public function test_api_key_is_stored_encrypted_and_never_shown(): void
    {
        $admin = $this->admin();
        $this->settings();

        $this->actingAs($admin)->post('/admin/setting/update', [
            'short_des' => 'S', 'description' => 'D', 'photo' => '/p.png', 'logo' => '/l.png',
            'address' => 'A', 'email' => 'shop@example.com', 'phone' => '123',
            'listen_button_enabled' => '1', 'nepvox_api_key' => 'nvx-secret-key', 'nepvox_voice_id' => 'en-US-AndrewNeural',
        ])->assertSessionHasNoErrors();

        $raw = DB::table('settings')->value('nepvox_api_key');
        $this->assertNotSame('nvx-secret-key', $raw);
        $this->assertSame('nvx-secret-key', \App\Models\Settings::first()->nepvox_api_key);
        $this->actingAs($admin)->get('/admin/settings')->assertOk()->assertDontSee('nvx-secret-key');

        // saving again with an empty key field keeps the key
        $this->actingAs($admin)->post('/admin/setting/update', [
            'short_des' => 'S', 'description' => 'D', 'photo' => '/p.png', 'logo' => '/l.png',
            'address' => 'A', 'email' => 'shop@example.com', 'phone' => '123', 'nepvox_api_key' => '',
        ]);
        $this->assertSame('nvx-secret-key', \App\Models\Settings::first()->nepvox_api_key);
        $this->assertFalse(\App\Models\Settings::first()->listen_button_enabled);
    }

    public function test_long_descriptions_are_trimmed_at_a_sentence(): void
    {
        $product = $this->product(['title' => 'T', 'summary' => '', 'description' => str_repeat('This is a sentence. ', 200)]);

        $text = ProductAudioController::speakableText($product);

        $this->assertLessThanOrEqual(ProductAudioController::MAX_CHARS, mb_strlen($text));
        $this->assertStringEndsWith('.', $text);
    }
}
