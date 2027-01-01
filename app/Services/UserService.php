<?php

namespace App\Services;

use App\Enums\OpportunityStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UserService
{
    public function __construct(private AuditLogger $audit) {}

    public function register(array $data): User
    {
        $user = new User(Arr::only($data, ['name', 'email', 'password']));
        $user->role = UserRole::from($data['role']);
        $user->save();

        event(new Registered($user));

        return $user;
    }

    /** Accounts are never deleted, so application history stays intact. */
    public function deactivate(User $user, ?User $actor = null): void
    {
        DB::transaction(function () use ($user, $actor) {
            $user->status = UserStatus::Deactivated;
            $user->setRememberToken(null);
            $user->save();
            $user->tokens()->delete();
            $user->candidateProfile()->update(['visibility' => 'private']);
            $this->closeOpportunities($user, $actor);
            $this->audit->record($actor, 'admin.user_deactivated', $user);
        });
    }

    /** A deactivated employer cannot review anyone, so their jobs stop taking applications. */
    private function closeOpportunities(User $user, ?User $actor): void
    {
        Opportunity::query()
            ->where('status', OpportunityStatus::Active)
            ->whereHas('company', fn (Builder $company) => $company->where('owner_id', $user->id))
            ->get()
            ->each(function (Opportunity $opportunity) use ($actor) {
                $opportunity->status = OpportunityStatus::Closed;
                $opportunity->save();
                $this->audit->record($actor, 'opportunity.closed', $opportunity, ['reason' => 'owner deactivated']);
            });
    }
}
