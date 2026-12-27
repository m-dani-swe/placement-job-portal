<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCompanyRequest;
use App\Http\Requests\UpdateCompanyRequest;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use App\Services\CompanyService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CompanyController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return CompanyResource::collection($request->user()->companies()->orderBy('name')->paginate(20));
    }

    public function show(Company $company): CompanyResource
    {
        Gate::authorize('update', $company);

        return new CompanyResource($company);
    }

    public function store(StoreCompanyRequest $request, CompanyService $companies): CompanyResource
    {
        return new CompanyResource($companies->create($request->user(), $request->validated()));
    }

    public function update(UpdateCompanyRequest $request, Company $company, CompanyService $companies): CompanyResource
    {
        return new CompanyResource($companies->update($company, $request->validated()));
    }

    public function destroy(Company $company, CompanyService $companies): Response
    {
        Gate::authorize('delete', $company);
        $companies->delete($company);

        return response()->noContent();
    }
}
