<?php

namespace Tests\Feature\Users;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function resetData(string $token, string $email, string $password = 'newpassword123'): array
    {
        return [
            'token' => $token,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
        ];
    }

    public function test_forgot_password_page_loads(): void
    {
        $this->get(route('password.request'))->assertOk()->assertSee('Forgot your password?');
    }

    public function test_reset_link_is_sent_to_a_registered_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('success');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_unknown_email_gets_the_same_message_and_no_mail(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'nobody@example.com'])
            ->assertSessionHas('success');

        Notification::assertNothingSent();
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->post(route('password.update'), $this->resetData($token, $user->email))
            ->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
    }

    public function test_invalid_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $oldHash = $user->password;

        $this->post(route('password.update'), $this->resetData('wrong-token', $user->email))
            ->assertSessionHasErrors('email');

        $this->assertSame($oldHash, $user->fresh()->password);
    }

    public function test_token_cannot_be_used_twice(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->post(route('password.update'), $this->resetData($token, $user->email))
            ->assertRedirect(route('login'));

        $this->post(route('password.update'), $this->resetData($token, $user->email, 'anotherpass456'))
            ->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
    }

    public function test_mismatched_confirmation_is_rejected(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $data = $this->resetData($token, $user->email);
        $data['password_confirmation'] = 'different123';

        $this->post(route('password.update'), $data)->assertSessionHasErrors('password');
    }

    public function test_logged_in_users_are_redirected_away_from_the_forgot_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('password.request'))->assertRedirect();
    }
}