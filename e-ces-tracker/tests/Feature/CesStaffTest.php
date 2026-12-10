<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CesStaffTest extends TestCase
{
    use RefreshDatabase;

    public function test_ces_staff_sees_every_department(): void
    {
        $staff = User::factory()->cesStaff()->create();
        Project::factory()->create(['department' => 'SIT']);
        Project::factory()->create(['department' => 'SE']);

        $this->assertTrue($staff->seesAllDepartments());
        $this->assertFalse($staff->isSuperAdmin());
        $this->assertTrue($staff->canAccessDepartment('SE'));
        $this->assertSame(2, Project::visibleTo($staff)->count());
        $this->assertSame('CES Staff', $staff->role_name);
    }

    public function test_ces_staff_can_open_shared_pages_and_settings(): void
    {
        $staff = User::factory()->cesStaff()->create();

        foreach (['dashboard', 'projects.index', 'surveys.index', 'archive.index', 'reports.index', 'settings.index'] as $route) {
            $this->actingAs($staff)->get(route($route))->assertOk();
        }
    }

    public function test_ces_staff_cannot_manage_users_read_audit_log_or_permanently_delete(): void
    {
        $staff = User::factory()->cesStaff()->create();
        $project = Project::factory()->create(['department' => 'SIT']);
        $project->delete();

        $this->actingAs($staff)->get(route('users.index'))->assertForbidden();
        $this->actingAs($staff)->post(route('users.store'), [])->assertForbidden();
        $this->actingAs($staff)->get(route('audit-logs.index'))->assertForbidden();
        $this->actingAs($staff)->delete(route('archive.projects.destroy', $project->id))->assertForbidden();
        $this->assertSoftDeleted($project);
    }

    public function test_admin_still_cannot_open_settings(): void
    {
        $this->actingAs(User::factory()->admin('SIT')->create())
            ->get(route('settings.index'))
            ->assertForbidden();
    }

    public function test_dashboard_hides_audit_log_and_user_tools_from_ces_staff(): void
    {
        $this->actingAs(User::factory()->cesStaff()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('audit-logs.index'))
            ->assertDontSee(route('users.index'));
    }

    public function test_ces_staff_must_pick_a_school_for_a_project(): void
    {
        School::factory()->create(['code' => 'SE']);
        $staff = User::factory()->cesStaff()->create();

        $this->actingAs($staff)
            ->post(route('projects.store'), ['project_name' => 'No school'])
            ->assertSessionHasErrors('department');
    }

    public function test_super_admin_can_create_ces_staff_without_a_department(): void
    {
        School::factory()->create(['code' => 'SIT']);
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)->post(route('users.store'), [
            'name' => 'Office Staff',
            'email' => 'ces.staff.test@gmail.com',
            'role' => User::ROLE_CES_STAFF,
            'status' => 'active',
            'department' => 'SIT', // ignored: CES Staff works across all schools
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasNoErrors();

        $staff = User::where('email', 'ces.staff.test@gmail.com')->firstOrFail();
        $this->assertSame(User::ROLE_CES_STAFF, $staff->role);
        $this->assertNull($staff->department);
    }

    public function test_unknown_role_is_rejected(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)->post(route('users.store'), [
            'name' => 'X',
            'email' => 'unknown.role.test@gmail.com',
            'role' => 99,
            'status' => 'active',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('role');
    }
}
