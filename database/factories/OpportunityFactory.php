<?php

namespace Database\Factories;

use App\Enums\OpportunityStatus;
use App\Models\Company;
use App\Models\Opportunity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Opportunity>
 */
class OpportunityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'posted_by' => fn (array $attributes) => Company::find($attributes['company_id'])->owner_id,
            'title' => fake()->jobTitle(),
            'slug' => fake()->unique()->slug(4),
            'description' => fake()->paragraphs(3, true),
            'type' => fake()->randomElement(['full_time', 'part_time', 'internship', 'contract']),
            'work_mode' => fake()->randomElement(['onsite', 'remote', 'hybrid']),
            'city' => fake()->randomElement(['Peshawar', 'Mardan', 'Islamabad', 'Lahore', 'Karachi']),
            'salary_min' => 50000,
            'salary_max' => 90000,
            'status' => OpportunityStatus::Active,
            'deadline' => now()->addDays(30),
            'published_at' => now(),
        ];
    }
}
