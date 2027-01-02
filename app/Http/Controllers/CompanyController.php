<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCompanyRequest;
use App\Http\Requests\UpdateCompanyRequest;
use App\Models\Company;
use App\Services\CompanyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Companies/Index', [
            'companies' => $request->user()->companies()->orderBy('name')
                ->get(['id', 'name', 'industry', 'city', 'website', 'verification_status']),
        ]);
    }

    public function update(UpdateCompanyRequest $request, Company $company, CompanyService $companies): RedirectResponse
    {
        $companies->update($company, $request->validated());

        return back()->with('success', 'Company saved.');
    }

    public function store(StoreCompanyRequest $request, CompanyService $companies): RedirectResponse
    {
        $companies->create($request->user(), $request->validated());

        return back()->with('success', 'Company created. You can now post an opportunity.');
    }
}
