<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\ApplyRequest;
use App\Http\Requests\UpdateApplicationStatusRequest;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use App\Models\Opportunity;
use App\Services\ApplicationService;
use App\Services\ApplicationStatusService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ApplicationController extends Controller
{
    /** Candidates see their own, employers see those for their companies, admins see all. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $isCandidate = $user->hasRole(UserRole::Candidate);

        $applications = Application::query()
            ->with($isCandidate ? ['opportunity.company'] : ['opportunity.company', 'candidate'])
            ->when($isCandidate, fn (Builder $query) => $query->where('candidate_id', $user->id))
            ->when(
                $user->hasRole(UserRole::Employer),
                fn (Builder $query) => $query->whereHas('opportunity.company', fn (Builder $company) => $company->where('owner_id', $user->id)),
            )
            ->latest()
            ->latest('id')
            ->paginate(20);

        return ApplicationResource::collection($applications);
    }

    public function store(ApplyRequest $request, Opportunity $opportunity, ApplicationService $applications): ApplicationResource
    {
        return new ApplicationResource(
            $applications->apply($request->user(), $opportunity, $request->validated())
        );
    }

    public function updateStatus(UpdateApplicationStatusRequest $request, Application $application, ApplicationStatusService $statuses): ApplicationResource
    {
        $updated = $statuses->transition($request->user(), $application, ApplicationStatus::from($request->validated('status')));

        return new ApplicationResource($updated->load(['opportunity.company', 'candidate']));
    }
}
