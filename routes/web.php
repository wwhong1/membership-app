<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\RewardReportController;

Route::get('/', function () {
    return redirect('/members');
});

// Member Registration (public)
Route::get('/register', [MemberController::class, 'create'])->name('members.register');
Route::post('/register', [MemberController::class, 'store'])->name('members.store');

// Member Management
Route::prefix('members')->name('members.')->group(function () {
    // Export must be declared before {member} wildcard to avoid route conflict
    Route::get('/export/csv', [MemberController::class, 'exportCsv'])->name('export.csv');
    Route::get('/', [MemberController::class, 'index'])->name('index');
    Route::get('/{member}', [MemberController::class, 'show'])->name('show');
    Route::get('/{member}/edit', [MemberController::class, 'edit'])->name('edit');
    Route::put('/{member}', [MemberController::class, 'update'])->name('update');
    Route::delete('/{member}', [MemberController::class, 'destroy'])->name('destroy');
    Route::patch('/{member}/status', [MemberController::class, 'updateStatus'])->name('updateStatus');
});

// Address Management (nested under members)
Route::prefix('members/{member}/addresses')->name('addresses.')->group(function () {
    Route::get('/create', [AddressController::class, 'create'])->name('create');
    Route::post('/', [AddressController::class, 'store'])->name('store');
    Route::get('/{address}/edit', [AddressController::class, 'edit'])->name('edit');
    Route::put('/{address}', [AddressController::class, 'update'])->name('update');
    Route::delete('/{address}', [AddressController::class, 'destroy'])->name('destroy');
});

// Promotion Management
Route::prefix('promotions')->name('promotions.')->group(function () {
    Route::get('/', [PromotionController::class, 'index'])->name('index');
    Route::get('/create', [PromotionController::class, 'create'])->name('create');
    Route::post('/', [PromotionController::class, 'store'])->name('store');
    Route::get('/{promotion}/edit', [PromotionController::class, 'edit'])->name('edit');
    Route::put('/{promotion}', [PromotionController::class, 'update'])->name('update');
});

// Reward Report
Route::prefix('rewards')->name('rewards.')->group(function () {
    Route::get('/', [RewardReportController::class, 'index'])->name('index');
    Route::get('/export', [RewardReportController::class, 'export'])->name('export');
});
