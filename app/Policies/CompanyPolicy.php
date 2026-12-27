<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Employer);
    }

    public function update(User $user, Company $company): bool
    {
        return $user->hasRole(UserRole::Admin) || $company->owner_id === $user->id;
    }

    public function delete(User $user, Company $company): bool
    {
        return $this->update($user, $company);
    }
}
