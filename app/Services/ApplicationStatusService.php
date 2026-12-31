<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\User;
use App\Notifications\ApplicationStatusChangedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApplicationStatusService
{
    public function __construct(private AuditLogger $audit) {}

    public function transition(User $actor, Application $application, ApplicationStatus $next): Application
    {
        return DB::transaction(function () use ($actor, $application, $next) {
            // Locked, so two people cannot move the same application at once.
            $current = Application::query()->with(['candidate', 'opportunity'])->lockForUpdate()->findOrFail($application->id);
            $from = $current->status;

            if (! $from->canTransitionTo($next)) {
                throw ValidationException::withMessages([
                    'status' => "An application cannot move from {$from->value} to {$next->value}.",
                ]);
            }

            $current->status = $next;
            $current->save();

            $history = $current->statusHistories()->make(['from_status' => $from, 'to_status' => $next]);
            $history->changed_by = $actor->id;
            $history->save();

            $this->audit->record($actor, 'application.status_changed', $current, ['from' => $from->value, 'to' => $next->value]);

            // Only queued once the transaction has committed.
            $current->candidate->notify(
                (new ApplicationStatusChangedNotification($current->id, $current->opportunity->title, $from, $next))->afterCommit()
            );

            return $current;
        });
    }
}
