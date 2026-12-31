<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use App\Services\CompanyService;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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
}
