<?php

use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\BugReportController;
use App\Http\Controllers\CardCommentController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ErrorDiagnosticsController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\QaPilotController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SavedTriageController;
use App\Http\Controllers\SyncController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:login')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/register', [RegistrationController::class, 'create'])->name('register');
    Route::post('/register', [RegistrationController::class, 'store'])->name('register.store');
    Route::get('/login-credentials.pdf', [QaPilotController::class, 'loginCredentialsPdf'])
        ->name('login.credentials-pdf');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware(['auth.desk', 'throttle:desk'])
    ->name('logout');

Route::middleware(['throttle:desk', 'auth.desk'])->group(function () {
    Route::get('/', [CardController::class, 'index'])->name('cards.index');
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/cards/{card}', [CardController::class, 'show'])
        ->where('card', '[A-Za-z0-9_-]{1,64}')
        ->name('cards.show');
    Route::post('/cards/{card}/comments', [CardCommentController::class, 'store'])
        ->where('card', '[A-Za-z0-9_-]{1,64}')
        ->middleware('throttle:comments')
        ->name('cards.comments.store');
    Route::post('/syncs', [SyncController::class, 'store'])
        ->middleware('throttle:sync')
        ->name('syncs.store');

    Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
    Route::get('/documents/{document}/file', [DocumentController::class, 'file'])->name('documents.file');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

    Route::get('/qa-pilot', [QaPilotController::class, 'index'])->name('qa-pilot.index');
    Route::post('/qa-pilot/execution-mode', [QaPilotController::class, 'toggleExecutionMode'])->name('qa-pilot.execution-mode.toggle');
    Route::get('/qa-pilot/runs/stream', [QaPilotController::class, 'streamRun'])->name('qa-pilot.runs.stream');
    Route::post('/qa-pilot/defects', [QaPilotController::class, 'storeDefect'])->name('qa-pilot.defects.store');
    Route::patch('/qa-pilot/defects/{defect}', [QaPilotController::class, 'updateDefect'])->name('qa-pilot.defects.update');
    Route::post('/qa-pilot/defects/{defect}/screenshot', [QaPilotController::class, 'uploadDefectScreenshot'])->name('qa-pilot.defects.screenshot.store');
    Route::get('/qa-pilot/defects/{defect}/screenshot', [QaPilotController::class, 'defectScreenshot'])->name('qa-pilot.defects.screenshot');
    Route::post('/qa-pilot/sign-offs', [QaPilotController::class, 'storeSignOff'])->name('qa-pilot.sign-offs.store');
    Route::patch('/qa-pilot/milestones/{milestone}', [QaPilotController::class, 'toggleMilestone'])->name('qa-pilot.milestones.toggle');
    Route::post('/qa-pilot/schedules', [QaPilotController::class, 'storeSchedule'])->name('qa-pilot.schedules.store');
    Route::patch('/qa-pilot/schedules/{schedule}/toggle', [QaPilotController::class, 'toggleSchedule'])->name('qa-pilot.schedules.toggle');
    Route::delete('/qa-pilot/schedules/{schedule}', [QaPilotController::class, 'destroySchedule'])->name('qa-pilot.schedules.destroy');
    Route::post('/qa-pilot/webhooks', [QaPilotController::class, 'storeWebhook'])->name('qa-pilot.webhooks.store');
    Route::patch('/qa-pilot/webhooks/{webhook}/toggle', [QaPilotController::class, 'toggleWebhook'])->name('qa-pilot.webhooks.toggle');
    Route::post('/qa-pilot/webhooks/{webhook}/test', [QaPilotController::class, 'testWebhook'])->name('qa-pilot.webhooks.test');
    Route::delete('/qa-pilot/webhooks/{webhook}', [QaPilotController::class, 'destroyWebhook'])->name('qa-pilot.webhooks.destroy');
    Route::get('/qa-pilot/reports/post-deployment', [QaPilotController::class, 'postDeploymentPdf'])->name('qa-pilot.reports.post-deployment');
    Route::get('/qa-pilot/reports/failed-tests', [QaPilotController::class, 'failedTestsPdf'])->name('qa-pilot.reports.failed-tests');
    Route::get('/qa-pilot/reports/login-credentials', [QaPilotController::class, 'loginCredentialsPdf'])->name('qa-pilot.reports.login-credentials');
    Route::get('/qa-pilot/reports/deploy-check.md', [QaPilotController::class, 'deployCheckMarkdown'])->name('qa-pilot.reports.markdown');

    Route::get('/error-diagnostics', [ErrorDiagnosticsController::class, 'index'])->name('diagnostics.index');
    Route::get('/saved-triages', [SavedTriageController::class, 'index'])->name('triages.index');

    Route::get('/bug-reports', [BugReportController::class, 'index'])->name('bug-reports.index');
    Route::post('/bug-reports', [BugReportController::class, 'store'])->name('bug-reports.store');
    Route::post('/bug-reports/send', [BugReportController::class, 'send'])->name('bug-reports.send');
    Route::post('/bug-reports/recipients', [BugReportController::class, 'storeRecipient'])->name('bug-reports.recipients.store');
    Route::delete('/bug-reports/recipients/{recipient}', [BugReportController::class, 'destroyRecipient'])
        ->where('recipient', '[a-fA-F0-9]{24}')
        ->name('bug-reports.recipients.destroy');
    Route::patch('/bug-reports/{bugReport}', [BugReportController::class, 'update'])
        ->where('bugReport', '[a-fA-F0-9]{24}')
        ->name('bug-reports.update');
    Route::post('/bug-reports/{bugReport}/screenshots', [BugReportController::class, 'storeScreenshots'])
        ->where('bugReport', '[a-fA-F0-9]{24}')
        ->name('bug-reports.screenshots.store');
    Route::get('/bug-reports/{bugReport}/screenshots/{index}', [BugReportController::class, 'showScreenshot'])
        ->where('bugReport', '[a-fA-F0-9]{24}')
        ->whereNumber('index')
        ->name('bug-reports.screenshots.show');
    Route::delete('/bug-reports/{bugReport}/screenshots/{index}', [BugReportController::class, 'destroyScreenshot'])
        ->where('bugReport', '[a-fA-F0-9]{24}')
        ->whereNumber('index')
        ->name('bug-reports.screenshots.destroy');
    Route::delete('/bug-reports/{bugReport}', [BugReportController::class, 'destroy'])
        ->where('bugReport', '[a-fA-F0-9]{24}')
        ->name('bug-reports.destroy');

    Route::middleware('desk.admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [AdminUserController::class, 'create'])->name('users.create');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])
            ->where('user', '[a-fA-F0-9]{24}')
            ->name('users.edit');
        Route::patch('/users/{user}', [AdminUserController::class, 'update'])
            ->where('user', '[a-fA-F0-9]{24}')
            ->name('users.update');
        Route::post('/users/{user}/approve', [AdminUserController::class, 'approve'])
            ->where('user', '[a-fA-F0-9]{24}')
            ->name('users.approve');
        Route::post('/users/{user}/reject', [AdminUserController::class, 'reject'])
            ->where('user', '[a-fA-F0-9]{24}')
            ->name('users.reject');
    });
});
