<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Opportunity;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ApplicantController extends Controller
{
    public function index(Opportunity $opportunity): Response
    {
        Gate::authorize('update', $opportunity);

        $applicants = $opportunity->applications()
            ->with(['candidate.candidateProfile', 'candidate.skills'])
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->through(fn (Application $application) => [
                'id' => $application->id,
                'name' => $application->candidate->name,
                'headline' => $application->candidate->candidateProfile?->headline,
                'skills' => $application->candidate->skills->pluck('name'),
                'coverNote' => $application->cover_note,
                'status' => $application->status->value,
                'hasResume' => $application->resume_path !== null,
                'nextStatuses' => collect(ApplicationStatus::cases())
                    ->filter(fn (ApplicationStatus $next) => $next !== ApplicationStatus::Withdrawn && $application->status->canTransitionTo($next))
                    ->map->value
                    ->values(),
            ]);

        return Inertia::render('Opportunities/Applicants', [
            'opportunity' => [
                'id' => $opportunity->id,
                'title' => $opportunity->title,
                'status' => $opportunity->status->value,
                'moderation' => $opportunity->moderation_status,
                'moderationNote' => $opportunity->moderation_note,
            ],
            'applicants' => $applicants,
        ]);
    }
}
