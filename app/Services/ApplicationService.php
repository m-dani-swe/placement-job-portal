<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ApplicationService
{
    public function apply(User $candidate, Opportunity $opportunity, array $data): Application
    {
        // Kept on the private disk, so a resume is never reachable by URL.
        // A UUID name, so nothing about the candidate or their file name is kept in the path.
        $resume = isset($data['resume'])
            ? $data['resume']->storeAs('resumes', Str::uuid().'.'.$data['resume']->extension(), 'local')
            : null;

        try {
            return DB::transaction(function () use ($candidate, $opportunity, $data, $resume) {
                $application = new Application(Arr::only($data, 'cover_note'));
                $application->resume_path = $resume;
                $application->opportunity_id = $opportunity->id;
                $application->candidate_id = $candidate->id;
                $application->save();

                $history = $application->statusHistories()->make(['to_status' => ApplicationStatus::Submitted]);
                $history->changed_by = $candidate->id;
                $history->save();

                return $application->refresh()->load('opportunity.company');
            });
        } catch (Throwable $exception) {
            if ($resume) {
                Storage::disk('local')->delete($resume);
            }

            // The database decides, so two simultaneous requests cannot both succeed.
            abort_if($exception instanceof UniqueConstraintViolationException, 409, 'You have already applied for this opportunity.');

            throw $exception;
        }
    }
}
