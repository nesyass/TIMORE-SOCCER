<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\AdminRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProfilePublicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_requires_password_and_can_sign_in_with_new_username(): void
    {
        $this->get('/admin/profile')->assertForbidden();
        $admin = User::factory()->create(['is_admin' => true, 'password' => 'old-password']);
        $this->actingAs($admin)->get('/admin/profile')->assertOk();
        $usernameFields = ['change' => 'username', 'username' => 'admin.qa'];
        $passwordFields = ['change' => 'password', 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123'];
        $this->put('/admin/profile', $usernameFields + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertNull($admin->refresh()->username);
        $this->put('/admin/profile', $usernameFields + ['current_password' => 'old-password'])->assertSessionHasNoErrors();
        $this->put('/admin/profile', $passwordFields + ['current_password' => 'old-password'])->assertSessionHasNoErrors();
        $this->get('/admin/profile')->assertOk();
        $this->post('/admin/logout');
        $this->post('/login', ['login' => 'admin.qa', 'password' => $passwordFields['password']])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'web');
    }

    public function test_archived_achievement_stays_private(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach (['achievements','coaches','tournaments'] as $section) {
            $this->get('/admin/'.$section)->assertOk()->assertDontSee('Draf')->assertSee('Arsip');
        }
        $this->post('/admin/achievements', ['title'=>'Penghargaan Rahasia','status'=>'archived'])->assertSessionHasNoErrors();
        $this->assertSame('archived', AdminRecord::whereTitle('Penghargaan Rahasia')->sole()->status);
        $this->get('/prestasi')->assertDontSee('Penghargaan Rahasia');
    }
}
