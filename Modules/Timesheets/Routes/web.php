<?php

use App\Training\Routes as ExampleRoutes;
use Illuminate\Support\Facades\Route;
use Modules\Timesheets\Http\Controllers\EntryController;
use Modules\Timesheets\Http\Controllers\ApproveLineController;
use Modules\Timesheets\Http\Controllers\AssetController;
use Modules\Timesheets\Http\Controllers\BillingCorrectionController;
use Modules\Timesheets\Http\Controllers\SourceEventController;
use Modules\Timesheets\Http\Controllers\SubmitTimesheetController;

// ERP.Core wraps these routes in web and module.active:Timesheets.
Route::prefix('modules/timesheets')->name('modules.timesheets.')
    ->middleware(['auth', 'can:access Timesheets'])->group(function () {
        Route::get('/', [EntryController::class, 'index'])->name('index');
        Route::get('/assets/{file}', AssetController::class)
            ->whereIn('file', ['timesheets.css', 'timesheets.js'])->name('assets.show');
        Route::post('/entries', [EntryController::class, 'store'])->name('entries.store');
        Route::post('/sources/{source}/{company}/events', SourceEventController::class)->name('sources.events');
        Route::post('/companies/{company}/periods/{period}/submit', SubmitTimesheetController::class)
            ->whereNumber('period')->name('submissions.store');
        Route::post('/submission-lines/{line}/approve', ApproveLineController::class)
            ->whereNumber('line')->name('approve');
        Route::post('/companies/{company}/entries/{entry}/corrections', [BillingCorrectionController::class, 'requestCorrection'])
            ->whereNumber('entry')->name('corrections.request');
        Route::post('/companies/{company}/corrections/{correction}/approve', [BillingCorrectionController::class, 'approve'])
            ->whereNumber('correction')->name('corrections.approve');
        Route::post('/companies/{company}/corrections/{correction}/reject', [BillingCorrectionController::class, 'reject'])
            ->whereNumber('correction')->name('corrections.reject');
        Route::get('/companies/{company}/projects/{project}/periods/{period}/report', [BillingCorrectionController::class, 'report'])
            ->whereNumber('period')->name('report');
        Route::post('/companies/{company}/projects/{project}/billing-batches/{batch}/send', [BillingCorrectionController::class, 'sendBatch'])
            ->whereNumber('batch')->name('billing-batches.send');
    });

// Keep the training workflow separate from the personal time entries above.
ExampleRoutes::register('Timesheets', 'timesheets');
