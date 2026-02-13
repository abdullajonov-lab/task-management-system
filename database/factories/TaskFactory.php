<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'status' => 'pending',
            'creator_id' => User::factory()->manager(),
            'assignee_id' => null,
            'due_date' => fake()->dateTimeBetween('+1 week', '+1 month'),
        ];
    }

    public function assigned(User $user = null): static
    {
        return $this->state([
            'assignee_id' => $user?->id ?? User::factory()->user(),
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(['status' => 'in_progress']);
    }

    public function done(): static
    {
        return $this->state(['status' => 'done']);
    }
}
