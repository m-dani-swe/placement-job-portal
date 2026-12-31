<?php

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\Skill;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Synthetic data only. Every seeded account uses the password "password",
     * so this must never run in production.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $skills = collect([
            'PHP', 'Laravel', 'Vue.js', 'JavaScript', 'TypeScript', 'Python', 'Java', 'C#', 'C++', 'SQL',
            'MySQL', 'PostgreSQL', 'HTML', 'CSS', 'Tailwind CSS', 'React', 'Node.js', 'Git', 'Docker', 'Linux',
            'REST APIs', 'Testing', 'UI Design', 'Figma', 'SEO', 'Networking', 'Security', 'AWS', 'Agile', 'Communication',
        ])->map(fn (string $name) => Skill::create(['name' => $name]));

        User::factory()->admin()->create(['name' => 'Admin User', 'email' => 'admin@example.com']);
        $employers = User::factory()->employer()->count(9)->create()
            ->prepend(User::factory()->employer()->create(['name' => 'Test Employer', 'email' => 'employer@example.com']));
        $candidates = User::factory()->count(99)->create()
            ->prepend(User::factory()->create(['name' => 'Test User', 'email' => 'test@example.com']));

        $companies = $employers->map(fn (User $owner) => Company::factory()->for($owner, 'owner')->create());

        $opportunities = collect(range(0, 49))->map(function (int $i) use ($companies, $skills) {
            $company = $companies[$i % $companies->count()];
            $opportunity = Opportunity::factory()->for($company)->create(['posted_by' => $company->owner_id]);
            $opportunity->skills()->attach($skills->random(3)->pluck('id'));

            // A few posts left for the admin to approve or reject.
            if ($i >= 46) {
                $opportunity->moderation_status = 'pending';
                $opportunity->save();
            }

            return $opportunity;
        });

        foreach ($candidates as $index => $candidate) {
            CandidateProfile::factory()->for($candidate)->create();
            $candidate->skills()->attach($skills->random(4)->pluck('id'));

            // Three different opportunities each, so the unique constraint holds.
            foreach ([0, 1, 2] as $offset) {
                $application = Application::factory()->create([
                    'candidate_id' => $candidate->id,
                    'opportunity_id' => $opportunities[($index + $offset) % $opportunities->count()]->id,
                    'created_at' => $appliedAt = now()->subDays(random_int(8, 30)),
                ]);

                $history = $application->statusHistories()->make(['to_status' => ApplicationStatus::Submitted]);
                $history->changed_by = $candidate->id;
                $history->created_at = $appliedAt;
                $history->save();

                $application->load('opportunity.company');
                $this->advance($application, $application->id % 6);
            }
        }
    }

    /** Moves some seeded applications along the pipeline so dashboards have data. */
    private function advance(Application $application, int $steps): void
    {
        $path = [
            ApplicationStatus::Submitted,
            ApplicationStatus::Reviewing,
            ApplicationStatus::Shortlisted,
            ApplicationStatus::Interview,
            ApplicationStatus::Offered,
            ApplicationStatus::Hired,
        ];
        $employerId = $application->opportunity->company->owner_id;

        for ($step = 1; $step <= $steps; $step++) {
            $history = $application->statusHistories()->make(['from_status' => $path[$step - 1], 'to_status' => $path[$step]]);
            $history->changed_by = $employerId;
            // Between a few hours and a day after the step before.
            $history->created_at = $at = ($at ?? $application->created_at)->copy()->addHours(random_int(4, 30));
            $history->save();
        }

        $application->status = $path[$steps];
        $application->save();

        // Some sample entries so the activity log is not empty.
        if ($steps > 0) {
            app(AuditLogger::class)->record($application->opportunity->company->owner, 'application.status_changed', $application, [
                'from' => $path[$steps - 1]->value,
                'to' => $path[$steps]->value,
            ]);
        }
    }
}
