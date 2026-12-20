<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Critical 1: a customer could make themselves admin or change other users. */
class ProfileMassAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_cannot_change_role_status_email_or_password_through_profile(): void
    {
        $user = $this->customer(['email' => 'me@example.com']);
        $oldHash = $user->password;

        $this->actingAs($user)->post('/user/profile', [
            'name' => 'New Name',
            'role' => 'admin',
            'status' => 'active',
            'email' => 'hacker@example.com',
            'password' => 'hacked-password',
        ])->assertRedirect();

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame('user', $user->role);
        $this->assertSame('me@example.com', $user->email);
        $this->assertSame($oldHash, $user->password);
    }

    public function test_customer_cannot_update_another_users_profile(): void
    {
        $me = $this->customer();
        $victim = $this->customer(['name' => 'Victim']);

        // The old route took the user id from the URL.
        $this->actingAs($me)->post("/user/profile/{$victim->id}", ['name' => 'Owned'])->assertNotFound();
        $this->actingAs($me)->post('/user/profile', ['name' => 'Me', 'id' => $victim->id]);

        $this->assertSame('Victim', $victim->fresh()->name);
    }

    public function test_admin_profile_update_only_changes_own_account(): void
    {
        $admin = $this->admin();
        $other = $this->customer(['name' => 'Other']);

        $this->actingAs($admin)->post("/admin/profile/{$other->id}", ['name' => 'X', 'email' => 'x@example.com'])->assertNotFound();
        $this->assertSame('Other', $other->fresh()->name);
    }

    public function test_role_and_status_are_not_mass_assignable(): void
    {
        $user = new \App\Models\User(['name' => 'A', 'email' => 'a@example.com', 'password' => 'x', 'role' => 'admin', 'status' => 'inactive']);

        $this->assertNull($user->role);
        $this->assertNull($user->status);
    }

    public function test_profile_photo_must_be_an_image(): void
    {
        Storage::fake('public');
        $user = $this->customer();

        $this->actingAs($user)->post('/user/profile', [
            'name' => 'Me',
            'photo' => UploadedFile::fake()->create('shell.php', 5, 'application/x-php'),
        ])->assertSessionHasErrors('photo');

        $this->actingAs($user)->post('/user/profile', [
            'name' => 'Me',
            'photo' => UploadedFile::fake()->image('me.png'),
        ])->assertSessionHasNoErrors();
        $this->assertStringStartsWith('/storage/photos/avatars/', $user->fresh()->photo);
    }

    public function test_registration_creates_a_signed_in_customer_never_an_admin(): void
    {
        $this->post('/user/register', [
            'name' => 'New', 'email' => 'New@Example.com', 'role' => 'admin',
            'password' => 'long-enough-pass', 'password_confirmation' => 'long-enough-pass',
        ])->assertRedirect(route('home'));

        $user = \App\Models\User::where('email', 'new@example.com')->firstOrFail();
        $this->assertSame('user', $user->role);
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('long-enough-pass', $user->password));
    }
}
