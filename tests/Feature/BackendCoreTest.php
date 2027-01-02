<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Application;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BackendCoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_employer_cannot_update_or_delete_another_employers_opportunity(): void
    {
        $opportunity = Opportunity::factory()->create(['title' => 'Original']);
        Sanctum::actingAs(User::factory()->employer()->create());

        $this->putJson("/api/v1/opportunities/{$opportunity->id}", ['title' => 'Changed'])->assertForbidden();
        $this->deleteJson("/api/v1/opportunities/{$opportunity->id}")->assertForbidden();

        $this->assertSame('Original', $opportunity->fresh()->title);
        $this->assertNotSoftDeleted($opportunity);
    }

    public function test_employer_cannot_manage_another_employers_company_or_post_under_it(): void
    {
        $company = Company::factory()->create();
        Sanctum::actingAs(User::factory()->employer()->create());

        $this->getJson("/api/v1/companies/{$company->id}")->assertForbidden();
        $this->putJson("/api/v1/companies/{$company->id}", ['name' => 'Taken over'])->assertForbidden();
        $this->deleteJson("/api/v1/companies/{$company->id}")->assertForbidden();
        $this->postJson('/api/v1/opportunities', $this->payload($company))->assertForbidden();
    }

    public function test_employer_can_create_update_and_delete_their_own_opportunity(): void
    {
        $company = Company::factory()->create();
        $skill = Skill::factory()->create();
        Sanctum::actingAs($company->owner);

        $id = $this->postJson('/api/v1/opportunities', [...$this->payload($company), 'skill_ids' => [$skill->id]])
            ->assertCreated()
            ->assertJsonPath('data.skills.0', $skill->name)
            ->json('data.id');

        $this->putJson("/api/v1/opportunities/{$id}", ['title' => 'Senior Developer'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Senior Developer');

        $this->deleteJson("/api/v1/opportunities/{$id}")->assertNoContent();
        $this->assertSoftDeleted('opportunities', ['id' => $id]);
    }

    public function test_salary_maximum_cannot_be_below_the_saved_minimum(): void
    {
        $opportunity = Opportunity::factory()->create(['salary_min' => 50000]);
        Sanctum::actingAs($opportunity->company->owner);

        $this->putJson("/api/v1/opportunities/{$opportunity->id}", ['salary_max' => 100])
            ->assertJsonValidationErrors('salary_max');
    }

    public function test_candidates_only_see_open_opportunities_and_cannot_create_them(): void
    {
        $open = Opportunity::factory()->create();
        $draft = Opportunity::factory()->create(['status' => 'draft']);
        $expired = Opportunity::factory()->create(['deadline' => now()->subDay()]);
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/opportunities')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $open->id);
        $this->getJson("/api/v1/opportunities/{$draft->id}")->assertForbidden();
        $this->getJson("/api/v1/opportunities/{$expired->id}")->assertForbidden();
        $this->postJson('/api/v1/opportunities', [])->assertForbidden();
    }

    public function test_nobody_can_register_as_admin(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
        ])->assertJsonValidationErrors('role');
    }

    public function test_role_and_status_cannot_be_mass_assigned(): void
    {
        $user = new User(['role' => 'admin', 'status' => 'suspended']);

        $this->assertSame(UserRole::Candidate, $user->role);
        $this->assertSame(UserStatus::Active, $user->status);
    }

    public function test_deactivated_users_cannot_sign_in(): void
    {
        $user = User::factory()->create();
        $user->status = UserStatus::Deactivated;
        $user->save();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertGuest();
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])->assertUnprocessable();
    }

    public function test_candidate_can_save_and_delete_their_profile(): void
    {
        $skill = Skill::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/v1/candidate/profile', [
            'headline' => 'Junior developer',
            'skill_ids' => [$skill->id],
            'educations' => [['institution' => 'Example University', 'degree' => 'BSCS', 'start_year' => 2022, 'end_year' => 2026]],
            'experiences' => [['company_name' => 'Example Ltd', 'title' => 'Intern', 'start_date' => '2026-01-01']],
        ])->assertSuccessful()->assertJsonPath('data.visibility', 'private')->assertJsonCount(1, 'data.educations');

        $this->getJson('/api/v1/candidate/profile')->assertOk()->assertJsonPath('data.visibility', 'private');
        $this->deleteJson('/api/v1/candidate/profile')->assertNoContent();
        $this->assertDatabaseCount('educations', 0);
    }

    public function test_application_policy_limits_access_to_the_candidate_and_company_owner(): void
    {
        $application = Application::factory()->create()->refresh();
        $owner = $application->opportunity->company->owner;
        $otherEmployer = User::factory()->employer()->create();

        $this->assertTrue($application->candidate->can('view', $application));
        $this->assertTrue($owner->can('updateStatus', $application));
        $this->assertFalse($otherEmployer->can('view', $application));
        $this->assertFalse($application->candidate->can('updateStatus', $application));
    }

    public function test_a_candidate_cannot_apply_twice(): void
    {
        $application = Application::factory()->create();

        $this->expectException(UniqueConstraintViolationException::class);

        Application::factory()->create($application->only(['opportunity_id', 'candidate_id']));
    }

    public function test_application_status_transitions(): void
    {
        $this->assertTrue(ApplicationStatus::Submitted->canTransitionTo(ApplicationStatus::Reviewing));
        $this->assertTrue(ApplicationStatus::Offered->canTransitionTo(ApplicationStatus::Hired));
        $this->assertFalse(ApplicationStatus::Submitted->canTransitionTo(ApplicationStatus::Hired));
        $this->assertFalse(ApplicationStatus::Rejected->canTransitionTo(ApplicationStatus::Reviewing));
    }

    private function payload(Company $company): array
    {
        return [
            'company_id' => $company->id,
            'title' => 'Developer',
            'description' => 'Build things.',
            'type' => 'full_time',
            'work_mode' => 'remote',
            'status' => 'active',
        ];
    }
}
