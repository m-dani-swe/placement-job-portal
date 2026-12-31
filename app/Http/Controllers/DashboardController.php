<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Services\AnalyticsService;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboards): Response
    {
        $user = $request->user();

        return match ($user->role) {
            UserRole::Candidate => Inertia::render('Dashboard/Candidate', $dashboards->candidate($user)),
            UserRole::Employer => Inertia::render('Dashboard/Employer', $dashboards->employer($user)),
            UserRole::Admin => Inertia::render('Dashboard/Admin', [
                ...$dashboards->admin($request->string('search')->limit(100, '')->toString()),
                'analytics' => app(AnalyticsService::class)->summary(),
            ]),
        };
    }
}
