<?php

namespace Database\Factories;

use App\Models\CandidateProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CandidateProfile>
 */
class CandidateProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'headline' => fake()->jobTitle(),
            'bio' => fake()->sentence(),
            'city' => fake()->randomElement(['Peshawar', 'Mardan', 'Islamabad', 'Lahore', 'Karachi']),
            'experience_years' => fake()->numberBetween(0, 10),
            'visibility' => fake()->randomElement(['private', 'searchable']),
        ];
    }
}
