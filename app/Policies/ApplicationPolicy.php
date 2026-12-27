<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Application;
use App\Models\Opportunity;
use App\Models\User;

class ApplicationPolicy
{
    public function view(User $user, Application $application): bool
    {
        return $user->hasRole(UserRole::Admin)
            || $application->candidate_id === $user->id
            || $this->ownsOpportunity($user, $application);
    }

    public function create(User $user, Opportunity $opportunity): bool
    {
        return $user->hasRole(UserRole::Candidate) && $opportunity->isOpen();
    }

    public function withdraw(User $user, Application $application): bool
    {
        return $application->candidate_id === $user->id && ! $application->status->isFinal();
    }

    public function updateStatus(User $user, Application $application): bool
    {
        return $this->ownsOpportunity($user, $application);
    }

    private function ownsOpportunity(User $user, Application $application): bool
    {
        return $application->loadMissing('opportunity.company')->opportunity->company?->owner_id === $user->id;
    }
}
