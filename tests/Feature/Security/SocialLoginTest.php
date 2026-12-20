<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use Mockery;
use Tests\TestCase;

/** Social login used to sign in any existing account (even an admin) with the same email. */
class SocialLoginTest extends TestCase
{
    use RefreshDatabase;

    private function fakeProvider(string $email, string $id = '123'): void
    {
        $social = (new SocialUser())->map(['id' => $id, 'name' => 'Someone', 'email' => $email]);
        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andReturn($social);
        Socialite::shouldReceive('driver')->with('google')->andReturn($driver);
    }

    public function test_existing_password_account_is_not_taken_over(): void
    {
        $admin = $this->admin(['email' => 'boss@example.com']);
        $this->fakeProvider('boss@example.com');

        $this->get('/login/google/callback')->assertRedirect(route('login.form'));
        $this->assertGuest();
    }

    public function test_new_social_user_becomes_a_signed_in_customer(): void
    {
        $this->fakeProvider('new@example.com');

        $this->get('/login/google/callback')->assertRedirect(route('home'));
        $this->assertAuthenticated();
        $this->assertSame('user', auth()->user()->role);
    }

    public function test_unknown_provider_is_refused(): void
    {
        $this->get('/login/evil/callback')->assertNotFound();
    }
}
