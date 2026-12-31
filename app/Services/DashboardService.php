<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\OpportunityStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class DashboardService
{
    public function candidate(User $user): array
    {
        $profile = $user->candidateProfile()->withCount(['educations', 'experiences'])->first();

        $checks = [
            'Headline' => filled($profile?->headline),
            'About you' => filled($profile?->bio),
            'City' => filled($profile?->city),
            'Skills' => $user->skills()->exists(),
            'Education' => ($profile?->educations_count ?? 0) > 0,
            'Experience' => ($profile?->experiences_count ?? 0) > 0,
        ];

        $timeline = ApplicationStatusHistory::query()
            ->whereHas('application', fn (Builder $query) => $query->where('candidate_id', $user->id))
            ->with('application.opportunity.company')
            ->latest('created_at')
            ->latest('id')
            ->limit(6)
            ->get();

        return [
            'completeness' => [
                'percent' => (int) round(count(array_filter($checks)) / count($checks) * 100),
                'missing' => array_keys(array_filter($checks, fn (bool $done) => ! $done)),
            ],
            'statusCounts' => $this->statusCounts($user->applications()->getQuery()),
            'timeline' => $timeline->map(fn (ApplicationStatusHistory $item) => [
                'id' => $item->id,
                'status' => $item->to_status->value,
                'title' => $item->application->opportunity->title,
                'company' => $item->application->opportunity->company?->name,
                'date' => $item->created_at->toDateString(),
            ]),
            'openOpportunities' => Opportunity::query()->active()->count(),
        ];
    }

    public function employer(User $user): array
    {
        $companyIds = $user->companies()->pluck('id');
        $jobs = Opportunity::query()->whereIn('company_id', $companyIds);
        $applications = Application::query()->whereHas(
            'opportunity',
            fn (Builder $query) => $query->withoutTrashed()->whereIn('company_id', $companyIds),
        );

        $jobCounts = (clone $jobs)->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $awaiting = (clone $jobs)->where('status', OpportunityStatus::Active)->where('moderation_status', '!=', 'approved')->count();

        return [
            'hasCompany' => $companyIds->isNotEmpty(),
            'jobs' => [
                'published' => (int) ($jobCounts[OpportunityStatus::Active->value] ?? 0) - $awaiting,
                'awaiting' => $awaiting,
                'draft' => (int) ($jobCounts[OpportunityStatus::Draft->value] ?? 0),
                'closed' => (int) ($jobCounts[OpportunityStatus::Closed->value] ?? 0),
            ],
            'totalApplicants' => (clone $applications)->distinct()->count('candidate_id'),
            'funnel' => $this->statusCounts($applications),
            'recentJobs' => $jobs->withCount('applications')->latest()->latest('id')->limit(5)->get()
                ->map(fn (Opportunity $job) => [
                    'id' => $job->id,
                    'title' => $job->title,
                    'status' => $job->status->value,
                    'applications' => $job->applications_count,
                ]),
        ];
    }

    public function admin(?string $search): array
    {
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim((string) $search)).'%';

        return [
            'pendingOpportunities' => Opportunity::query()
                ->where('moderation_status', 'pending')
                ->where('status', OpportunityStatus::Active)
                ->with('company')
                ->oldest()
                ->limit(10)
                ->get()
                ->map(fn (Opportunity $job) => [
                    'id' => $job->id,
                    'title' => $job->title,
                    'company' => $job->company?->name,
                ]),
            // Pending companies first, then the rest, so a decision can be reversed.
            'companies' => Company::query()
                ->orderByRaw("case when verification_status = 'pending' then 0 else 1 end")
                ->latest('id')
                ->limit(10)
                ->get(['id', 'name', 'city', 'verification_status']),
            'users' => User::query()
                ->where('role', '!=', UserRole::Admin)
                ->where('status', UserStatus::Active)
                ->where(fn (Builder $query) => $query->whereRaw("name like ? escape '!'", [$like])->orWhereRaw("email like ? escape '!'", [$like]))
                ->latest('id')
                ->limit(10)
                ->get(['id', 'name', 'email', 'role']),
            'search' => (string) $search,
        ];
    }

    /** Every status is listed, including those with no applications. */
    private function statusCounts(Builder $applications): array
    {
        $counts = $applications->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return collect(ApplicationStatus::cases())
            ->mapWithKeys(fn (ApplicationStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)])
            ->all();
    }
}
