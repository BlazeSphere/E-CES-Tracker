<?php

use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SurveyController;
use App\Http\Controllers\SurveyResponseController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthenticatedSessionController::class, 'create']);

Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:5,1');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

Route::get('/account-locked', function () {
    return view('errors.account-locked');
})->name('account.locked');

// Public survey link: anyone with the token can answer an active survey, no login.
Route::get('/s/{token}', [SurveyResponseController::class, 'show'])->name('surveys.public.show');
Route::post('/s/{token}', [SurveyResponseController::class, 'store'])->middleware('throttle:10,1')->name('surveys.public.store');
Route::get('/s/{token}/thanks', [SurveyResponseController::class, 'thanks'])->name('surveys.public.thanks');

Route::middleware(['auth', 'role:0'])->group(function () {
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users/store', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    Route::delete('archive/projects/{id}', [ArchiveController::class, 'destroy'])->whereNumber('id')->name('archive.projects.destroy');
});

// Settings: the CES office (Super Admin and CES Staff).
Route::middleware(['auth', 'role:0,2'])->group(function () {
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings/school', [SettingsController::class, 'storeSchool'])->name('settings.school.store');
    Route::delete('/settings/school/{school}', [SettingsController::class, 'destroySchool'])->name('settings.school.destroy');
    Route::post('/settings/community', [SettingsController::class, 'storeCommunity'])->name('settings.community.store');
    Route::delete('/settings/community/{community}', [SettingsController::class, 'destroyCommunity'])->name('settings.community.destroy');
    Route::post('/settings/category', [SettingsController::class, 'storeCategory'])->name('settings.category.store');
    Route::delete('/settings/category/{category}', [SettingsController::class, 'destroyCategory'])->name('settings.category.destroy');
    Route::post('/settings/term', [SettingsController::class, 'storeTerm'])->name('settings.term.store');
    Route::post('/settings/term/{term}/current', [SettingsController::class, 'setCurrentTerm'])->name('settings.term.current');
    Route::delete('/settings/term/{term}', [SettingsController::class, 'destroyTerm'])->name('settings.term.destroy');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // The CES office sees every department; Admins are scoped to their own in the controller.
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/excel', [ReportController::class, 'downloadExcel'])->name('reports.excel');
    Route::get('/reports/export/pdf', [ReportController::class, 'downloadPDF'])->name('reports.pdf');

    Route::get('surveys/{survey}/encode', [SurveyResponseController::class, 'encode'])->name('surveys.encode');
    Route::post('surveys/{survey}/encode', [SurveyResponseController::class, 'storeEncoded'])->name('surveys.encode.store');
    Route::delete('surveys/{survey}/responses/{response}', [SurveyResponseController::class, 'destroy'])->scopeBindings()->name('surveys.responses.destroy');
    Route::resource('surveys', SurveyController::class);

    Route::get('projects/suggest', [ProjectController::class, 'suggest'])->name('projects.suggest');
    Route::get('projects/{project}/report', [ProjectController::class, 'report'])->name('projects.report');
    Route::resource('projects', ProjectController::class)->except(['create', 'show', 'edit']);

    // Archived projects: both roles, scoped by department in the controller.
    Route::get('archive', [ArchiveController::class, 'index'])->name('archive.index');
    Route::post('archive/projects/{id}/restore', [ArchiveController::class, 'restore'])->whereNumber('id')->name('archive.projects.restore');
});
