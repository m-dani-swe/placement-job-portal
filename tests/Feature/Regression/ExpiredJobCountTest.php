<?php

namespace Tests\Feature\Regression;

use App\Models\Company;
use App\Models\Opportunity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExpiredJobCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_jobs_are_not_counted_as_published(): void
    {
        $company = Company::factory()->create();
        Opportunity::factory()->for($company)->create();
        Opportunity::factory()->for($company)->create(['deadline' => today()->subDay()]);

        $this->actingAs($company->owner)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('jobs.published', 1)
            ->where('jobs.expired', 1));
    }
}
