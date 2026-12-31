<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResumeController extends Controller
{
    /** The only way to reach a resume: the candidate, the hiring company or an admin. */
    public function __invoke(Application $application): StreamedResponse
    {
        Gate::authorize('view', $application);

        $disk = Storage::disk('local');
        abort_unless($application->resume_path && $disk->exists($application->resume_path), 404);

        $extension = pathinfo($application->resume_path, PATHINFO_EXTENSION);

        return $disk->download($application->resume_path, "resume-{$application->id}.{$extension}");
    }
}
