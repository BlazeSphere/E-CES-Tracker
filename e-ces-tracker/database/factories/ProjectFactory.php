<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'project_name' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'category' => 'Outreach',
            'department' => 'SIT',
            'status' => Project::STATUS_PLANNED,
            'budget' => fake()->numberBetween(1000, 50000),
            'volunteers_count' => fake()->numberBetween(0, 50),
            'beneficiaries_count' => fake()->numberBetween(0, 300),
            'completion_percentage' => 0,
            'impact_score' => 0,
        ];
    }
}
