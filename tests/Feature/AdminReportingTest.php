<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use App\Services\AnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminReportingTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_posts_stay_hidden_until_an_admin_approves_them(): void
    {
        $company = Company::factory()->create();
        $this->actingAs($company->owner)->post('/opportunities', [
            'company_id' => $company->id, 'title' => 'Developer', 'description' => 'Build things.',
            'type' => 'full_time', 'work_mode' => 'remote', 'status' => 'active',
        ]);
        $job = Opportunity::sole();
        $this->assertSame('pending', $job->moderation_status);

        $candidate = User::factory()->create();
        $this->actingAs($candidate)->get("/opportunities/{$job->id}")->assertNotFound();
        $this->post("/opportunities/{$job->id}/apply")->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->patch("/admin/opportunities/{$job->id}", ['decision' => 'approved'])->assertSessionHas('success');
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.opportunity_approved']);

        $this->actingAs($candidate)->get("/opportunities/{$job->id}")->assertOk();
    }

    public function test_only_admins_can_moderate_or_read_the_log(): void
    {
        $job = Opportunity::factory()->create();

        foreach ([User::factory()->create(), $job->company->owner] as $user) {
            $this->actingAs($user)->get('/admin/logs')->assertForbidden();
            $this->patch("/admin/opportunities/{$job->id}", ['decision' => 'rejected'])->assertForbidden();
        }

        $this->actingAs(User::factory()->admin()->create())->get('/admin/logs')
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Logs'));
    }

    public function test_report_figures_are_correct(): void
    {
        $job = Opportunity::factory()->create(['city' => 'Mardan', 'type' => 'internship']);
        $reviewed = Application::factory()->for($job)->create(['created_at' => now()->subHours(10)]);
        Application::factory()->for($job)->create();
        $history = $reviewed->statusHistories()->make(['from_status' => 'submitted', 'to_status' => 'reviewing']);
        $history->changed_by = $job->company->owner_id;
        $history->save();

        $report = app(AnalyticsService::class)->summary();

        $this->assertSame(2, $report['stages']['submitted']);
        $this->assertSame([['label' => 'internship', 'total' => 1]], $report['rolesByType']);
        $this->assertSame([['label' => 'Mardan', 'total' => 1]], $report['rolesByCity']);
        $this->assertEqualsWithDelta(10, $report['hoursToFirstReview'], 0.1);
    }

    public function test_the_cache_is_cleared_when_data_changes(): void
    {
        $service = app(AnalyticsService::class);
        $this->assertSame(0, $service->summary()['totalApplications']);
        $this->assertTrue(Cache::has(AnalyticsService::CACHE_KEY));

        Application::factory()->create();

        $this->assertSame(1, $service->summary()['totalApplications']);
    }

    public function test_a_failing_report_does_not_break_the_admin_page(): void
    {
        Cache::shouldReceive('remember')->andThrow(new \RuntimeException('Cache is down.'));
        Cache::shouldReceive('forget');

        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('analytics', null));
    }
}
