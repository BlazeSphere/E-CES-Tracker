<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserLockoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        School::factory()->create(['code' => 'SIT']);
    }

    // Real domain: user validation uses email:rfc,dns.
    private function payload(User $user, array $overrides = []): array
    {
        return array_merge([
            'edit_user_id' => $user->id,
            'name' => $user->name,
            'email' => 'ces.lockout.test@gmail.com',
            'role' => User::ROLE_SUPER_ADMIN,
            'status' => 'active',
            'department' => null,
        ], $overrides);
    }

    public function test_sole_super_admin_cannot_demote_self(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)
            ->put(route('users.update', $superAdmin), $this->payload($superAdmin, ['role' => User::ROLE_ADMIN, 'department' => 'SIT']))
            ->assertSessionHasErrors('role');

        $this->assertTrue($superAdmin->fresh()->isSuperAdmin());
    }

    public function test_sole_super_admin_cannot_deactivate_self(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)
            ->put(route('users.update', $superAdmin), $this->payload($superAdmin, ['status' => 'Deactivated']))
            ->assertSessionHasErrors('role');

        $this->assertSame('active', $superAdmin->fresh()->status);
    }

    public function test_inactive_super_admins_do_not_count_as_a_backup(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        User::factory()->superAdmin()->inactive()->create();

        $this->actingAs($superAdmin)
            ->put(route('users.update', $superAdmin), $this->payload($superAdmin, ['role' => User::ROLE_ADMIN, 'department' => 'SIT']))
            ->assertSessionHasErrors('role');
    }

    public function test_super_admin_can_be_demoted_when_another_active_one_exists(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $other = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)
            ->put(route('users.update', $other), $this->payload($other, ['role' => User::ROLE_ADMIN, 'department' => 'SIT']))
            ->assertSessionHasNoErrors();

        $this->assertFalse($other->fresh()->isSuperAdmin());
    }
}
