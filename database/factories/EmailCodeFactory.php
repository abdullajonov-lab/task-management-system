<?php

namespace Database\Factories;

use App\Models\EmailCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailCode>
 */
class EmailCodeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'email' => fake()->safeEmail(),
            'code' => str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
            'expires_at' => now()->addMinutes(5),
            'used' => false,
        ];
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subMinute()]);
    }

    public function used(): static
    {
        return $this->state(['used' => true]);
    }
}
