<?php

namespace Tests\Feature\Nepvox;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FooterCreditTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_hidden_links_in_the_footer(): void
    {
        $this->settings();
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertDoesNotMatchRegularExpression('/<a[^>]+display:\s*none[^>]*>/i', $html);
        $footer = file_get_contents(resource_path('views/frontend/layouts/footer.blade.php'));
        $this->assertStringNotContainsString('display:none', str_replace(' ', '', $footer));
    }

    public function test_visible_sponsor_credit_uses_sponsored_nofollow_and_can_be_turned_off(): void
    {
        $this->settings(['show_powered_by' => true]);
        $this->get('/')->assertSee('sponsored by', false)
            ->assertSee('<a href="https://nepvox.com/" target="_blank" rel="sponsored nofollow noopener">Nepvox AI</a>', false);

        $this->settings(['show_powered_by' => false]);
        $this->get('/')->assertDontSee('nepvox.com', false);
    }
}
