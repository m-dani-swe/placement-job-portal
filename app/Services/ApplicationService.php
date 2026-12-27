<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class ApplicationService
{
    public function apply(User $candidate, Opportunity $opportunity, array $data): Application
    {
        try {
            return DB::transaction(function () use ($candidate, $opportunity, $data) {
                $application = new Application($data);
                $application->opportunity_id = $opportunity->id;
                $application->candidate_id = $candidate->id;
                $application->save();

                $history = $application->statusHistories()->make(['to_status' => ApplicationStatus::Submitted]);
                $history->changed_by = $candidate->id;
                $history->save();

                return $application->refresh()->load('opportunity.company');
            });
        } catch (UniqueConstraintViolationException) {
            // The database decides, so two simultaneous requests cannot both succeed.
            abort(409, 'You have already applied for this opportunity.');
        }
    }
}
