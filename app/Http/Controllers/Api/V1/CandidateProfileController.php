<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateCandidateProfileRequest;
use App\Http\Resources\CandidateProfileResource;
use App\Models\CandidateProfile;
use App\Services\CandidateProfileService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CandidateProfileController extends Controller
{
    public function show(Request $request): CandidateProfileResource
    {
        return $this->resource($request->user()->candidateProfile()->firstOrFail());
    }

    public function update(UpdateCandidateProfileRequest $request, CandidateProfileService $profiles): CandidateProfileResource
    {
        return $this->resource($profiles->save($request->user(), $request->validated()));
    }

    public function destroy(Request $request, CandidateProfileService $profiles): Response
    {
        $profiles->delete($request->user());

        return response()->noContent();
    }

    private function resource(CandidateProfile $profile): CandidateProfileResource
    {
        return new CandidateProfileResource($profile->load(['user.skills', 'educations', 'experiences']));
    }
}
