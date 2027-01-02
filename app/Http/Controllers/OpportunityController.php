<?php

namespace App\Http\Controllers;

use App\Enums\OpportunityStatus;
use App\Enums\UserRole;
use App\Http\Requests\ApplyRequest;
use App\Http\Requests\StoreOpportunityRequest;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\Skill;
use App\Services\ApplicationService;
use App\Services\OpportunityService;
use App\Support\LikePattern;
use Illuminate\Database\Eloquent\Builder;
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
        $filters = collect(['q', 'work_mode', 'city', 'type'])
            ->mapWithKeys(fn (string $key) => [$key => is_string($value = $request->query($key)) ? trim($value) : ''])
            ->all();

        $opportunities = Opportunity::query()
            ->active()
            ->when($filters['q'] !== '', function (Builder $query) use ($filters) {
                // Escape wildcards so that "50%" is searched for literally.
                $like = LikePattern::contains($filters['q']);

                $query->where(fn (Builder $match) => $match
                    ->whereRaw("title like ? escape '!'", [$like])
                    ->orWhereHas('company', fn (Builder $company) => $company->whereRaw("name like ? escape '!'", [$like])));
            })
            ->when($filters['work_mode'] !== '', fn (Builder $query) => $query->where('work_mode', $filters['work_mode']))
            ->when($filters['city'] !== '', fn (Builder $query) => $query->where('city', $filters['city']))
            ->when($filters['type'] !== '', fn (Builder $query) => $query->where('type', $filters['type']))
            ->with(['company', 'skills'])
            ->withExists(['applications as applied' => fn ($query) => $query->where('candidate_id', $user->id)])
            ->latest('published_at')
            ->latest('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Opportunity $job) => [
                'id' => $job->id,
                'title' => $job->title,
                'company' => $job->company?->name,
                'city' => $job->city,
                'workMode' => $job->work_mode,
                'type' => $job->type,
                'skills' => $job->skills->pluck('name'),
                'applied' => (bool) $job->applied,
            ]);

        return Inertia::render('Opportunities/Index', [
            'opportunities' => $opportunities,
            'filters' => $filters,
            'cities' => Opportunity::query()->active()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city'),
        ]);
    }

    public function show(Request $request, Opportunity $opportunity): Response
    {
        $user = $request->user();
        $application = $opportunity->applications()->where('candidate_id', $user->id)->first();
        $applied = $application !== null;

        // Closed and expired roles stay readable; drafts are only for their owner.
        // Unapproved posts are hidden too, unless the candidate applied before it was sent back.
        $hidden = $opportunity->status === OpportunityStatus::Draft || $opportunity->moderation_status !== 'approved';
        abort_if($hidden && ! $applied && $user->cannot('update', $opportunity), 404);

        $opportunity->load(['company', 'skills']);

        return Inertia::render('Opportunities/Show', [
            'opportunity' => [
                'id' => $opportunity->id,
                'title' => $opportunity->title,
                'description' => $opportunity->description,
                'city' => $opportunity->city,
                'workMode' => $opportunity->work_mode,
                'type' => $opportunity->type,
                'salaryMin' => $opportunity->salary_min,
                'salaryMax' => $opportunity->salary_max,
                'deadline' => $opportunity->deadline?->toDateString(),
                'daysLeft' => $opportunity->deadline ? (int) today()->diffInDays($opportunity->deadline, false) : null,
                'skills' => $opportunity->skills->pluck('name'),
                'company' => $opportunity->company?->only(['name', 'industry', 'city', 'website']),
            ],
            'resumeUrl' => $application?->resume_path ? route('applications.resume', $application) : null,
            'canManage' => $user->can('update', $opportunity),
            'applyState' => match (true) {
                $user->role !== UserRole::Candidate => 'unavailable',
                $applied => 'applied',
                ! $opportunity->isOpen() => 'closed',
                default => 'open',
            },
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Opportunities/Create', [
            'companies' => $request->user()->companies()->orderBy('name')->get(['id', 'name']),
            'skills' => Skill::orderBy('name')->get(['id', 'name']),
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
