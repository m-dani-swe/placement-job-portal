<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_sees_only_their_own_numbers(): void
    {
        $mine = Application::factory()->create();
        Application::factory()->create();

        $this->actingAs($mine->candidate)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/Candidate')
            ->where('completeness.percent', 0)
            ->where('statusCounts.submitted', 1)
            ->where('auth.user.role', 'candidate')
            ->missing('auth.user.password'));
    }

    public function test_employer_sees_only_their_own_numbers(): void
    {
        $company = Company::factory()->create();
        $job = Opportunity::factory()->for($company)->create();
        Opportunity::factory()->for($company)->create(['status' => 'draft']);
        Application::factory()->for($job)->create();
        Application::factory()->create();

        $this->actingAs($company->owner)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/Employer')
            ->where('jobs.published', 1)
            ->where('jobs.draft', 1)
            ->where('totalApplicants', 1)
            ->where('funnel.submitted', 1)
            ->where('funnel.hired', 0));
    }

    public function test_employer_can_create_a_company_and_post_an_opportunity(): void
    {
        $employer = User::factory()->employer()->create();

        $this->actingAs($employer)->post('/companies', ['name' => 'Example Ltd'])->assertSessionHas('success');

        $this->post('/opportunities', [
            'company_id' => $employer->companies()->first()->id,
            'title' => 'Developer',
            'description' => 'Build things.',
            'type' => 'full_time',
            'work_mode' => 'remote',
            'status' => 'active',
        ])->assertRedirect('/dashboard')->assertSessionHas('success');

        $this->assertDatabaseHas('opportunities', ['title' => 'Developer']);
    }

    public function test_applying_twice_shows_an_error_banner(): void
    {
        $job = Opportunity::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->post("/opportunities/{$job->id}/apply")->assertSessionHas('success');
        $this->post("/opportunities/{$job->id}/apply")->assertSessionHas('error');
        $this->assertDatabaseCount('applications', 1);
    }

    public function test_pages_are_limited_by_role(): void
    {
        $this->actingAs(User::factory()->create())->get('/opportunities/create')->assertForbidden();
        $this->actingAs(User::factory()->employer()->create())->get('/candidate/profile')->assertForbidden();
    }

    public function test_candidate_profile_raises_completeness(): void
    {
        $candidate = User::factory()->create();

        $this->actingAs($candidate)->put('/candidate/profile', [
            'headline' => 'Developer',
            'bio' => 'Synthetic bio.',
            'city' => 'Mardan',
            'experience_years' => 0,
            'visibility' => 'private',
            'skill_ids' => [],
            'educations' => [],
            'experiences' => [],
        ])->assertSessionHasNoErrors();

        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('completeness.percent', 50));
    }
}
