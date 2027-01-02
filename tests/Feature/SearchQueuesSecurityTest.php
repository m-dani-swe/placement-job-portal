<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\Skill;
use App\Models\User;
use App\Notifications\ApplicationStatusChangedNotification;
use App\Services\ApplicationStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class SearchQueuesSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_returns_only_opted_in_matching_candidates(): void
    {
        $skill = Skill::create(['name' => 'Laravel']);
        $match = CandidateProfile::factory()->create(['visibility' => 'searchable', 'city' => 'Mardan', 'experience_years' => 3, 'headline' => 'Backend developer']);
        $match->user->skills()->attach($skill);
        $hidden = CandidateProfile::factory()->create(['visibility' => 'private', 'city' => 'Mardan', 'experience_years' => 3, 'headline' => 'Backend developer']);
        $hidden->user->skills()->attach($skill);
        CandidateProfile::factory()->create(['visibility' => 'searchable', 'city' => 'Lahore', 'experience_years' => 1]);

        $this->actingAs(User::factory()->employer()->create())
            ->get("/candidates?keyword=backend&city=Mardan&min_experience=2&skills[]={$skill->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('candidates.total', 1)
                ->where('candidates.data.0.name', $match->user->name)
                ->missing('candidates.data.0.email'));

        $this->actingAs(User::factory()->create())->get('/candidates')->assertForbidden();
    }

    public function test_a_status_change_is_recorded_and_the_candidate_is_notified(): void
    {
        Notification::fake();
        $application = Application::factory()->create();
        $owner = $application->opportunity->company->owner;

        $this->actingAs($owner)->patch("/applications/{$application->id}/status", ['status' => 'reviewing'])->assertSessionHas('success');

        $this->assertSame('reviewing', $application->refresh()->status->value);
        $this->assertDatabaseHas('audit_logs', ['action' => 'application.status_changed', 'actor_id' => $owner->id]);
        Notification::assertSentTo($application->candidate, ApplicationStatusChangedNotification::class, fn ($notification) => $notification->afterCommit === true);

        $this->patch("/applications/{$application->id}/status", ['status' => 'hired'])->assertSessionHasErrors('status');
        $this->patch("/applications/{$application->id}/status", ['status' => 'withdrawn'])->assertSessionHasErrors('status');
        $this->actingAs(User::factory()->employer()->create())
            ->patch("/applications/{$application->id}/status", ['status' => 'rejected'])->assertForbidden();
        Notification::assertCount(1);
    }

    public function test_nothing_is_sent_when_the_transaction_rolls_back(): void
    {
        // The sync queue would send at once if the job did not wait for the commit.
        config(['queue.default' => 'sync', 'mail.default' => 'array']);
        $application = Application::factory()->create();
        $owner = $application->opportunity->company->owner;
        $sent = fn () => app('mailer')->getSymfonyTransport()->messages()->count();

        try {
            DB::transaction(function () use ($owner, $application) {
                app(ApplicationStatusService::class)->transition($owner, $application, ApplicationStatus::Reviewing);

                throw new RuntimeException('Something failed later.');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(0, $sent());

        app(ApplicationStatusService::class)->transition($owner, $application->fresh(), ApplicationStatus::Reviewing);
        $this->assertSame(1, $sent());
    }

    public function test_publish_close_and_moderation_are_logged_and_logs_cannot_change(): void
    {
        $company = Company::factory()->create();
        $job = Opportunity::factory()->for($company)->create(['status' => 'draft']);

        $this->actingAs($company->owner)->patch("/opportunities/{$job->id}/status", ['status' => 'active'])->assertSessionHas('success');
        $this->patch("/opportunities/{$job->id}/status", ['status' => 'closed']);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->patch("/admin/companies/{$company->id}", ['decision' => 'verified']);
        $this->patch("/admin/users/{$company->owner_id}/deactivate");
        $this->patch("/admin/users/{$admin->id}/deactivate")->assertForbidden();

        $this->assertSame(
            ['opportunity.published', 'opportunity.closed', 'admin.company_moderated', 'admin.user_deactivated'],
            AuditLog::orderBy('id')->pluck('action')->all(),
        );
        $this->get('/admin/logs')->assertInertia(fn (Assert $page) => $page->component('Admin/Logs')->has('logs.data', 4));

        $this->expectException(LogicException::class);
        AuditLog::first()->update(['action' => 'changed']);
    }

    public function test_resumes_have_uuid_names_and_only_the_right_people_can_download_them(): void
    {
        Storage::fake('local');
        $job = Opportunity::factory()->create();
        $candidate = User::factory()->create();

        $this->actingAs($candidate)->post("/opportunities/{$job->id}/apply", [
            'resume' => UploadedFile::fake()->create('My Name CV.docx', 4000, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ])->assertSessionHas('success');

        $application = $candidate->applications()->first();
        $this->assertTrue(Str::isUuid(pathinfo($application->resume_path, PATHINFO_FILENAME)));
        $url = "/applications/{$application->id}/resume";

        $this->get($url)->assertDownload("resume-{$application->id}.docx");
        $this->actingAs($job->company->owner)->get($url)->assertDownload();
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs(User::factory()->employer()->create())->get($url)->assertForbidden();

        auth()->logout();
        $this->get($url)->assertRedirect('/login');
    }

    public function test_applicant_list_is_only_for_the_owner(): void
    {
        $application = Application::factory()->create();
        $url = "/opportunities/{$application->opportunity_id}/applicants";

        $this->actingAs($application->opportunity->company->owner)->get($url)
            ->assertInertia(fn (Assert $page) => $page->component('Opportunities/Applicants')->where('applicants.total', 1));
        $this->actingAs(User::factory()->employer()->create())->get($url)->assertForbidden();
    }
}
