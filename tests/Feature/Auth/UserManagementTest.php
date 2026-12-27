<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(
        string $role,
        bool $active = true
    ): User {
        return User::factory()->create([
            'role' => $role,
            'is_active' => $active
        ]);
    }

    public function test_owner_can_access_users(): void
    {
        $owner = $this->makeUser('pemilik');

        $this->actingAs($owner)
            ->get(route('users.index'))
            ->assertOk();
    }

    public function test_owner_can_create_user(): void
    {
        $owner = $this->makeUser('pemilik');

        $this->actingAs($owner)
            ->post(route('users.store'), [
                'name' => 'Staff Produksi',
                'email' => 'staff@example.com',
                'password' => 'Password123',
                'password_confirmation' => 'Password123',
                'role' => 'produksi',
                'is_active' => true
            ])
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'staff@example.com',
            'role' => 'produksi',
            'is_active' => true
        ]);

        $user = User::where('email', 'staff@example.com')->firstOrFail();

        $this->assertTrue(
            Hash::check('Password123', $user->password)
        );
    }

    public function test_owner_can_update_user(): void
    {
        $owner = $this->makeUser('pemilik');
        $user = $this->makeUser('produksi');

        $this->actingAs($owner)
            ->put(route('users.update', $user), [
                'name' => 'Staff Persediaan',
                'email' => $user->email,
                'role' => 'persediaan',
                'is_active' => false
            ])
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Staff Persediaan',
            'role' => 'persediaan',
            'is_active' => false
        ]);
    }

    public static function staffRoles(): array
    {
        return [
            ['persediaan'],
            ['produksi']
        ];
    }

    #[DataProvider('staffRoles')]
    public function test_staff_cannot_manage_users(string $role): void
    {
        $staff = $this->makeUser($role);
        $target = $this->makeUser('produksi');

        $this->actingAs($staff);

        $this->get(route('users.index'))
            ->assertForbidden();

        $this->get(route('users.create'))
            ->assertForbidden();

        $this->get(route('users.edit', $target))
            ->assertForbidden();

        $this->post(route('users.store'), [
            'name' => 'Pengguna Baru',
            'email' => 'baru@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'produksi',
            'is_active' => true
        ])->assertForbidden();

        $this->put(route('users.update', $target), [
            'name' => 'Nama Baru',
            'email' => $target->email,
            'role' => 'pemilik',
            'is_active' => true
        ])->assertForbidden();
    }

    public function test_owner_cannot_deactivate_own_account(): void
    {
        $owner = $this->makeUser('pemilik');

        $this->actingAs($owner)
            ->put(route('users.update', $owner), [
                'name' => $owner->name,
                'email' => $owner->email,
                'role' => 'pemilik',
                'is_active' => false
            ])
            ->assertSessionHasErrors('role');

        $this->assertTrue($owner->fresh()->is_active);
    }

    public function test_user_policy(): void
    {
        $owner = $this->makeUser('pemilik');
        $staff = $this->makeUser('produksi');
        $inactiveOwner = $this->makeUser('pemilik', false);

        $this->assertTrue($owner->can('create', User::class));
        $this->assertTrue($owner->can('update', $staff));

        $this->assertFalse($staff->can('create', User::class));
        $this->assertFalse($staff->can('update', $owner));

        $this->assertFalse(
            $inactiveOwner->can('create', User::class)
        );
    }

    public function test_inventory_staff_cannot_create_batch(): void
    {
        $staff = $this->makeUser('persediaan');

        $this->actingAs($staff)
            ->get(route('batches.create'))
            ->assertForbidden();
    }
}