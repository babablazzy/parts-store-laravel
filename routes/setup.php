<?php

use App\Http\Controllers\SetupController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web setup page
|--------------------------------------------------------------------------
|
| Loaded without the "web" middleware group: no sessions, cookies or CSRF,
| so the page works on a fresh server before the sessions table exists.
| The SETUP_TOKEN secret protects it instead (see SetupController).
|
*/

Route::get('setup.php', [SetupController::class, 'show'])->name('setup.show');
Route::post('setup.php', [SetupController::class, 'run'])->name('setup.run');
