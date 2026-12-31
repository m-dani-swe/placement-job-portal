<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ModerateOpportunityRequest;
use App\Http\Resources\OpportunityResource;
use App\Models\Opportunity;
use App\Services\OpportunityService;

class ModerationController extends Controller
{
    public function __invoke(ModerateOpportunityRequest $request, Opportunity $opportunity, OpportunityService $opportunities): OpportunityResource
    {
        $opportunities->moderate($request->user(), $opportunity, $request->validated('decision'), $request->validated('note'));

        return new OpportunityResource($opportunity);
    }
}
