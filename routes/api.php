<?php

use App\Http\Controllers\Api\V1\ApplicationController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CandidateProfileController;
use App\Http\Controllers\Api\V1\CompanyController;
use App\Http\Controllers\Api\V1\ModerationController;
use App\Http\Controllers\Api\V1\OpportunityController;
use App\Models\Skill;
use Illuminate\Support\Facades\Route;

// Named with an "api." prefix so these never replace the web routes of the same name.
Route::name('api.')->group(function () {
    Route::middleware('throttle:auth')->group(function () {
        Route::post('auth/register', [AuthController::class, 'register']);
        Route::post('auth/login', [AuthController::class, 'login']);
    });

    Route::middleware(['auth:sanctum', 'active', 'throttle:api'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('skills', fn () => ['data' => Skill::orderBy('name')->get(['id', 'name'])]);

        Route::middleware('role:candidate')->controller(CandidateProfileController::class)->group(function () {
            Route::get('candidate/profile', 'show');
            Route::put('candidate/profile', 'update');
            Route::delete('candidate/profile', 'destroy');
        });

        Route::post('opportunities/{opportunity}/apply', [ApplicationController::class, 'store'])->middleware('role:candidate');
        Route::get('applications', [ApplicationController::class, 'index']);
        Route::patch('admin/opportunities/{opportunity}', ModerationController::class)->middleware('role:admin');
        Route::patch('applications/{application}/status', [ApplicationController::class, 'updateStatus']);

        Route::middleware('role:employer,admin')->group(function () {
            Route::apiResource('companies', CompanyController::class);
            Route::apiResource('opportunities', OpportunityController::class)->except(['index', 'show']);
        });

        Route::apiResource('opportunities', OpportunityController::class)->only(['index', 'show']);
    });
});
