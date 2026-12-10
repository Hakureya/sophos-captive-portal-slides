<?php
namespace Tests\Feature;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_viewer_cannot_modify_slides_and_editor_cannot_open_settings(): void
    {
        $this->actingAs($this->user('viewer'))->post('/slides', ['title' => 'x'])->assertForbidden();
        $this->actingAs($this->user('viewer'))->get('/slides')->assertOk();

        $editor = $this->user('editor');
        $this->actingAs($editor)->get('/slides/create')->assertOk();
        $this->actingAs($editor)->get('/settings')->assertForbidden();
        $this->actingAs($editor)->get('/users')->assertForbidden();

        $this->actingAs($this->user('admin'))->get('/settings')->assertOk();
    }

    public function test_must_change_password_redirects_to_account_page(): void
    {
        $u = $this->user('admin');
        $u->forceFill(['must_change_password' => true])->save();
        $this->actingAs($u)->get('/dashboard')->assertRedirect(route('account.edit'));
        $this->actingAs($u)->get('/account')->assertOk();
    }

    public function test_login_is_rate_limited_per_email_and_ip(): void
    {
        $u = $this->user('admin');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $u->email, 'password' => 'salah']);
        }
        $this->post('/login', ['email' => $u->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_two_factor_login_flow(): void
    {
        $secret = Totp::secret();
        $u = $this->user('admin');
        $u->forceFill(['two_factor_enabled' => true, 'two_factor_secret' => Crypt::encryptString($secret)])->save();

        $this->post('/login', ['email' => $u->email, 'password' => 'password'])->assertRedirect(route('2fa.challenge'));
        $this->assertGuest();

        $this->post('/two-factor', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/two-factor', ['code' => Totp::code($secret)])->assertRedirect();
        $this->assertAuthenticatedAs($u);
    }

    public function test_recovery_code_works_once(): void
    {
        $u = $this->user('admin');
        $u->forceFill([
            'two_factor_enabled' => true,
            'two_factor_secret'  => Crypt::encryptString(Totp::secret()),
            'two_factor_recovery' => json_encode([Hash::make('abcd-efgh')]),
        ])->save();

        $this->post('/login', ['email' => $u->email, 'password' => 'password']);
        $this->post('/two-factor', ['code' => 'abcd-efgh'])->assertRedirect();
        $this->assertAuthenticatedAs($u);
        $this->assertSame([], json_decode($u->fresh()->two_factor_recovery, true));
    }

    public function test_last_admin_cannot_be_deleted_or_demoted(): void
    {
        $admin = $this->user('admin');
        $other = $this->user('editor');

        $this->actingAs($admin)->delete("/users/{$admin->id}")->assertSessionHas('err');
        $this->actingAs($admin)->put("/users/{$admin->id}", ['name' => 'A', 'email' => $admin->email, 'role' => 'viewer'])->assertSessionHas('err');
        $this->assertSame('admin', $admin->fresh()->role);
        $this->actingAs($admin)->delete("/users/{$other->id}")->assertSessionHas('ok');
    }
}
