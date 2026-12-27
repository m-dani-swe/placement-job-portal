<?php

namespace App\Services;

use App\Enums\OpportunityStatus;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OpportunityService
{
    public function create(User $poster, Company $company, array $data): Opportunity
    {
        return DB::transaction(function () use ($poster, $company, $data) {
            $opportunity = new Opportunity(Arr::except($data, ['company_id', 'skill_ids']));
            $opportunity->company_id = $company->id;
            $opportunity->posted_by = $poster->id;
            $opportunity->slug = Str::slug($data['title']).'-'.Str::lower(Str::random(6));

            return $this->persist($opportunity, $data);
        });
    }

    public function update(Opportunity $opportunity, array $data): Opportunity
    {
        return DB::transaction(function () use ($opportunity, $data) {
            $opportunity->fill(Arr::except($data, ['skill_ids']));

            return $this->persist($opportunity, $data);
        });
    }

    public function delete(Opportunity $opportunity): void
    {
        $opportunity->delete();
    }

    private function persist(Opportunity $opportunity, array $data): Opportunity
    {
        if ($opportunity->status === OpportunityStatus::Active) {
            $opportunity->published_at ??= now();
        }

        $opportunity->save();

        if (array_key_exists('skill_ids', $data)) {
            $opportunity->skills()->sync($data['skill_ids']);
        }

        return $opportunity->refresh()->load(['company', 'skills']);
    }
}
