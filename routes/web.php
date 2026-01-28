<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\AnalysisController::class, 'create'])->name('dashboard');
    Route::post('/analyze', [App\Http\Controllers\AnalysisController::class, 'store'])->name('analyze');
    Route::get('/analysis/{analysis}', [App\Http\Controllers\AnalysisController::class, 'show'])->name('analysis.show');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

Route::middleware('auth')->group(function () {
    Route::post('/jobs/search', [App\Http\Controllers\JobController::class, 'search'])->name('jobs.search');
    Route::post('/jobs/apply', [App\Http\Controllers\JobController::class, 'apply'])->name('jobs.apply');
    Route::get('/my-applications', [App\Http\Controllers\JobController::class, 'myApplications'])->name('jobs.my-applications');
});
