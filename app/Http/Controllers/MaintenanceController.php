<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    public function index(): View
    {
        return view('admin.maintenance.index', [
            'meta' => SystemSetting::maintenanceMeta(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'message' => ['required', 'string', 'max:1000'],
            'until' => ['nullable', 'string', 'max:100'],
        ]);

        $enabled = (bool) $data['enabled'];
        $before = SystemSetting::isMaintenanceEnabled();

        SystemSetting::setMaintenance(
            $enabled,
            $data['message'],
            $data['until'] ?? null,
            $request->user()->id
        );

        AdminActivityLog::record(
            action: 'maintenance_updated',
            entityType: 'maintenance',
            entityCode: 'MAINTENANCE',
            note: $enabled
                ? 'Mode Maintenance DIAKTIFKAN. Pesan: ' . trim($data['message'])
                : 'Mode Maintenance DINONAKTIFKAN. Akses unit kerja kembali normal.',
            statusLabel: $enabled ? 'Maintenance Aktif' : 'Sistem Normal',
            changedFields: [[
                'field' => 'maintenance_enabled',
                'label' => 'Status Mode Maintenance',
                'before' => $before ? 'Aktif' : 'Nonaktif',
                'after' => $enabled ? 'Aktif' : 'Nonaktif',
            ]],
            actor: $request->user()
        );

        return redirect()->route('admin.maintenance.index')
            ->with('ok', $enabled
                ? 'Mode Maintenance berhasil DIAKTIFKAN. Hanya akun Administrator yang dapat mengakses aplikasi.'
                : 'Mode Maintenance berhasil DINONAKTIFKAN. Seluruh akun unit kerja kini dapat mengakses sistem kembali.');
    }
}
