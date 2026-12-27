<?php

use App\Training\Routes as ExampleRoutes;
use Illuminate\Support\Facades\Route;
use Modules\Timesheets\Http\Controllers\EntryController;
use Modules\Timesheets\Http\Controllers\ApproveLineController;
use Modules\Timesheets\Http\Controllers\AssetController;

// ERP.Core wraps these routes in web and module.active:Timesheets.
Route::prefix('modules/timesheets')->name('modules.timesheets.')
    ->middleware(['auth', 'can:access Timesheets'])->group(function () {
        Route::get('/', [EntryController::class, 'index'])->name('index');
        Route::get('/assets/{file}', AssetController::class)
            ->whereIn('file', ['timesheets.css', 'timesheets.js'])->name('assets.show');
        Route::post('/entries', [EntryController::class, 'store'])->name('entries.store');
        Route::post('/submission-lines/{line}/approve', ApproveLineController::class)
            ->whereNumber('line')->name('approve');
    });

// Keep the training workflow separate from the personal time entries above.
ExampleRoutes::register('Timesheets', 'timesheets');
