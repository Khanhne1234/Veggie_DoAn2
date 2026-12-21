<?php

namespace Tests\Feature;

use App\Listeners\MergeCartAfterLogin;
use App\Mail\ActivationMail;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CustomerAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function customer(string $status = 'active'): User
    {
        $role = Role::firstOrCreate(['name' => 'customer']);

        return User::create([
            'name' => 'Customer', 'email' => 'customer@example.test',
            'password' => bcrypt('password'), 'status' => $status,
            'role_id' => $role->id, 'activation_token' => 'test-activation-token',
        ]);
    }

    public function test_blocked_customer_session_is_logged_out_on_public_and_protected_pages(): void
    {
        $user = $this->customer();
        $this->actingAs($user);
        $user->update(['status' => 'banned']);

        $this->get('/')->assertOk();
        $this->assertGuest('web');
        $this->get('/checkout')->assertRedirect(route('login'));
    }

    public function test_demoted_customer_session_cannot_access_checkout(): void
    {
        $user = $this->customer();
        $staff = Role::firstOrCreate(['name' => 'staff']);
        $this->actingAs($user);
        $user->update(['role_id' => $staff->id]);

        $this->get('/checkout')->assertRedirect(route('login'));
        $this->assertGuest('web');
    }

    public function test_old_activation_link_cannot_unblock_customer(): void
    {
        $user = $this->customer('banned');

        $this->get(route('activate', $user->activation_token))->assertRedirect(route('login'));
        $this->assertSame('banned', $user->fresh()->status);
        $this->assertSame('test-activation-token', $user->fresh()->activation_token);
    }

    public function test_pending_customer_can_activate_once(): void
    {
        $user = $this->customer('pending');

        $this->get(route('activate', $user->activation_token))->assertRedirect(route('login'));
        $this->assertSame('active', $user->fresh()->status);
        $this->assertNull($user->fresh()->activation_token);
    }

    public function test_failed_activation_mail_can_be_resent_without_replacing_token(): void
    {
        $role = Role::firstOrCreate(['name' => 'customer']);
        Mail::shouldReceive('to')->once()->andReturnSelf();
        Mail::shouldReceive('send')->once()->andThrow(new \RuntimeException('SMTP unavailable'));

        $this->post(route('post.register'), [
            'name' => 'Customer', 'email' => 'customer@example.test', 'password' => 'password',
        ])->assertRedirect(route('login'))->assertSessionHas('toastr.type', 'warning');
        $user = User::where('email', 'customer@example.test')->firstOrFail();
        $this->assertSame($role->id, $user->role_id);
        $token = $user->activation_token;

        Mail::swap(new \Illuminate\Mail\MailManager(app()));
        Mail::fake();
        $this->post(route('activation.resend'), ['email' => $user->email])->assertRedirect(route('login'));
        Mail::assertSent(ActivationMail::class, fn ($mail) => $mail->token === $token && $mail->hasTo($user->email));
        $this->assertSame($token, $user->fresh()->activation_token);
    }

    public function test_resend_does_not_email_blocked_or_unknown_accounts(): void
    {
        $user = $this->customer('banned');
        Mail::fake();
        $blocked = $this->post(route('activation.resend'), ['email' => $user->email]);
        $blockedMessage = session('toastr.message');
        $unknown = $this->post(route('activation.resend'), ['email' => 'unknown@example.test']);

        $this->assertSame($blockedMessage, session('toastr.message'));
        Mail::assertNothingSent();
    }

    public function test_resend_is_throttled_without_consuming_the_login_limit(): void
    {
        Mail::fake();
        foreach (range(1, 3) as $unused) {
            $this->post(route('activation.resend'), ['email' => 'unknown@example.test'])->assertRedirect(route('login'));
        }
        $this->post(route('activation.resend'), ['email' => 'unknown@example.test'])->assertStatus(429);
        $this->post(route('post.login'), ['email' => 'unknown@example.test', 'password' => 'wrongpassword'])
            ->assertRedirect(route('login'));
    }

    public function test_admin_login_event_does_not_merge_or_clear_guest_cart(): void
    {
        $role = Role::firstOrCreate(['name' => 'admin']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => bcrypt('password'), 'status' => 'active', 'role_id' => $role->id]);
        session(['cart' => [123 => ['quantity' => 2]]]);

        app(MergeCartAfterLogin::class)->handle(new Login('admin', $admin, false));

        $this->assertSame([123 => ['quantity' => 2]], session('cart'));
        $this->assertDatabaseCount('cart_items', 0);
    }
}
