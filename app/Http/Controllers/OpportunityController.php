<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\ApplyRequest;
use App\Http\Requests\StoreOpportunityRequest;
use App\Models\Company;
use App\Models\Opportunity;
use App\Services\ApplicationService;
use App\Services\OpportunityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class OpportunityController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $opportunities = Opportunity::query()
            ->active()
            ->with('company')
            ->withExists(['applications as applied' => fn ($query) => $query->where('candidate_id', $user->id)])
            ->latest('published_at')
            ->latest('id')
            ->paginate(12)
            ->through(fn (Opportunity $job) => [
                'id' => $job->id,
                'title' => $job->title,
                'company' => $job->company?->name,
                'city' => $job->city,
                'workMode' => $job->work_mode,
                'type' => $job->type,
                'applied' => (bool) $job->applied,
            ]);

        return Inertia::render('Opportunities/Index', [
            'opportunities' => $opportunities,
            'canApply' => $user->role === UserRole::Candidate,
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Opportunities/Create', [
            'companies' => $request->user()->companies()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreOpportunityRequest $request, OpportunityService $opportunities): RedirectResponse
    {
        $data = $request->validated();
        $opportunities->create($request->user(), Company::findOrFail($data['company_id']), $data);

        return to_route('dashboard')->with('success', 'Opportunity saved.');
    }

    public function apply(ApplyRequest $request, Opportunity $opportunity, ApplicationService $applications): RedirectResponse
    {
        try {
            $applications->apply($request->user(), $opportunity, $request->validated());
        } catch (HttpException $exception) {
            abort_unless($exception->getStatusCode() === 409, $exception->getStatusCode());

            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Application sent.');
    }
}
