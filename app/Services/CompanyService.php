<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CompanyService
{
    public function __construct(private AuditLogger $audit) {}

    public function create(User $owner, array $data): Company
    {
        $company = new Company($data);
        $company->owner_id = $owner->id;
        $company->slug = Str::slug($data['name']).'-'.Str::lower(Str::random(6));
        $company->save();

        return $company->refresh();
    }

    public function update(Company $company, array $data): Company
    {
        $company->update($data);

        return $company;
    }

    /** An admin's decision on whether a company is genuine. */
    public function moderate(User $admin, Company $company, string $decision): void
    {
        DB::transaction(function () use ($admin, $company, $decision) {
            $from = $company->verification_status;
            $company->verification_status = $decision;
            $company->save();

            $this->audit->record($admin, 'admin.company_moderated', $company, ['from' => $from, 'to' => $decision]);
        });
    }

    /** Soft deletes the company and its opportunities, so application history survives. */
    public function delete(Company $company): void
    {
        DB::transaction(function () use ($company) {
            $company->opportunities()->delete();
            $company->delete();
        });
    }
}
