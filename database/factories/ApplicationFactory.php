<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'opportunity_id' => Opportunity::factory(),
            'candidate_id' => User::factory(),
            'cover_note' => fake()->sentence(),
        ];
    }
}
