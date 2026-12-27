<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): User
    {
        return User::factory()->create([
            'role' => 'produksi',
            'is_active' => true,
            'password' => Hash::make('PasswordLama123')
        ]);
    }

    public function test_user_can_change_password(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'PasswordLama123',
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123'
            ])
            ->assertRedirect(route('profile.password.edit'));

        $this->assertTrue(
            Hash::check('PasswordBaru123', $user->fresh()->password)
        );

        $this->assertFalse(
            Hash::check('PasswordLama123', $user->fresh()->password)
        );
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'PasswordSalah',
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123'
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(
            Hash::check('PasswordLama123', $user->fresh()->password)
        );
    }

    public function test_password_confirmation_must_match(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'PasswordLama123',
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBerbeda123'
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_guest_cannot_change_password(): void
    {
        $this->get(route('profile.password.edit'))
            ->assertRedirect(route('login'));
    }
}