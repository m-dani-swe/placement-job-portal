<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCompanyRequest;
use App\Services\CompanyService;
use Illuminate\Http\RedirectResponse;

class CompanyController extends Controller
{
    public function store(StoreCompanyRequest $request, CompanyService $companies): RedirectResponse
    {
        $companies->create($request->user(), $request->validated());

        return back()->with('success', 'Company created. You can now post an opportunity.');
    }
}
