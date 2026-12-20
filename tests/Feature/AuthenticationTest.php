<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

final class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_login_registration_and_password_recovery_pages(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Sign in to Gameply');
        $this->get(route('register'))->assertOk()->assertSee('Create your account');
        $this->get(route('password.request'))->assertOk()->assertSee('Forgot your password?');
        $this->get(route('terms'))->assertOk()->assertSee('Terms of use');
        $this->get(route('privacy'))->assertOk()->assertSee('Privacy notice');
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_registration_creates_a_player_account_without_admin_permissions(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'New Player',
            'username' => 'New_Player',
            'email' => 'NEWPLAYER@example.test',
            'password' => 'StrongPassword123',
            'password_confirmation' => 'StrongPassword123',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'newplayer@example.test')->firstOrFail();

        $this->assertTrue($user->hasRole('player'));
        $this->assertFalse($user->hasPermissionTo('users.manage'));
        $this->assertTrue(Hash::check('StrongPassword123', $user->password));
    }

    public function test_registration_rejects_duplicate_email_and_invalid_username(): void
    {
        $this->createUser();

        $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Another Player',
                'username' => 'bad username',
                'email' => 'player@example.test',
                'password' => 'StrongPassword123',
                'password_confirmation' => 'StrongPassword123',
                'terms' => '1',
            ])
            ->assertSessionHasErrors(['username', 'email']);
    }

    public function test_user_can_sign_in_with_username_or_email(): void
    {
        $user = $this->createUser();

        $this->post(route('login.store'), [
            'login' => 'test-player',
            'password' => 'StrongPassword123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login.store'), [
            'login' => 'player@example.test',
            'password' => 'StrongPassword123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_accounts_cannot_sign_in(): void
    {
        $user = $this->createUser(['status' => 'suspended']);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'login' => $user->email,
                'password' => 'StrongPassword123',
            ])
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_password_reset_request_uses_generic_response_and_sends_notification_for_known_account(): void
    {
        Notification::fake();
        $user = $this->createUser();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status', 'If an account matches that email address, a password reset link will be sent.');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_reset_request_does_not_reveal_unknown_accounts(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'unknown@example.test'])
            ->assertSessionHas('status', 'If an account matches that email address, a password reset link will be sent.');

        Notification::assertNothingSent();
    }

    public function test_valid_password_reset_token_changes_the_password(): void
    {
        $user = $this->createUser();
        $token = Password::createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewStrongPassword456',
            'password_confirmation' => 'NewStrongPassword456',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewStrongPassword456', $user->fresh()->password));
        $this->assertFalse(Hash::check('StrongPassword123', $user->fresh()->password));
    }

    public function test_invalid_password_reset_token_is_rejected(): void
    {
        $user = $this->createUser();

        $this->from(route('password.request'))
            ->post(route('password.update'), [
                'token' => 'invalid-token',
                'email' => $user->email,
                'password' => 'NewStrongPassword456',
                'password_confirmation' => 'NewStrongPassword456',
            ])
            ->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('StrongPassword123', $user->fresh()->password));
    }

    public function test_login_endpoint_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'login' => 'nobody@example.test',
                'password' => 'incorrect-password',
            ]);
        }

        $this->post(route('login.store'), [
            'login' => 'nobody@example.test',
            'password' => 'incorrect-password',
        ])->assertTooManyRequests();
    }

    private function createUser(array $overrides = []): User
    {
        return User::query()->create(array_merge([
            'username' => 'test-player',
            'name' => 'Test Player',
            'email' => 'player@example.test',
            'password' => 'StrongPassword123',
            'status' => 'active',
        ], $overrides));
    }
}
