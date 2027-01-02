<?php

namespace App\Http\Controllers;

use App\Models\Opportunity;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MyOpportunityController extends Controller
{
    /** Every post of the employer, including drafts and closed ones. */
    public function __invoke(Request $request): Response
    {
        return Inertia::render('Opportunities/Mine', [
            'opportunities' => Opportunity::query()
                ->whereIn('company_id', $request->user()->companies()->select('id'))
                ->with('company')
                ->withCount('applications')
                ->latest()
                ->latest('id')
                ->paginate(15)
                ->through(fn (Opportunity $job) => [
                    'id' => $job->id,
                    'title' => $job->title,
                    'company' => $job->company?->name,
                    'status' => $job->status->value,
                    'moderation' => $job->moderation_status,
                    'applications' => $job->applications_count,
                ]),
        ]);
    }
}
