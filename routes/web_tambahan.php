<?php
// TEMPELKAN ke routes/web.php (di bagian atas tambahkan: use App\Http\Controllers\RiskController;)

Route::middleware('auth')->group(function () {
    Route::get('/risks', [RiskController::class, 'index'])->name('risks.index');
    Route::post('/risks', [RiskController::class, 'store'])->name('risks.store');
    Route::delete('/risks/{risk}', [RiskController::class, 'destroy'])->name('risks.destroy');
    Route::get('/risks-export', [RiskController::class, 'export'])->name('risks.export');
});

// Opsional: setelah login langsung ke risk register
// Route::get('/dashboard', fn () => redirect()->route('risks.index'))->middleware('auth')->name('dashboard');
