<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Http\Requests\UpdateApplicationStatusRequest;
use App\Models\Application;
use App\Services\ApplicationStatusService;
use Illuminate\Http\RedirectResponse;

class ApplicationStatusController extends Controller
{
    public function __invoke(UpdateApplicationStatusRequest $request, Application $application, ApplicationStatusService $statuses): RedirectResponse
    {
        $statuses->transition($request->user(), $application, ApplicationStatus::from($request->validated('status')));

        return back()->with('success', 'Application status updated.');
    }
}
