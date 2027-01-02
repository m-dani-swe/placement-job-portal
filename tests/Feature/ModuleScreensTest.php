<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ModuleScreensTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_candidate_lists_and_withdraws_only_their_own_application(): void
    {
        $mine = Application::factory()->create();
        $other = Application::factory()->create();

        $this->actingAs($mine->candidate)->get('/applications')
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Applications/Index')->has('applications.data', 1));
        $this->actingAs($mine->candidate)->patch("/applications/{$other->id}/withdraw")->assertForbidden();
        $this->actingAs($mine->candidate)->patch("/applications/{$mine->id}/withdraw")->assertSessionHas('success');

        $this->assertSame(ApplicationStatus::Withdrawn, $mine->fresh()->status);
        $this->assertSame(ApplicationStatus::Submitted, $other->fresh()->status);
    }

    public function test_status_changes_show_as_notifications_and_can_be_marked_read(): void
    {
        $application = Application::factory()->create();
        $candidate = $application->candidate;
        $owner = $application->opportunity->company->owner;

        $this->actingAs($owner)->patch("/applications/{$application->id}/status", ['status' => 'reviewing']);

        $this->actingAs($candidate)->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Notifications/Index')
            ->where('unreadNotifications', 1)
            ->where('notifications.data.0.to', 'reviewing'));

        $this->actingAs($candidate)->patch('/notifications/read');

        $this->assertSame(0, $candidate->unreadNotifications()->count());
    }

    public function test_an_employer_edits_their_company_but_not_another(): void
    {
        $company = Company::factory()->create();
        $other = Company::factory()->create();

        $this->actingAs($company->owner)->patch("/companies/{$company->id}", ['name' => 'New Name'])->assertSessionHas('success');
        $this->actingAs($company->owner)->patch("/companies/{$other->id}", ['name' => 'Taken Over'])->assertForbidden();

        $this->assertSame('New Name', $company->fresh()->name);
        $this->assertNotSame('Taken Over', $other->fresh()->name);
    }

    public function test_an_employer_tags_skills_and_sees_their_own_posts(): void
    {
        $company = Company::factory()->create();
        Opportunity::factory()->create();
        $skill = Skill::create(['name' => 'Laravel']);

        $this->actingAs($company->owner)->post('/opportunities', [
            'company_id' => $company->id, 'title' => 'Developer', 'description' => 'Build things.',
            'type' => 'full_time', 'work_mode' => 'remote', 'status' => 'draft', 'skill_ids' => [$skill->id],
        ])->assertSessionHasNoErrors();

        $this->assertTrue($company->opportunities()->first()->skills->contains($skill));
        $this->actingAs($company->owner)->get('/my-opportunities')
            ->assertInertia(fn (AssertableInertia $page) => $page->has('opportunities.data', 1));
    }

    public function test_only_admins_manage_the_skill_list(): void
    {
        $this->actingAs(User::factory()->create())->post('/admin/skills', ['name' => 'Rust'])->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/admin/skills', ['name' => 'Rust'])->assertSessionHas('success');
        $this->actingAs($admin)->post('/admin/skills', ['name' => 'Rust'])->assertSessionHasErrors('name');

        $this->actingAs($admin)->delete('/admin/skills/'.Skill::firstWhere('name', 'Rust')->id);

        $this->assertDatabaseMissing('skills', ['name' => 'Rust']);
    }
}
