<?php

namespace Tests\Feature\Regression;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TokenExpiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_tokens_stop_working_after_seven_days(): void
    {
        $token = User::factory()->create()->createToken('api')->plainTextToken;

        $this->travel(6)->days();
        $this->withToken($token)->getJson('/api/v1/applications')->assertOk();

        $this->app['auth']->forgetGuards();
        $this->travel(2)->days();
        $this->withToken($token)->getJson('/api/v1/applications')->assertUnauthorized();
    }
}
