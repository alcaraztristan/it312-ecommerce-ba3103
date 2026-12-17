<?php

namespace Tests\Feature\Users;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function unverifiedUser(): User
    {
        return User::factory()->create(['email_verified_at' => null]);
    }

    private function verificationUrl(User $user, ?string $hash = null): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => $hash ?? sha1($user->getEmailForVerification()),
        ]);
    }

    public function test_registering_sends_a_verification_email(): void
    {
        Notification::fake();

        $this->post(route('register'), [
            'name' => 'New Person',
            'email' => 'new.person@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $user = User::where('email', 'new.person@example.com')->firstOrFail();
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_unverified_user_sees_the_notice_page(): void
    {
        $user = $this->unverifiedUser();

        $this->actingAs($user)->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Verify your email');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('verification.notice'))->assertRedirect(route('login'));
        $this->post(route('verification.send'))->assertRedirect(route('login'));
    }

    public function test_valid_signed_link_verifies_the_email(): void
    {
        $user = $this->unverifiedUser();

        $this->actingAs($user)->get($this->verificationUrl($user))
            ->assertRedirect(route('account.edit'))
            ->assertSessionHas('success');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_tampered_signature_is_rejected(): void
    {
        $user = $this->unverifiedUser();

        $this->actingAs($user)->get($this->verificationUrl($user) . 'tampered')
            ->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_link_with_a_wrong_hash_is_rejected(): void
    {
        $user = $this->unverifiedUser();

        $this->actingAs($user)->get($this->verificationUrl($user, sha1('someone-else@example.com')))
            ->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_resend_sends_a_new_verification_email(): void
    {
        Notification::fake();
        $user = $this->unverifiedUser();

        $this->actingAs($user)->post(route('verification.send'))
            ->assertSessionHas('success');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_verified_user_is_redirected_and_no_email_is_sent(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->get(route('verification.notice'))
            ->assertRedirect(route('account.edit'));

        $this->actingAs($user)->post(route('verification.send'))
            ->assertRedirect(route('account.edit'));

        Notification::assertNothingSent();
    }
    
    public function test_profile_page_shows_a_notice_for_unverified_users(): void
    {
        $user = $this->unverifiedUser();

        $this->actingAs($user)->get(route('account.edit'))
            ->assertOk()
            ->assertSee('Your email address is not verified.');
    }

    public function test_profile_page_has_no_notice_for_verified_users(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->get(route('account.edit'))
            ->assertOk()
            ->assertDontSee('Your email address is not verified.');
    }
}