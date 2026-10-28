<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RiskController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', fn () => auth()->check()
    ? redirect()->route('dashboard')
    : redirect()->route('login'));

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [RiskController::class, 'dashboard'])
        ->middleware('dashboard.admin')
        ->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/risks', [RiskController::class, 'index'])->name('risks.index');
    Route::post('/risks', [RiskController::class, 'store'])->name('risks.store');
    Route::get('/risks/{risk}/edit', [RiskController::class, 'edit'])->name('risks.edit');
    Route::put('/risks/{risk}', [RiskController::class, 'update'])->name('risks.update');
    Route::get('/risks-export', [RiskController::class, 'export'])->name('risks.export');
    Route::delete('/risks/{risk}', [RiskController::class, 'destroy'])->name('risks.destroy');
});

require __DIR__.'/auth.php';
