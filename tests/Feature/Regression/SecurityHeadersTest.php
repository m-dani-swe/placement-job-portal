<?php

namespace Tests\Feature\Regression;

use App\Models\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_api_and_downloads_send_security_headers(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('resumes/sample.pdf', 'sample');
        $application = Application::factory()->create();
        $application->forceFill(['resume_path' => 'resumes/sample.pdf'])->save();

        foreach ([
            $this->get('/login'),
            $this->getJson('/api/v1/applications'),
            $this->actingAs($application->candidate)->get("/applications/{$application->id}/resume"),
        ] as $response) {
            $response->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
        }
    }
}
