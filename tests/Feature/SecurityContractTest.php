<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use App\Notifications\ApplicationStatusChangedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityContractTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Sample-password-123';

    private function registration(string $role): array
    {
        return [
            'name' => 'Sample Person',
            'email' => "{$role}@example.com",
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'role' => $role,
        ];
    }

    public function test_candidates_and_employers_can_register_and_log_in(): void
    {
        foreach (['candidate', 'employer'] as $role) {
            $this->post('/register', $this->registration($role))->assertRedirect('/dashboard');
            $this->post('/logout');

            $this->post('/login', ['email' => "{$role}@example.com", 'password' => self::PASSWORD])->assertRedirect('/dashboard');
            $this->assertSame($role, auth()->user()->role->value);
            $this->post('/logout');
        }
    }

    public function test_registration_cannot_grant_the_admin_role(): void
    {
        $this->post('/register', $this->registration('admin'))->assertSessionHasErrors('role');
        $this->postJson('/api/v1/auth/register', $this->registration('admin'))->assertUnprocessable();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_an_employer_can_create_and_update_their_own_opportunity(): void
    {
        $company = Company::factory()->create();
        Sanctum::actingAs($company->owner);

        $id = $this->postJson('/api/v1/opportunities', [
            'company_id' => $company->id, 'title' => 'Developer', 'description' => 'Build things.',
            'type' => 'full_time', 'work_mode' => 'remote', 'status' => 'active',
        ])->assertCreated()->json('data.id');

        $this->putJson("/api/v1/opportunities/{$id}", ['title' => 'Senior Developer'])->assertOk();
        $this->assertDatabaseHas('opportunities', ['id' => $id, 'title' => 'Senior Developer']);
    }

    public function test_an_employer_cannot_touch_another_companys_opportunity(): void
    {
        $job = Opportunity::factory()->create(['title' => 'Original']);
        Sanctum::actingAs(Company::factory()->create()->owner);

        $this->putJson("/api/v1/opportunities/{$job->id}", ['title' => 'Taken over'])->assertForbidden();
        $this->deleteJson("/api/v1/opportunities/{$job->id}")->assertForbidden();
        $this->assertDatabaseHas('opportunities', ['id' => $job->id, 'title' => 'Original', 'deleted_at' => null]);
    }

    public function test_a_candidate_applies_once_and_a_duplicate_is_refused(): void
    {
        $job = Opportunity::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/v1/opportunities/{$job->id}/apply")->assertCreated();
        $this->postJson("/api/v1/opportunities/{$job->id}/apply")->assertConflict();
        $this->assertDatabaseCount('applications', 1);
    }

    public function test_an_invalid_status_transition_is_rejected(): void
    {
        $application = Application::factory()->create();
        Sanctum::actingAs($application->opportunity->company->owner);

        $this->patchJson("/api/v1/applications/{$application->id}/status", ['status' => 'hired'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->assertSame('submitted', $application->refresh()->status->value);
    }

    public function test_a_candidate_cannot_promote_their_own_application(): void
    {
        $application = Application::factory()->create();
        Sanctum::actingAs($application->candidate);

        foreach (['reviewing', 'hired'] as $status) {
            $this->patchJson("/api/v1/applications/{$application->id}/status", ['status' => $status])->assertForbidden();
        }

        $this->assertSame('submitted', $application->refresh()->status->value);
    }

    public function test_a_status_change_notifies_the_candidate(): void
    {
        Notification::fake();
        $application = Application::factory()->create();
        Sanctum::actingAs($application->opportunity->company->owner);

        $this->patchJson("/api/v1/applications/{$application->id}/status", ['status' => 'reviewing'])->assertOk();

        Notification::assertSentTo($application->candidate, ApplicationStatusChangedNotification::class);
    }

    public function test_the_status_notification_goes_through_the_queue(): void
    {
        Queue::fake();
        $application = Application::factory()->create();
        Sanctum::actingAs($application->opportunity->company->owner);

        $this->patchJson("/api/v1/applications/{$application->id}/status", ['status' => 'reviewing'])->assertOk();

        Queue::assertPushed(SendQueuedNotifications::class, fn (SendQueuedNotifications $job) => $job->notification instanceof ApplicationStatusChangedNotification);
    }

    public function test_a_pdf_resume_is_accepted(): void
    {
        Storage::fake('local');
        $job = Opportunity::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/v1/opportunities/{$job->id}/apply", [
            'resume' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ])->assertCreated();

        $this->assertCount(1, Storage::disk('local')->files('resumes'));
    }

    public function test_script_and_html_files_are_rejected(): void
    {
        Storage::fake('local');
        $job = Opportunity::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        // Real files on disk, so the type is read from the contents and not only the name.
        foreach ([
            'shell.php' => '<?php echo 1;',
            'page.html' => '<!DOCTYPE html><html><body><script>alert(1)</script></body></html>',
            'disguised.pdf' => '<?php echo 1;',
        ] as $name => $contents) {
            $path = tempnam(sys_get_temp_dir(), 'cv');
            file_put_contents($path, $contents);

            $this->postJson("/api/v1/opportunities/{$job->id}/apply", ['resume' => new UploadedFile($path, $name, null, null, true)])
                ->assertUnprocessable()->assertJsonValidationErrors('resume');

            @unlink($path);
        }

        $this->assertDatabaseCount('applications', 0);
        $this->assertSame([], Storage::disk('local')->files('resumes'));
    }

    public function test_someone_else_cannot_download_a_resume(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('resumes/sample.pdf', 'sample');
        $application = Application::factory()->create();
        $application->forceFill(['resume_path' => 'resumes/sample.pdf'])->save();
        $url = "/applications/{$application->id}/resume";

        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs(User::factory()->employer()->create())->get($url)->assertForbidden();
        $this->actingAs($application->candidate)->get($url)->assertOk();
    }

    public function test_moderation_is_admin_only_and_is_logged(): void
    {
        $job = Opportunity::factory()->create();
        $url = "/api/v1/admin/opportunities/{$job->id}";

        foreach ([User::factory()->create(), $job->company->owner] as $user) {
            Sanctum::actingAs($user);
            $this->patchJson($url, ['decision' => 'rejected'])->assertForbidden();
        }
        $this->assertDatabaseCount('audit_logs', 0);

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);
        $this->patchJson($url, ['decision' => 'rejected', 'note' => 'Too vague.'])->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.opportunity_rejected', 'actor_id' => $admin->id]);
    }
}
