<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_a_token_without_private_fields(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['data' => ['token', 'user' => ['id', 'name', 'email', 'role']]])
            ->assertJsonMissingPath('data.user.password');
    }

    public function test_applying_twice_returns_409(): void
    {
        $opportunity = Opportunity::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/v1/opportunities/{$opportunity->id}/apply")
            ->assertCreated()
            ->assertJsonPath('data.status', 'submitted')
            ->assertJsonMissingPath('data.candidate');

        $this->postJson("/api/v1/opportunities/{$opportunity->id}/apply")
            ->assertConflict()
            ->assertExactJson(['message' => 'You have already applied for this opportunity.']);

        $this->assertDatabaseCount('applications', 1);
        $this->assertDatabaseCount('application_status_histories', 1);
    }

    public function test_closed_opportunities_and_employers_cannot_apply(): void
    {
        $closed = Opportunity::factory()->create(['status' => 'closed']);
        Sanctum::actingAs(User::factory()->create());
        $this->postJson("/api/v1/opportunities/{$closed->id}/apply")->assertForbidden();

        Sanctum::actingAs(User::factory()->employer()->create());
        $this->postJson('/api/v1/opportunities/'.Opportunity::factory()->create()->id.'/apply')->assertForbidden();
    }

    public function test_application_list_is_limited_by_role(): void
    {
        $mine = Application::factory()->create();
        Application::factory()->create();

        Sanctum::actingAs($mine->candidate);
        $this->getJson('/api/v1/applications')->assertOk()->assertJsonCount(1, 'data');

        Sanctum::actingAs($mine->opportunity->company->owner);
        $this->getJson('/api/v1/applications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.candidate.name', $mine->candidate->name)
            ->assertJsonMissingPath('data.0.candidate.email');

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson('/api/v1/applications')->assertJsonCount(2, 'data');
    }

    public function test_error_responses_have_a_clean_shape(): void
    {
        $this->getJson('/api/v1/applications')->assertUnauthorized()->assertExactJson(['message' => 'Unauthenticated.']);

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/opportunities/999999')->assertNotFound()->assertExactJson(['message' => 'Resource not found.']);
        $this->getJson('/api/v1/companies')->assertForbidden()->assertExactJson(['message' => 'This action is unauthorized.']);
    }
}
