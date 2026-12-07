<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\Announcement;
use App\Models\RiskUnit;
use App\Models\SystemNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        return view('admin.announcements.index', [
            'announcements' => Announcement::with(['riskUnits', 'creator'])->latest()->get(),
            'riskUnits' => RiskUnit::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'label' => ['required', 'string', 'max:60'],
            'body' => ['required', 'string', 'max:4000'],
            'scope' => ['required', Rule::in([Announcement::SCOPE_GLOBAL, Announcement::SCOPE_TARGETED])],
            'risk_unit_ids' => ['required_if:scope,' . Announcement::SCOPE_TARGETED, 'nullable', 'array'],
            'risk_unit_ids.*' => ['integer', 'exists:risk_units,id'],
            'expires_at' => ['nullable', 'date'],
        ], [
            'risk_unit_ids.required_if' => 'Pilih minimal satu unit kerja penerima untuk pengumuman tertarget.',
        ]);

        $announcement = Announcement::create([
            'title' => $data['title'],
            'label' => $data['label'],
            'body' => $data['body'],
            'scope' => $data['scope'],
            'is_active' => true,
            'expires_at' => $data['expires_at'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        if ($data['scope'] === Announcement::SCOPE_TARGETED && ! empty($data['risk_unit_ids'])) {
            $targetIds = array_values(array_unique(array_map('intval', $data['risk_unit_ids'])));
            $announcement->riskUnits()->sync($targetIds);
        } else {
            $targetIds = RiskUnit::where('is_active', true)->pluck('id')->all();
        }

        // Kirim notifikasi informasi (bukan aksi) agar pengumuman tampil di lonceng & bisa ditandai telah dibaca
        foreach ($targetIds as $unitId) {
            SystemNotification::create([
                'recipient_risk_unit_id' => $unitId,
                'for_admin' => false,
                'is_broadcast' => $data['scope'] === Announcement::SCOPE_GLOBAL,
                'sender_id' => $request->user()->id,
                'type' => $data['scope'] === Announcement::SCOPE_GLOBAL ? 'broadcast' : 'direct_notice',
                'requires_action' => false,
                'title' => '[' . $data['label'] . '] ' . $data['title'],
                'message' => $data['body'],
                'action_url' => route('posts.index'),
            ]);
        }

        AdminActivityLog::record(
            action: 'announcement_created',
            entityType: 'announcement',
            entityCode: 'POST-' . $announcement->id,
            note: 'Pengumuman diterbitkan (' . ($data['scope'] === Announcement::SCOPE_GLOBAL ? 'Global' : 'Tertarget ' . count($targetIds) . ' unit') . '): ' . $announcement->title,
            riskUnitId: count($targetIds) === 1 ? $targetIds[0] : null,
            statusLabel: 'Aktif'
        );

        return redirect()->route('admin.announcements.index')
            ->with('ok', 'Pengumuman berhasil disiarkan sesuai cakupan penerima.');
    }

    public function toggle(Announcement $announcement): RedirectResponse
    {
        $announcement->update(['is_active' => ! $announcement->is_active]);

        AdminActivityLog::record(
            action: 'announcement_toggled',
            entityType: 'announcement',
            entityCode: 'POST-' . $announcement->id,
            note: 'Status pengumuman "' . $announcement->title . '" diubah menjadi ' . ($announcement->is_active ? 'Aktif' : 'Nonaktif') . '.',
            statusLabel: $announcement->is_active ? 'Aktif' : 'Nonaktif'
        );

        return redirect()->route('admin.announcements.index')
            ->with('ok', $announcement->is_active ? 'Pengumuman diaktifkan.' : 'Pengumuman dinonaktifkan.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $postCode = 'POST-' . $announcement->id;
        $postTitle = $announcement->title;
        $announcement->delete();

        AdminActivityLog::record(
            action: 'announcement_deleted',
            entityType: 'announcement',
            entityCode: $postCode,
            note: 'Pengumuman "' . $postTitle . '" dihapus permanen oleh Admin.',
            statusLabel: 'Dihapus'
        );

        return redirect()->route('admin.announcements.index')
            ->with('ok', 'Pengumuman dihapus.');
    }
}
