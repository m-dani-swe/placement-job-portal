<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Services\ApplicationStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MyApplicationController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Applications/Index', [
            'applications' => $request->user()->applications()
                ->with('opportunity.company')
                ->latest()
                ->latest('id')
                ->paginate(10)
                ->through(fn (Application $application) => [
                    'id' => $application->id,
                    'opportunityId' => $application->opportunity_id,
                    'title' => $application->opportunity->title,
                    'company' => $application->opportunity->company?->name,
                    'removed' => $application->opportunity->trashed(),
                    'status' => $application->status->value,
                    'date' => $application->created_at->toDateString(),
                    'canWithdraw' => ! $application->status->isFinal(),
                ]),
        ]);
    }

    public function withdraw(Request $request, Application $application, ApplicationStatusService $statuses): RedirectResponse
    {
        Gate::authorize('withdraw', $application);
        $statuses->transition($request->user(), $application, ApplicationStatus::Withdrawn);

        return back()->with('success', 'Application withdrawn.');
    }
}
