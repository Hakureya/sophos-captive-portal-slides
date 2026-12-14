<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
