<?php

namespace App\Http\Controllers;

use App\Models\Opportunity;
use App\Services\OpportunityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OpportunityStatusController extends Controller
{
    public function __invoke(Request $request, Opportunity $opportunity, OpportunityService $opportunities): RedirectResponse
    {
        Gate::authorize('update', $opportunity);
        $data = $request->validate(['status' => ['required', 'in:active,closed']]);

        $opportunities->update($request->user(), $opportunity, $data);

        return back()->with('success', $data['status'] === 'active' ? 'Opportunity published.' : 'Opportunity closed.');
    }
}
