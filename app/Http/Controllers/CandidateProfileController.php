<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCandidateProfileRequest;
use App\Models\Skill;
use App\Services\CandidateProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CandidateProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();
        $profile = $user->candidateProfile()->with(['educations', 'experiences'])->first();

        return Inertia::render('Candidate/Profile', [
            'profile' => [
                'headline' => $profile?->headline ?? '',
                'bio' => $profile?->bio ?? '',
                'city' => $profile?->city ?? '',
                'experience_years' => $profile?->experience_years ?? 0,
                'visibility' => $profile?->visibility ?? 'private',
                'skill_ids' => $user->skills()->pluck('skills.id'),
                'educations' => $profile?->educations->map->only(['institution', 'degree', 'start_year', 'end_year']) ?? [],
                'experiences' => $profile?->experiences->map(fn ($item) => [
                    'company_name' => $item->company_name,
                    'title' => $item->title,
                    'start_date' => $item->start_date->toDateString(),
                    'end_date' => $item->end_date?->toDateString(),
                    'description' => $item->description,
                ]) ?? [],
            ],
            'skills' => Skill::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(UpdateCandidateProfileRequest $request, CandidateProfileService $profiles): RedirectResponse
    {
        $profiles->save($request->user(), $request->validated());

        return back()->with('success', 'Profile saved.');
    }
}
