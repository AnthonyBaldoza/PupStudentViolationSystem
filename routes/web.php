<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentViolationController;
use App\Http\Controllers\ViolationSanctionController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\ViolationCategoryController;
use App\Http\Controllers\ViolationReportController;
use App\Http\Controllers\ViolationReportReviewController;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// ---- Guests only ----
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:5,1') // 5 attempts per minute
        ->name('login.store');

    // Self-registration (needs COUNCIL_REGISTRATION_CODE in .env, otherwise 404)
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('register.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// ---- Any logged-in, active user (Student Council or Instructor) ----
Route::middleware(['auth', EnsureUserHasRole::class . ':council,instructor'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // My Profile: info + picture, change password. A profile picture can be opened by its
    // owner or by Student Council (checked again inside the controller).
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->middleware('throttle:6,1')->name('profile.password');
    Route::get('/users/{user}/photo', [ProfileController::class, 'photo'])
        ->whereNumber('user')->name('users.photo');

    // Students: list/search, add, view (with violation history), edit. No delete.
    // The JSON search route must come BEFORE the resource so "search" isn't read as an ID.
    Route::get('students/search', [StudentController::class, 'search'])->name('students.search');
    Route::get('students/{student}/photo', [StudentController::class, 'photo'])
        ->whereNumber('student')->name('students.photo');
    Route::resource('students', StudentController::class)->except(['destroy']);

    // Reports: list (Student Council = all, Instructor = own), view, protected evidence file.
    // Access to a single report is checked again in ViolationReportPolicy.
    Route::get('reports', [ViolationReportController::class, 'index'])->name('reports.index');
    Route::get('reports/{report}', [ViolationReportController::class, 'show'])
        ->whereNumber('report')->name('reports.show');
    Route::get('reports/{report}/evidence', [ViolationReportController::class, 'evidence'])
        ->whereNumber('report')->name('reports.evidence');
    Route::get('reports/{report}/evidence/{evidence}', [ViolationReportController::class, 'evidence'])
        ->whereNumber(['report', 'evidence'])->name('reports.evidence.show');
});

// ---- Student Council and Instructor: file and edit own pending reports ----
Route::middleware(['auth', EnsureUserHasRole::class . ':council,instructor'])->group(function () {
    Route::get('reports/create', [ViolationReportController::class, 'create'])->name('reports.create');
    Route::post('reports', [ViolationReportController::class, 'store'])->name('reports.store');
    Route::get('reports/{report}/edit', [ViolationReportController::class, 'edit'])
        ->whereNumber('report')->name('reports.edit');
    Route::put('reports/{report}', [ViolationReportController::class, 'update'])
        ->whereNumber('report')->name('reports.update');
});

// ---- Student Council only (the former Admin features) ----
Route::middleware(['auth', EnsureUserHasRole::class . ':council'])->group(function () {
    // Violation categories: add, edit, activate/deactivate. No delete.
    Route::resource('categories', ViolationCategoryController::class)
        ->parameters(['categories' => 'category'])
        ->except(['show', 'destroy']);
    Route::patch('categories/{category}/toggle', [ViolationCategoryController::class, 'toggle'])
        ->name('categories.toggle');

    // Student Violations summary: list, print-friendly page, CSV export (approved reports only).
    Route::get('violations', [StudentViolationController::class, 'index'])->name('violations.index');
    Route::get('violations/print', [StudentViolationController::class, 'printable'])->name('violations.print');
    Route::get('violations/export', [StudentViolationController::class, 'export'])->name('violations.export');

    // Manage Accounts: list Student Council and Instructors, activate/deactivate, give an
    // Instructor a new temporary password. (users/{user}/photo is in the shared group above.)
    Route::get('users', [UserManagementController::class, 'index'])->name('users.index');
    Route::patch('users/{user}/toggle', [UserManagementController::class, 'toggle'])
        ->whereNumber('user')->middleware('throttle:30,1')->name('users.toggle');
    Route::post('users/{user}/reset-password', [UserManagementController::class, 'resetPassword'])
        ->whereNumber('user')->middleware('throttle:10,1')->name('users.reset-password');

    // Approve / reject a pending report, with remarks (not your own: ViolationReportPolicy::review).
    Route::patch('reports/{report}/review', ViolationReportReviewController::class)
        ->whereNumber('report')->name('reports.review');

    // Mark a sanction as completed.
    Route::patch('sanctions/{sanction}/complete', [ViolationSanctionController::class, 'complete'])
        ->whereNumber('sanction')->name('sanctions.complete');
});