<?php

namespace Tests\Unit;

use App\Models\CandidateProfile;
use App\Models\Skill;
use App\Services\CandidateSearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CandidateSearchServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_selected_skill_is_required(): void
    {
        [$php, $vue] = [Skill::create(['name' => 'PHP']), Skill::create(['name' => 'Vue'])];
        $both = CandidateProfile::factory()->create(['visibility' => 'searchable']);
        $both->user->skills()->attach([$php->id, $vue->id]);
        CandidateProfile::factory()->create(['visibility' => 'searchable'])->user->skills()->attach($php);

        $found = (new CandidateSearchService)->search(['skills' => [$php->id, $vue->id]]);

        $this->assertSame([$both->id], $found->pluck('id')->all());
    }

    public function test_private_and_deactivated_candidates_are_never_returned(): void
    {
        CandidateProfile::factory()->create(['visibility' => 'private']);
        $gone = CandidateProfile::factory()->create(['visibility' => 'searchable']);
        $gone->user->forceFill(['status' => 'deactivated'])->save();

        $this->assertSame(0, (new CandidateSearchService)->search([])->total());
    }
}
