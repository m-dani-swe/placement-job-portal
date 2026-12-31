<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListOpportunitiesRequest;
use App\Http\Requests\StoreOpportunityRequest;
use App\Http\Requests\UpdateOpportunityRequest;
use App\Http\Resources\OpportunityResource;
use App\Models\Company;
use App\Models\Opportunity;
use App\Services\OpportunityService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class OpportunityController extends Controller
{
    public function index(ListOpportunitiesRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $opportunities = Opportunity::query()
            ->with(['company', 'skills'])
            ->when(
                $request->boolean('mine'),
                fn (Builder $query) => $query->whereHas('company', fn (Builder $company) => $company->where('owner_id', $request->user()->id)),
                fn (Builder $query) => $query->active(),
            )
            ->when($filters['keyword'] ?? null, fn (Builder $query, string $keyword) => $query->where(
                fn (Builder $match) => $match->where('title', 'like', "%{$keyword}%")->orWhere('description', 'like', "%{$keyword}%")
            ))
            ->when($filters['city'] ?? null, fn (Builder $query, string $city) => $query->where('city', $city))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
            ->when($filters['work_mode'] ?? null, fn (Builder $query, string $mode) => $query->where('work_mode', $mode))
            ->when($filters['skill_id'] ?? null, fn (Builder $query, $skill) => $query->whereHas('skills', fn (Builder $skills) => $skills->whereKey($skill)))
            ->latest('published_at')
            ->latest('id')
            ->paginate(20);

        return OpportunityResource::collection($opportunities);
    }

    public function show(Opportunity $opportunity): OpportunityResource
    {
        $opportunity->load(['company', 'skills']);
        Gate::authorize('view', $opportunity);

        return new OpportunityResource($opportunity);
    }

    public function store(StoreOpportunityRequest $request, OpportunityService $opportunities): OpportunityResource
    {
        $data = $request->validated();

        return new OpportunityResource(
            $opportunities->create($request->user(), Company::findOrFail($data['company_id']), $data)
        );
    }

    public function update(UpdateOpportunityRequest $request, Opportunity $opportunity, OpportunityService $opportunities): OpportunityResource
    {
        return new OpportunityResource($opportunities->update($request->user(), $opportunity, $request->validated()));
    }

    public function destroy(Opportunity $opportunity, OpportunityService $opportunities): Response
    {
        $opportunity->load('company');
        Gate::authorize('delete', $opportunity);
        $opportunities->delete($opportunity);

        return response()->noContent();
    }
}
