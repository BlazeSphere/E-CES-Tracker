<?php

namespace Tests\Feature;

use App\Models\AdoptedCommunity;
use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityStatsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Category::factory()->create(['name' => 'Health']);

        [$pachoca, $lalud, $balite] = collect(['Pachoca', 'Lalud', 'Balite'])->map(
            fn ($name) => AdoptedCommunity::create(['name' => "Barangay {$name}", 'code' => strtoupper(substr($name, 0, 3)), 'address' => 'Calapan City'])
        )->all();
        AdoptedCommunity::create(['name' => 'Barangay Unused', 'code' => 'UNU', 'address' => 'Calapan City']);

        // SIT reaches Pachoca twice and Lalud once; SE reaches Balite (Health).
        Project::factory()->count(2)->create(['department' => 'SIT', 'adopted_community_id' => $pachoca->id]);
        Project::factory()->create(['department' => 'SIT', 'adopted_community_id' => $lalud->id]);
        Project::factory()->create(['department' => 'SIT', 'adopted_community_id' => null]);
        Project::factory()->create(['department' => 'SE', 'category' => 'Health', 'adopted_community_id' => $balite->id]);
    }

    public function test_super_admin_dashboard_counts_every_adopted_community(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/dashboard')
            ->assertViewHas('communitiesCount', 4);
    }

    public function test_admin_dashboard_counts_distinct_communities_their_projects_reach(): void
    {
        $this->actingAs(User::factory()->admin('SIT')->create())
            ->get('/dashboard')
            ->assertViewHas('communitiesCount', 2);
    }

    public function test_dashboard_project_table_shows_the_community_name(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/dashboard')
            ->assertSee('Barangay Pachoca');
    }

    public function test_reports_active_communities_follow_scope_and_filters(): void
    {
        $stat = fn (User $user, array $query = []) => $this->actingAs($user)
            ->get(route('reports.index', $query))
            ->viewData('stats')['activeCommunities'];

        $superAdmin = User::factory()->superAdmin()->create();

        $this->assertSame(3, $stat($superAdmin));
        $this->assertSame(1, $stat($superAdmin, ['category' => 'Health']));
        $this->assertSame(2, $stat(User::factory()->admin('SIT')->create()));
    }
}
