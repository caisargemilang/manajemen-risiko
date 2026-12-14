<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminGovernanceController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AuditTrailController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RiskController;
use App\Http\Controllers\RiskUnitController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    session()->reflash();

    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->middleware('no.cache');

Route::get('/csrf-token', function () {
    return response()->json([
        'token' => csrf_token(),
        'refreshed_at' => now()->timezone('Asia/Jakarta')->format('H:i:s') . ' WIB',
    ]);
})->middleware('no.cache')->name('csrf.token');

Route::get('/notifications/poll', [NotificationController::class, 'poll'])
    ->middleware('no.cache')
    ->name('notifications.poll');

Route::get('/dashboard/freshness', [RiskController::class, 'dashboardFreshness'])
    ->middleware('no.cache')
    ->name('dashboard.freshness');

Route::middleware(['auth', 'password.change', 'no.cache'])->group(function () {
    Route::get('/dashboard', [RiskController::class, 'dashboard'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Risk Register, Sasaran (Read-Only Unit), Buku Unit, Monitoring 12 Bulan, & Dokumen Evidence
    Route::get('/sasaran', [RiskController::class, 'objectives'])->name('objectives.index');
    Route::get('/risks', [RiskController::class, 'index'])->name('risks.index');
    Route::post('/risks', [RiskController::class, 'store'])->name('risks.store');
    Route::post('/risks/submit-to-admin', [RiskController::class, 'submitToAdmin'])->name('risks.submit-to-admin');
    Route::get('/risks/{risk}/edit', [RiskController::class, 'edit'])->name('risks.edit');
    Route::put('/risks/{risk}', [RiskController::class, 'update'])->name('risks.update');
    Route::post('/risks/{risk}/monitoring', [RiskController::class, 'updateMonitoring'])->name('risks.monitoring.update');
    Route::get('/risks/{risk}/evidence/{action?}', [RiskController::class, 'downloadEvidence'])->name('risks.evidence.download');
    Route::post('/risks/{risk}/review', [RiskController::class, 'review'])->name('risks.review');
    Route::post('/risks/{risk}/unlock', [RiskController::class, 'unlock'])->name('risks.unlock');
    Route::post('/unlock-requests', [RiskController::class, 'requestUnlock'])->name('unlock-requests.store');

    Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
    Route::get('/documents/items/{document}', [DocumentController::class, 'download'])->name('documents.download');
    Route::delete('/documents/items/{document}', [DocumentController::class, 'destroyDocument'])->name('documents.items.destroy');
    Route::delete('/documents/risks/{risk}/{kind}', [DocumentController::class, 'destroyPrimary'])->whereIn('kind', ['file', 'url'])->name('documents.primary.destroy');
    Route::delete('/documents/mitigations/{action}/{kind}', [DocumentController::class, 'destroyMitigation'])->whereIn('kind', ['file', 'url'])->name('documents.mitigations.destroy');
    Route::get('/posts', [DocumentController::class, 'posts'])->name('posts.index');

    Route::get('/risks-export', [RiskController::class, 'export'])->name('risks.export');
    Route::get('/risks-export-excel', [RiskController::class, 'exportExcel'])->name('risks.export.excel');
    Route::get('/risks-template-excel', [RiskController::class, 'exportBlankTemplate'])->name('risks.template.excel');
    Route::get('/risks-pdf', [RiskController::class, 'printPdf'])->name('risks.pdf');
    Route::get('/risks-pdf-download', [RiskController::class, 'downloadPdf'])->name('risks.pdf.download');
    Route::delete('/risks/{risk}', [RiskController::class, 'destroy'])->name('risks.destroy');

    // Sistem Notifikasi & Komunikasi Dua Arah Real-Time
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
        Route::post('/{notification}/read', [NotificationController::class, 'markRead'])->name('read');
        Route::post('/direct-notice', [NotificationController::class, 'sendDirectNotice'])->middleware('admin')->name('direct-notice');
        Route::delete('/{notification}', [NotificationController::class, 'destroy'])->middleware('admin')->name('destroy');
    });

    // Administrasi Pengaturan Akun Unit 2026, Master Data Dinamis, Periode, Audit Trail, Maintenance, & Pengumuman
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/audit-trail', [AuditTrailController::class, 'index'])->name('audit-trail.index');
        Route::get('/maintenance', [MaintenanceController::class, 'index'])->name('maintenance.index');
        Route::put('/maintenance', [MaintenanceController::class, 'update'])->name('maintenance.update');

        Route::prefix('unit-accounts')->name('accounts.')->group(function () {
            Route::get('/', [AccountController::class, 'index'])->name('index');
            Route::post('/', [AccountController::class, 'store'])->name('store');
            Route::patch('/{user}/unit', [AccountController::class, 'updateUnitBinding'])->name('unit.update');
            Route::put('/{user}/password', [AccountController::class, 'resetPassword'])->name('password.reset');
        });

        Route::prefix('risk-units')->name('risk-units.')->group(function () {
            Route::get('/', [RiskUnitController::class, 'index'])->name('index');
            Route::post('/', [RiskUnitController::class, 'store'])->name('store');
            Route::patch('/{riskUnit}', [RiskUnitController::class, 'update'])->name('update');
            Route::delete('/{riskUnit}', [RiskUnitController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('governance')->name('governance.')->group(function () {
            Route::get('/', [AdminGovernanceController::class, 'index'])->name('index');
            Route::post('/periods', [AdminGovernanceController::class, 'storePeriod'])->name('periods.store');
            Route::put('/periods/{period}', [AdminGovernanceController::class, 'updatePeriod'])->name('periods.update');
            Route::post('/periods/{period}/toggle', [AdminGovernanceController::class, 'togglePeriodStatus'])->name('periods.toggle');
            Route::delete('/periods/{period}', [AdminGovernanceController::class, 'destroyPeriod'])->name('periods.destroy');
            Route::post('/unlock-requests/{unlockRequest}/review', [AdminGovernanceController::class, 'reviewUnlockRequest'])->name('unlock-requests.review');

            Route::post('/categories', [AdminGovernanceController::class, 'storeCategory'])->name('categories.store');
            Route::put('/categories/{category}', [AdminGovernanceController::class, 'updateCategory'])->name('categories.update');
            Route::delete('/categories/{category}', [AdminGovernanceController::class, 'destroyCategory'])->name('categories.destroy');

            Route::post('/objectives', [AdminGovernanceController::class, 'storeObjective'])->name('objectives.store');
            Route::put('/objectives/{objective}', [AdminGovernanceController::class, 'updateObjective'])->name('objectives.update');
            Route::delete('/objectives/{objective}', [AdminGovernanceController::class, 'destroyObjective'])->name('objectives.destroy');
        });

        Route::prefix('announcements')->name('announcements.')->group(function () {
            Route::get('/', [AnnouncementController::class, 'index'])->name('index');
            Route::post('/', [AnnouncementController::class, 'store'])->name('store');
            Route::post('/{announcement}/toggle', [AnnouncementController::class, 'toggle'])->name('toggle');
            Route::delete('/{announcement}', [AnnouncementController::class, 'destroy'])->name('destroy');
        });
    });
});

require __DIR__.'/auth.php';
