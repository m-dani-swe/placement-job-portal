<?php

namespace Tests\Feature\Regression;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_and_password_reset_are_rate_limited(): void
    {
        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->post('/forgot-password', ['email' => "person{$attempt}@example.com"]);
        }

        $this->post('/forgot-password', ['email' => 'again@example.com'])->assertTooManyRequests();
        $this->post('/register', [])->assertTooManyRequests();
    }
}
