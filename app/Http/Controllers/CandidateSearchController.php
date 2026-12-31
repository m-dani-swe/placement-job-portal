<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchCandidatesRequest;
use App\Models\CandidateProfile;
use App\Models\Skill;
use App\Services\CandidateSearchService;
use Inertia\Inertia;
use Inertia\Response;

class CandidateSearchController extends Controller
{
    public function __invoke(SearchCandidatesRequest $request, CandidateSearchService $search): Response
    {
        $filters = $request->validated();

        return Inertia::render('Candidates/Index', [
            // Email addresses are deliberately not sent.
            'candidates' => $search->search($filters)->through(fn (CandidateProfile $profile) => [
                'id' => $profile->id,
                'name' => $profile->user->name,
                'headline' => $profile->headline,
                'city' => $profile->city,
                'experience' => $profile->experience_years,
                'skills' => $profile->user->skills->pluck('name'),
            ]),
            'filters' => [
                'keyword' => $filters['keyword'] ?? '',
                'city' => $filters['city'] ?? '',
                'min_experience' => $filters['min_experience'] ?? '',
                'skills' => array_map('intval', $filters['skills'] ?? []),
            ],
            'skills' => Skill::orderBy('name')->get(['id', 'name']),
            'cities' => CandidateProfile::where('visibility', 'searchable')->whereNotNull('city')->distinct()->orderBy('city')->pluck('city'),
        ]);
    }
}
