<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ApplicantController;
use App\Http\Controllers\ApplicationStatusController;
use App\Http\Controllers\CandidateProfileController;
use App\Http\Controllers\CandidateSearchController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MyApplicationController;
use App\Http\Controllers\MyOpportunityController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OpportunityController;
use App\Http\Controllers\OpportunityStatusController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ResumeController;
use App\Http\Controllers\SkillController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
});

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/opportunities', [OpportunityController::class, 'index'])->name('opportunities.index');
    Route::get('/opportunities/{opportunity}', [OpportunityController::class, 'show'])
        ->whereNumber('opportunity')
        ->name('opportunities.show');

    Route::middleware('role:candidate')->group(function () {
        Route::get('/applications', [MyApplicationController::class, 'index'])->name('applications.index');
        Route::patch('/applications/{application}/withdraw', [MyApplicationController::class, 'withdraw'])->name('applications.withdraw');
        Route::get('/candidate/profile', [CandidateProfileController::class, 'edit'])->name('candidate.profile.edit');
        Route::put('/candidate/profile', [CandidateProfileController::class, 'update'])->name('candidate.profile.update');
        Route::post('/opportunities/{opportunity}/apply', [OpportunityController::class, 'apply'])->name('opportunities.apply');
    });

    Route::middleware('role:employer')->group(function () {
        Route::get('/companies', [CompanyController::class, 'index'])->name('companies.index');
        Route::post('/companies', [CompanyController::class, 'store'])->name('companies.store');
        Route::patch('/companies/{company}', [CompanyController::class, 'update'])->name('companies.update');
        Route::get('/my-opportunities', MyOpportunityController::class)->name('opportunities.mine');
        Route::get('/opportunities/create', [OpportunityController::class, 'create'])->name('opportunities.create');
        Route::post('/opportunities', [OpportunityController::class, 'store'])->name('opportunities.store');
        Route::get('/candidates', CandidateSearchController::class)->name('candidates.index');
    });

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/read', [NotificationController::class, 'markAllRead'])->name('notifications.read');

    // Ownership is checked by the policies.
    Route::get('/opportunities/{opportunity}/applicants', [ApplicantController::class, 'index'])->name('opportunities.applicants');
    Route::patch('/opportunities/{opportunity}/status', OpportunityStatusController::class)->name('opportunities.status');
    Route::patch('/applications/{application}/status', ApplicationStatusController::class)->name('applications.status');
    Route::get('/applications/{application}/resume', ResumeController::class)->name('applications.resume');

    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/skills', [SkillController::class, 'index'])->name('admin.skills.index');
        Route::post('/admin/skills', [SkillController::class, 'store'])->name('admin.skills.store');
        Route::delete('/admin/skills/{skill}', [SkillController::class, 'destroy'])->name('admin.skills.destroy');
        Route::get('/admin/logs', [AdminController::class, 'logs'])->name('admin.logs');
        Route::patch('/admin/opportunities/{opportunity}', [AdminController::class, 'moderateOpportunity'])->name('admin.opportunities.moderate');
        Route::patch('/admin/companies/{company}', [AdminController::class, 'moderateCompany'])->name('admin.companies.moderate');
        Route::patch('/admin/users/{user}/deactivate', [AdminController::class, 'deactivateUser'])->name('admin.users.deactivate');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
