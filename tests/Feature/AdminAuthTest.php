<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_admin_dashboard(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_log_in_and_view_dashboard(): void
    {
        $password = Str::random(24);
        $user = User::factory()->admin()->create(['password' => $password]);

        $this->post('/admin/login', [
            'email' => $user->email,
            'password' => $password,
        ])->assertRedirect(route('admin.dashboard'));

        $this->get('/admin')->assertOk()->assertSee('Dashboard');
    }

    public function test_invalid_login_is_rejected(): void
    {
        $this->post('/admin/login', [
            'email' => 'unknown@example.test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    public function test_admin_can_view_and_delete_a_message(): void
    {
        $user = User::factory()->admin()->create();
        $message = ContactMessage::query()->create([
            'name' => 'Sara Ali',
            'email' => 'sara@example.com',
            'subject' => 'Website rebuild',
            'message' => 'Please help us rebuild the company site.',
            'status' => 'new',
        ]);

        $this->actingAs($user)
            ->get(route('admin.messages.show', $message))
            ->assertOk()
            ->assertSee('Sara Ali');

        $this->actingAs($user)
            ->delete(route('admin.messages.destroy', $message))
            ->assertRedirect(route('admin.messages.index'));

        $this->assertDatabaseMissing('contact_messages', ['id' => $message->id]);
    }

    public function test_a_regular_account_cannot_log_into_or_access_admin(): void
    {
        $password = Str::random(24);
        $user = User::factory()->create(['password' => $password]);

        $this->post('/admin/login', ['email' => $user->email, 'password' => $password])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($user)->get('/admin/messages')->assertForbidden();
    }

    public function test_password_change_rejects_other_sessions_and_revokes_remember_tokens(): void
    {
        $originalPassword = Str::random(24);
        $newPassword = Str::random(24).'aA1!';
        $admin = User::factory()->admin()->create(['password' => $originalPassword]);
        $previousHash = Auth::hashPasswordForCookie($admin->getAuthPassword());

        $this->actingAs($admin)->withSession(['password_hash_web' => $previousHash])
            ->put('/admin/password', [
                'current_password' => $originalPassword,
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
            ])->assertRedirect()
            ->assertSessionHas('success')
            ->assertCookieExpired(Auth::getRecallerName());

        $admin->refresh();
        $this->assertTrue(Hash::check($newPassword, $admin->getAuthPassword()));
        $this->assertNull($admin->remember_token);
        $this->get('/admin')->assertOk();

        $this->withSession(['password_hash_web' => $previousHash])
            ->get('/admin')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }
}
