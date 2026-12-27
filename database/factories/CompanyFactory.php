<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'owner_id' => User::factory()->employer(),
            'name' => fake()->company(),
            'slug' => fake()->unique()->slug(3),
            'industry' => fake()->randomElement(['Software', 'Finance', 'Education', 'Retail']),
            'city' => fake()->randomElement(['Peshawar', 'Mardan', 'Islamabad', 'Lahore', 'Karachi']),
            'website' => 'https://example.com',
        ];
    }
}
