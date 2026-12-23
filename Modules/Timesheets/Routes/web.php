<?php

use App\Training\Routes as ExampleRoutes;
use Illuminate\Support\Facades\Route;
use Modules\Timesheets\Http\Controllers\EntryController;

// ERP.Core wraps these routes in web and module.active:Timesheets.
Route::prefix('modules/timesheets')->name('modules.timesheets.')
    ->middleware(['auth', 'can:access Timesheets'])->group(function () {
        Route::get('/', [EntryController::class, 'index'])->name('index');
        Route::post('/entries', [EntryController::class, 'store'])->name('entries.store');
    });

// Keep the training workflow separate from the personal time entries above.
ExampleRoutes::register('Timesheets', 'timesheets');
