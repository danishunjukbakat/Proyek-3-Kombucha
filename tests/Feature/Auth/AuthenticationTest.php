<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(
        string $role = 'pemilik',
        bool $active = true
    ): User {
        return User::factory()->create([
            'role' => $role,
            'is_active' => $active,
            'password' => Hash::make('Password123')
        ]);
    }

    public static function roles(): array
    {
        return [
            ['pemilik'],
            ['persediaan'],
            ['produksi']
        ];
    }

    #[DataProvider('roles')]
    public function test_user_can_login(string $role): void
    {
        $user = $this->makeUser($role);

        $this->post(route('login.process'), [
            'email' => $user->email,
            'password' => 'Password123'
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_password_is_rejected(): void
    {
        $user = $this->makeUser();

        $this->from(route('login'))
            ->post(route('login.process'), [
                'email' => $user->email,
                'password' => 'WrongPassword'
            ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = $this->makeUser('produksi', false);

        $this->post(route('login.process'), [
            'email' => $user->email,
            'password' => 'Password123'
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_guest_cannot_access_dashboard(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_inactive_session_is_rejected(): void
    {
        $user = $this->makeUser('produksi', false);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}