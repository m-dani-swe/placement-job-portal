<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use App\Services\CompanyService;
use App\Services\OpportunityService;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public function moderateCompany(Request $request, Company $company, CompanyService $companies): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:verified,rejected']]);
        $companies->moderate($request->user(), $company, $data['decision']);

        return back()->with('success', "Company {$data['decision']}.");
    }

    public function deactivateUser(Request $request, User $user, UserService $users): RedirectResponse
    {
        abort_if($user->hasRole(UserRole::Admin), 403, 'Admin accounts cannot be deactivated here.');
        $users->deactivate($user, $request->user());

        return back()->with('success', 'Account deactivated.');
    }

    public function moderateOpportunity(Request $request, Opportunity $opportunity, OpportunityService $opportunities): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $opportunities->moderate($request->user(), $opportunity, $data['decision'], $data['note'] ?? null);

        return back()->with('success', "Opportunity {$data['decision']}.");
    }

    public function logs(Request $request): Response
    {
        $action = $request->string('action')->toString();

        return Inertia::render('Admin/Logs', [
            'logs' => AuditLog::query()
                ->when($action !== '', fn ($query) => $query->where('action', $action))
                ->with('actor')
                ->latest('id')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (AuditLog $log) => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'subject' => class_basename($log->subject_type).' #'.$log->subject_id,
                    'actor' => $log->actor?->name ?? 'System',
                    'details' => $log->properties ? json_encode($log->properties) : '',
                    'date' => $log->created_at->format('Y-m-d H:i'),
                ]),
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
            'action' => $action,
        ]);
    }
}
