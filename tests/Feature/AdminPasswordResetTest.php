<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        config()->set('dayflow.password_reset_admin_ids', [$admin->id]);

        return $admin;
    }

    private function issueTemporaryPassword(User $admin, User $user): string
    {
        $response = $this->actingAs($admin)->post(route('admin.password-resets.store'), [
            'email' => $user->email,
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.password-resets.create'))
            ->assertSessionHas('admin_temporary_password_once');

        $temporaryPassword = session('admin_temporary_password_once');

        $this->assertIsString($temporaryPassword);
        $this->assertSame(32, strlen($temporaryPassword));

        return $temporaryPassword;
    }

    public function test_admin_login_still_redirects_to_dashboard(): void
    {
        $admin = $this->createAdmin();

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_only_configured_admins_can_access_password_assistance(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertDontSee('Password assistance');

        $this->get(route('admin.password-resets.create'))->assertForbidden();
        $this->post(route('admin.password-resets.store'), ['email' => $user->email])->assertForbidden();
        $this->assertFalse($user->fresh()->must_change_password);

        $this->actingAs($admin)
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('Password assistance')
            ->assertSee(route('admin.password-resets.create'), false);

        $this->actingAs($admin)
            ->get(route('admin.password-resets.create'))
            ->assertOk()
            ->assertSee('Generate temporary password');
    }

    public function test_admin_can_issue_a_one_time_temporary_password(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create();
        $oldRememberToken = $user->remember_token;

        $temporaryPassword = $this->issueTemporaryPassword($admin, $user);

        $user->refresh();

        $this->assertTrue($user->must_change_password);
        $this->assertFalse(Hash::check('password', $user->password));
        $this->assertTrue(Hash::check($temporaryPassword, $user->password));
        $this->assertNotSame($oldRememberToken, $user->remember_token);

        $firstView = $this->get(route('admin.password-resets.create'));
        $firstView->assertOk()->assertSee($temporaryPassword);

        $secondView = $this->get(route('admin.password-resets.create'));
        $secondView->assertOk()->assertDontSee($temporaryPassword);
    }

    public function test_admin_cannot_issue_password_for_self_or_unknown_email(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('admin.password-resets.store'), ['email' => $admin->email])
            ->assertSessionHasErrors('email');

        $this->assertFalse($admin->fresh()->must_change_password);

        $this->post(route('admin.password-resets.store'), ['email' => 'missing@example.com'])
            ->assertSessionHasErrors('email');
    }

    public function test_user_with_temporary_password_changes_it_in_settings_then_logs_in_with_new_password(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create(['email' => 'forgot@example.com']);

        $temporaryPassword = $this->issueTemporaryPassword($admin, $user);

        $this->post('/logout');
        $this->assertGuest();

        $login = $this->post('/login', [
            'email' => $user->email,
            'password' => $temporaryPassword,
        ]);

        $this->assertAuthenticatedAs($user);
        $login->assertRedirect(route('settings.edit').'#update-password');

        $this->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('Change your temporary password')
            ->assertSee('id="update-password"', false)
            ->assertSee('Current temporary password')
            ->assertSee('autofocus', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('Save new password');

        $this->get(route('dashboard'))
            ->assertRedirect(route('settings.edit').'#update-password');

        $this->get(route('profile.edit'))
            ->assertRedirect(route('settings.edit').'#update-password');

        $this->from(route('settings.edit'))
            ->put(route('password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'my-new-password-123',
                'password_confirmation' => 'my-new-password-123',
            ])
            ->assertSessionHasErrorsIn('updatePassword', 'current_password')
            ->assertRedirect(route('settings.edit'));

        $this->assertTrue($user->fresh()->must_change_password);

        $this->from(route('settings.edit'))
            ->put(route('password.update'), [
                'current_password' => $temporaryPassword,
                'password' => $temporaryPassword,
                'password_confirmation' => $temporaryPassword,
            ])
            ->assertSessionHasErrorsIn('updatePassword', 'password');

        $this->assertTrue($user->fresh()->must_change_password);

        $this->from(route('settings.edit'))
            ->put(route('password.update'), [
                'current_password' => $temporaryPassword,
                'password' => 'my-new-password-123',
                'password_confirmation' => 'my-new-password-123',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $user->refresh();

        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check('my-new-password-123', $user->password));
        $this->assertFalse(Hash::check($temporaryPassword, $user->password));

        $this->get(route('dashboard'))->assertOk();

        $this->post('/logout');
        $this->assertGuest();

        $this->post('/login', [
            'email' => $user->email,
            'password' => $temporaryPassword,
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $relogin = $this->post('/login', [
            'email' => $user->email,
            'password' => 'my-new-password-123',
        ]);

        $this->assertAuthenticatedAs($user);
        $relogin->assertRedirect(route('dashboard', absolute: false));
    }
}
