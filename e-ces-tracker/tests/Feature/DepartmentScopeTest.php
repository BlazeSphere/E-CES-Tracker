<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\School;
use App\Models\Survey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_helpers(): void
    {
        $superAdmin = User::factory()->superAdmin()->make();
        $admin = User::factory()->admin('SIT')->make();

        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertFalse($admin->isSuperAdmin());
        $this->assertTrue($superAdmin->canAccessDepartment('SE'));
        $this->assertTrue($admin->canAccessDepartment('SIT'));
        $this->assertFalse($admin->canAccessDepartment('SE'));
    }

    public function test_visible_to_scopes_projects_and_surveys(): void
    {
        $sit = Project::factory()->create(['department' => 'SIT']);
        $se = Project::factory()->create(['department' => 'SE']);
        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin('SIT')->create();

        foreach ([$sit, $se] as $project) {
            Survey::create(['project_id' => $project->id, 'title' => 'S', 'department' => $project->department, 'status' => 'draft', 'form_data' => '[]', 'created_by' => $superAdmin->id]);
        }

        $this->assertSame(2, Project::visibleTo($superAdmin)->count());
        $this->assertSame([$sit->id], Project::visibleTo($admin)->pluck('id')->all());
        $this->assertSame(['SIT'], Survey::visibleTo($admin)->pluck('department')->all());
    }

    public function test_any_role_outside_the_ces_office_is_scoped(): void
    {
        Project::factory()->create(['department' => 'SIT']);
        Project::factory()->create(['department' => 'SE']);

        // A role that does not exist yet must not see every department.
        $unknownRole = User::factory()->admin('SIT')->create(['role' => 99]);

        $this->assertSame(1, Project::visibleTo($unknownRole)->count());
        $this->assertFalse($unknownRole->canAccessDepartment('SE'));
    }

    public function test_admin_without_department_cannot_be_saved(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin('SIT')->create();
        School::factory()->create(['code' => 'SIT']);

        // Real domain: user validation uses email:rfc,dns.
        $this->actingAs($superAdmin)
            ->post(route('users.store'), [
                'name' => 'No Dept', 'email' => 'ces.nodept.test@gmail.com', 'role' => User::ROLE_ADMIN,
                'status' => 'active', 'department' => '', 'password' => 'password123', 'password_confirmation' => 'password123',
            ])
            ->assertSessionHasErrors('department');

        $this->actingAs($superAdmin)
            ->put(route('users.update', $admin), [
                'edit_user_id' => $admin->id, 'name' => $admin->name, 'email' => 'ces.nodept.test@gmail.com',
                'role' => User::ROLE_ADMIN, 'status' => 'active', 'department' => '',
            ])
            ->assertSessionHasErrors('department');

        $this->assertDatabaseMissing('users', ['email' => 'ces.nodept.test@gmail.com']);
        $this->assertSame('SIT', $admin->fresh()->department);
    }

    public function test_admin_with_null_department_sees_nothing(): void
    {
        $orphan = Project::factory()->create(['department' => null]);
        Project::factory()->create(['department' => 'SIT']);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'department' => null]);
        Survey::create(['project_id' => $orphan->id, 'title' => 'S', 'department' => null, 'status' => 'draft', 'form_data' => '[]', 'created_by' => $admin->id]);

        $this->assertSame(0, Project::visibleTo($admin)->count());
        $this->assertSame(0, Survey::visibleTo($admin)->count());
        $this->assertFalse($admin->canAccessDepartment(null));

        $this->actingAs($admin)
            ->get(route('projects.report', $orphan))
            ->assertForbidden();
    }
}
