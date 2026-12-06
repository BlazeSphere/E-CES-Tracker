<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->superAdmin()->create();
    }

    public function test_super_admin_can_create_a_category(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('settings.category.store'), ['name' => 'Livelihood'])
            ->assertRedirect(route('settings.index', ['tab' => 'categories']));

        $this->assertDatabaseHas('categories', ['name' => 'Livelihood']);
    }

    public function test_category_names_must_be_unique(): void
    {
        Category::factory()->create(['name' => 'Health']);

        $this->actingAs($this->superAdmin)
            ->post(route('settings.category.store'), ['name' => 'Health'])
            ->assertSessionHasErrors('name');
    }

    public function test_renaming_a_category_updates_its_projects_including_archived_ones(): void
    {
        $category = Category::factory()->create(['name' => 'Health']);
        $active = Project::factory()->create(['category' => 'Health']);
        $archived = Project::factory()->create(['category' => 'Health']);
        $archived->delete();
        $other = Project::factory()->create(['category' => 'Outreach']);

        $this->actingAs($this->superAdmin)
            ->post(route('settings.category.store'), ['id' => $category->id, 'name' => 'Health & Wellness'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Health & Wellness', $category->fresh()->name);
        $this->assertSame('Health & Wellness', $active->fresh()->category);
        $this->assertSame('Health & Wellness', Project::withTrashed()->find($archived->id)->category);
        $this->assertSame('Outreach', $other->fresh()->category);
    }

    public function test_deleting_a_category_in_use_is_blocked(): void
    {
        $category = Category::factory()->create(['name' => 'Health']);
        Project::factory()->count(2)->create(['category' => 'Health']);

        $this->actingAs($this->superAdmin)
            ->delete(route('settings.category.destroy', $category))
            ->assertSessionHasErrors(['category' => 'Cannot delete "Health": used by 2 projects.']);

        $this->assertModelExists($category);
    }

    public function test_deleting_a_category_used_only_by_archived_projects_is_blocked(): void
    {
        $category = Category::factory()->create(['name' => 'Health']);
        Project::factory()->create(['category' => 'Health'])->delete();

        $this->actingAs($this->superAdmin)
            ->delete(route('settings.category.destroy', $category))
            ->assertSessionHasErrors('category');

        $this->assertModelExists($category);
    }

    public function test_deleting_an_unused_category_works(): void
    {
        $category = Category::factory()->create(['name' => 'Health']);

        $this->actingAs($this->superAdmin)
            ->delete(route('settings.category.destroy', $category))
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($category);
    }

    public function test_admins_cannot_manage_categories(): void
    {
        $this->actingAs(User::factory()->admin('SIT')->create())
            ->post(route('settings.category.store'), ['name' => 'Livelihood'])
            ->assertForbidden();
    }

    public function test_project_with_unknown_category_is_rejected(): void
    {
        $admin = User::factory()->admin('SIT')->create();

        $this->actingAs($admin)
            ->post('/projects', [
                'project_name' => 'Tree Planting',
                'description' => 'Planting trees.',
                'category' => 'Not A Category',
                'status' => Project::STATUS_PLANNED,
                'user_id' => $admin->id,
            ])
            ->assertSessionHasErrors('category');
    }

    public function test_dropdowns_list_categories_from_the_table(): void
    {
        Category::factory()->create(['name' => 'Livelihood']);

        $this->actingAs($this->superAdmin)->get('/projects')
            ->assertOk()
            ->assertSee('<option value="Livelihood">', false);

        $this->actingAs($this->superAdmin)->get('/reports')
            ->assertOk()
            ->assertSee('value="Livelihood"', false);

        $this->actingAs($this->superAdmin)->get(route('settings.index', ['tab' => 'categories']))
            ->assertOk()
            ->assertSee('Livelihood');
    }
}
