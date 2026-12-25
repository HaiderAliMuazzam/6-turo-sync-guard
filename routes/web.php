<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\SyncCaseController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BookingController::class, 'index'])->name('bookings.index');
Route::get('/cases/{syncCase}', [SyncCaseController::class, 'show'])->name('cases.show');
Route::post('/cases/{syncCase}/draft', [SyncCaseController::class, 'draft'])->name('cases.draft');
Route::post('/cases/{syncCase}/response', [SyncCaseController::class, 'response'])->name('cases.response');
Route::post('/cases/{syncCase}/replace', [SyncCaseController::class, 'replace'])->name('cases.replace');
Route::post('/cases/{syncCase}/escalate', [SyncCaseController::class, 'escalate'])->name('cases.escalate');
Route::post('/cases/{syncCase}/sync', [SyncCaseController::class, 'sync'])->name('cases.sync');
