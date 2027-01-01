<?php

namespace Tests\Feature\Regression;

use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeactivatedEmployerTest extends TestCase
{
    use RefreshDatabase;

    public function test_jobs_close_when_their_employer_is_deactivated(): void
    {
        $job = Opportunity::factory()->create();
        $other = Opportunity::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->patch("/admin/users/{$job->company->owner_id}/deactivate");

        $this->assertSame('closed', $job->refresh()->status->value);
        $this->assertSame('active', $other->refresh()->status->value);
        $this->actingAs(User::factory()->create())->post("/opportunities/{$job->id}/apply")->assertForbidden();
    }
}
