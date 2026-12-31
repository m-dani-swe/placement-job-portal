<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ApplyFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_links_point_to_pages_not_the_api(): void
    {
        $this->assertSame('/opportunities', route('opportunities.index', absolute: false));
        $this->assertSame('/opportunities', route('opportunities.store', absolute: false));
        $this->assertSame('/companies', route('companies.store', absolute: false));
    }

    public function test_listing_filters_by_the_url_query(): void
    {
        Opportunity::factory()->create(['title' => 'Vue Developer', 'work_mode' => 'remote', 'city' => 'Mardan', 'type' => 'internship']);
        Opportunity::factory()->create(['title' => 'Accountant', 'work_mode' => 'onsite', 'city' => 'Lahore', 'type' => 'full_time']);
        Opportunity::factory()->for(Company::factory()->create(['name' => 'Vue Labs']))->create(['title' => 'Tester', 'work_mode' => 'onsite']);
        $this->actingAs(User::factory()->create());

        $this->get('/opportunities?q=vue')->assertInertia(fn (Assert $page) => $page->where('opportunities.total', 2));
        $this->get('/opportunities?q=vue&work_mode=remote&city=Mardan&type=internship')->assertInertia(fn (Assert $page) => $page
            ->where('opportunities.total', 1)
            ->where('opportunities.data.0.title', 'Vue Developer')
            ->where('filters.city', 'Mardan'));
        $this->get('/opportunities?q=%25')->assertInertia(fn (Assert $page) => $page->where('opportunities.total', 0));
        $this->get('/opportunities?q[]=x')->assertOk();
    }

    public function test_details_page_shows_the_right_apply_state(): void
    {
        $open = Opportunity::factory()->create();
        $expired = Opportunity::factory()->create(['deadline' => today()->subDay()]);
        $draft = Opportunity::factory()->create(['status' => 'draft']);
        $this->actingAs(User::factory()->create());

        $this->get("/opportunities/{$open->id}")->assertInertia(fn (Assert $page) => $page->where('applyState', 'open'));
        $this->get("/opportunities/{$expired->id}")->assertInertia(fn (Assert $page) => $page->where('applyState', 'closed'));
        $this->get("/opportunities/{$draft->id}")->assertNotFound();

        $this->post("/opportunities/{$open->id}/apply");
        $this->get("/opportunities/{$open->id}")->assertInertia(fn (Assert $page) => $page->where('applyState', 'applied'));
        $this->post("/opportunities/{$expired->id}/apply")->assertForbidden();
    }

    public function test_a_pdf_resume_is_stored_privately(): void
    {
        Storage::fake('local');
        $job = Opportunity::factory()->create();
        $candidate = User::factory()->create();
        $resume = UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf');

        $this->actingAs($candidate)->post("/opportunities/{$job->id}/apply", ['cover_note' => 'Hello', 'resume' => $resume])
            ->assertSessionHas('success');

        $path = $candidate->applications()->first()->resume_path;
        Storage::disk('local')->assertExists($path);

        // A second attempt must not leave its file behind.
        $again = UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf');
        $this->post("/opportunities/{$job->id}/apply", ['resume' => $again])->assertSessionHas('error');
        $this->assertCount(1, Storage::disk('local')->files('resumes'));
    }

    public function test_bad_resumes_are_rejected(): void
    {
        Storage::fake('local');
        $job = Opportunity::factory()->create();
        $this->actingAs(User::factory()->create());

        foreach ([
            UploadedFile::fake()->create('cv.docx', 10),
            UploadedFile::fake()->create('cv.pdf', 3000, 'application/pdf'),
            UploadedFile::fake()->create('cv.pdf', 10, 'image/png'),
        ] as $file) {
            $this->post("/opportunities/{$job->id}/apply", ['resume' => $file])->assertSessionHasErrors('resume');
        }

        $this->assertDatabaseCount('applications', 0);
    }
}
