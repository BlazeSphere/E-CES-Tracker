<?php

namespace Tests\Feature;

use App\Models\Project;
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

    public function test_any_role_other_than_super_admin_is_scoped(): void
    {
        Project::factory()->create(['department' => 'SIT']);
        Project::factory()->create(['department' => 'SE']);

        // A role that does not exist yet must not see every department.
        $unknownRole = User::factory()->admin('SIT')->create(['role' => 2]);

        $this->assertSame(1, Project::visibleTo($unknownRole)->count());
        $this->assertFalse($unknownRole->canAccessDepartment('SE'));
    }
}
