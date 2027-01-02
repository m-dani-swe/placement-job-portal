<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    public function test_health_check_passes_when_the_database_answers(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_health_check_fails_when_the_database_is_unreachable(): void
    {
        DB::shouldReceive('select')->once()->andThrow(new \RuntimeException('database down'));

        $this->get('/up')->assertStatus(500);
    }
}
