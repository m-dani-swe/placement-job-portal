<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;

class OpportunityPolicy
{
    public function view(User $user, Opportunity $opportunity): bool
    {
        return $opportunity->isOpen() || $this->update($user, $opportunity);
    }

    public function create(User $user, Company $company): bool
    {
        return $user->hasRole(UserRole::Admin)
            || ($user->hasRole(UserRole::Employer) && $company->owner_id === $user->id);
    }

    public function update(User $user, Opportunity $opportunity): bool
    {
        return $user->hasRole(UserRole::Admin) || $opportunity->loadMissing('company')->company?->owner_id === $user->id;
    }

    public function delete(User $user, Opportunity $opportunity): bool
    {
        return $this->update($user, $opportunity);
    }
}
