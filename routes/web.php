<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::post('/import', [DashboardController::class, 'import'])->name('reports.import');
Route::post('/sample-data', [DashboardController::class, 'loadSample'])->name('reports.sample');
Route::delete('/reset-data', [DashboardController::class, 'reset'])->name('reports.reset');
