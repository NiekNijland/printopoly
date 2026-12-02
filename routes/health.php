<?php

declare(strict_types=1);

use App\Http\Controllers\Health\Health\ShowController;
use Illuminate\Support\Facades\Route;

Route::get('health', ShowController::class)
    ->middleware('throttle:health')
    ->name('health');
