<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect('/dashboard'));

// Main pages - разделение на контексты
Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
Route::get('/iss', [\App\Http\Controllers\IssController::class, 'index'])->name('iss');
Route::get('/osdr', [\App\Http\Controllers\OsdrController::class, 'index'])->name('osdr');
Route::get('/telemetry', [\App\Http\Controllers\TelemetryController::class, 'index'])->name('telemetry.index');
Route::get('/telemetry/export', [\App\Http\Controllers\TelemetryController::class, 'exportXlsx'])->name('telemetry.export');

// API endpoints
Route::get('/api/iss/last', [\App\Http\Controllers\ProxyController::class, 'last']);
Route::get('/api/iss/trend', [\App\Http\Controllers\ProxyController::class, 'trend']);
Route::get('/api/iss/points', [\App\Http\Controllers\ProxyController::class, 'points']);
Route::get('/api/jwst/feed', [\App\Http\Controllers\DashboardController::class, 'jwstFeed']);
Route::get("/api/astro/events", [\App\Http\Controllers\AstroController::class, "events"]);
Route::get("/api/astro/auth", [\App\Http\Controllers\AstroController::class, "auth"]);

// CMS
Route::get('/page/{slug}', [\App\Http\Controllers\CmsController::class, 'page']);
