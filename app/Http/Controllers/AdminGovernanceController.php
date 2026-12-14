<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\RiskCategory;
use App\Models\RiskObjective;
use App\Models\RiskPeriod;
use App\Models\RiskUnit;
use App\Models\SystemNotification;
use App\Models\UnlockRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminGovernanceController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $requestedTab = (string) $request->query('tab', 'periods');
        if ($requestedTab === 'objectives') {
            return redirect()
                ->route('admin.governance.index', ['tab' => 'categories'])
                ->with('ok', 'Menu Master Sasaran di sisi Admin dinonaktifkan karena data SS dan SK bersumber dari RKA 2026 (persiapan integrasi API Triwulan). Seluruh data sasaran yang tertaut ke risiko tetap aman.');
        }

        $activeTab = in_array($requestedTab, ['periods', 'categories'], true) ? $requestedTab : 'periods';

        return view('admin.governance.index', [
            'activeTab' => $activeTab,
            'periods' => RiskPeriod::withCount('risks')->orderByDesc('year')->get(),
            'unlockRequests' => UnlockRequest::with(['riskPeriod', 'riskUnit', 'user', 'risk', 'reviewer'])
                ->latest()
                ->limit(30)
                ->get(),
            'categories' => RiskCategory::withCount('risks')->orderBy('sort_order')->orderBy('code')->get(),
            'riskUnits' => RiskUnit::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function storePeriod(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:2020,2099', 'unique:risk_periods,year'],
            'name' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in([RiskPeriod::STATUS_OPEN, RiskPeriod::STATUS_CLOSED])],
            'active_phase' => ['required', Rule::in([RiskPeriod::PHASE_PLANNING, RiskPeriod::PHASE_MONITORING])],
            'active_quarter' => ['required', 'integer', 'between:1,4'],
            'planning_deadline' => ['nullable', 'date'],
            'monitoring_deadline' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($data, $request): void {
            $setActive = $request->boolean('is_active');
            if ($setActive) {
                RiskPeriod::query()->update(['is_active' => false]);
            }

            RiskPeriod::create([
                'year' => (int) $data['year'],
                'name' => $data['name'],
                'status' => $data['status'],
                'active_phase' => $data['active_phase'],
                'active_quarter' => (int) $data['active_quarter'],
                'is_active' => $setActive,
                'planning_deadline' => $data['planning_deadline'] ?? null,
                'monitoring_deadline' => $data['monitoring_deadline'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
        });

        AdminActivityLog::record(
            action: 'period_created',
            entityType: 'period',
            entityCode: (string) $data['year'],
            note: 'Periode baru ' . $data['name'] . ' (' . $data['status'] . ', TW-' . $data['active_quarter'] . ') ditambahkan.',
            statusLabel: strtoupper($data['status'])
        );

        return redirect()->route('admin.governance.index', ['tab' => 'periods'])
            ->with('ok', 'Periode tahun anggaran ' . $data['year'] . ' berhasil ditambahkan.');
    }

    public function updatePeriod(Request $request, RiskPeriod $period): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in([RiskPeriod::STATUS_OPEN, RiskPeriod::STATUS_CLOSED])],
            'active_phase' => ['required', Rule::in([RiskPeriod::PHASE_PLANNING, RiskPeriod::PHASE_MONITORING])],
            'active_quarter' => ['required', 'integer', 'between:1,4'],
            'planning_deadline' => ['nullable', 'date'],
            'monitoring_deadline' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($data, $period, $request): void {
            $setActive = $request->boolean('is_active');
            if ($setActive) {
                RiskPeriod::query()->whereKeyNot($period->id)->update(['is_active' => false]);
            }

            $period->update([
                'name' => $data['name'],
                'status' => $data['status'],
                'active_phase' => $data['active_phase'],
                'active_quarter' => (int) $data['active_quarter'],
                'is_active' => $setActive ? true : $period->is_active,
                'planning_deadline' => $data['planning_deadline'] ?? null,
                'monitoring_deadline' => $data['monitoring_deadline'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
        });

        AdminActivityLog::record(
            action: 'period_updated',
            entityType: 'period',
            entityCode: (string) $period->year,
            note: 'Pengaturan periode ' . $period->year . ' diperbarui (Status: ' . $data['status'] . ', Fase: ' . $data['active_phase'] . ', Triwulan: ' . $data['active_quarter'] . ').',
            statusLabel: strtoupper($data['status']) . ' / TW-' . $data['active_quarter']
        );

        return redirect()->route('admin.governance.index', ['tab' => 'periods'])
            ->with('ok', 'Pengaturan periode ' . $period->year . ' berhasil diperbarui secara real-time.');
    }

    public function togglePeriodStatus(RiskPeriod $period): RedirectResponse
    {
        $nextStatus = $period->status === RiskPeriod::STATUS_OPEN
            ? RiskPeriod::STATUS_CLOSED
            : RiskPeriod::STATUS_OPEN;

        $period->update(['status' => $nextStatus]);

        AdminActivityLog::record(
            action: 'period_toggled',
            entityType: 'period',
            entityCode: (string) $period->year,
            note: 'Status sesi periode ' . $period->year . ' diubah menjadi ' . ($nextStatus === 'open' ? 'OPEN (Terbuka)' : 'CLOSED (Terkunci)') . '.',
            statusLabel: strtoupper($nextStatus)
        );

        return redirect()->route('admin.governance.index', ['tab' => 'periods'])
            ->with('ok', 'Periode ' . $period->year . ' kini berstatus ' . ($nextStatus === 'open' ? 'DIBUKA (Open).' : 'DIKUNCI (Closed).'));
    }

    public function destroyPeriod(RiskPeriod $period): RedirectResponse
    {
        if ($period->risks()->exists()) {
            return redirect()->route('admin.governance.index', ['tab' => 'periods'])
                ->withErrors(['period_delete' => 'Periode ' . $period->year . ' tidak dapat dihapus karena masih memiliki entri risiko. Gunakan tombol Kunci/Arsip jika ingin menutup sesi.']);
        }

        if ($period->is_active) {
            return redirect()->route('admin.governance.index', ['tab' => 'periods'])
                ->withErrors(['period_delete' => 'Periode ' . $period->year . ' merupakan Periode Default aktif sehingga tidak dapat dihapus. Pindahkan status Default ke periode lain terlebih dahulu.']);
        }

        if (RiskPeriod::count() <= 1) {
            return redirect()->route('admin.governance.index', ['tab' => 'periods'])
                ->withErrors(['period_delete' => 'Minimal satu periode tahunan harus tetap tersedia di sistem.']);
        }

        if ($period->isOpen() && RiskPeriod::where('status', RiskPeriod::STATUS_OPEN)->count() <= 1) {
            return redirect()->route('admin.governance.index', ['tab' => 'periods'])
                ->withErrors(['period_delete' => 'Periode ' . $period->year . ' adalah satu-satunya periode berstatus OPEN. Buka periode lain terlebih dahulu sebelum menghapusnya.']);
        }

        $year = $period->year;
        $name = $period->name;

        DB::transaction(function () use ($period): void {
            UnlockRequest::where('risk_period_id', $period->id)->delete();
            $period->delete();
        });

        AdminActivityLog::record(
            action: 'period_deleted',
            entityType: 'period',
            entityCode: (string) $year,
            note: 'Periode kosong ' . $year . ' (' . $name . ') dihapus permanen oleh Admin.',
            statusLabel: 'DIHAPUS'
        );

        return redirect()->route('admin.governance.index', ['tab' => 'periods'])
            ->with('ok', 'Periode kosong ' . $year . ' (' . $name . ') berhasil dihapus permanen.');
    }

    public function reviewUnlockRequest(Request $request, UnlockRequest $unlockRequest): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([UnlockRequest::STATUS_APPROVED, UnlockRequest::STATUS_REJECTED])],
            'admin_note' => ['nullable', 'string', 'max:1000'],
            'unlocked_hours' => ['nullable', 'integer', 'between:1,720'],
        ]);

        $hours = (int) ($data['unlocked_hours'] ?? 72);
        $adminNote = trim((string) ($data['admin_note'] ?? ''));
        $unlockedUntil = $data['status'] === UnlockRequest::STATUS_APPROVED
            ? now()->addHours($hours)
            : null;

        $unlockRequest->update([
            'status' => $data['status'],
            'admin_note' => $adminNote !== '' ? $adminNote : null,
            'unlocked_until' => $unlockedUntil,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        if ($data['status'] === UnlockRequest::STATUS_APPROVED && $unlockRequest->risk) {
            $unlockRequest->risk->update([
                'is_unlocked' => true,
                'unlocked_until' => $unlockedUntil,
            ]);
        }

        // Hilangkan notifikasi permohonan unlock pada lonceng Admin setelah dieksekusi (Bagian A.1)
        SystemNotification::where('for_admin', true)
            ->where('type', 'unlock_request')
            ->where('sender_id', $unlockRequest->user_id)
            ->whereNull('resolved_at')
            ->update(['resolved_at' => now(), 'read_at' => now()]);

        $approved = $data['status'] === UnlockRequest::STATUS_APPROVED;
        SystemNotification::create([
            'recipient_risk_unit_id' => $unlockRequest->risk_unit_id,
            'for_admin' => false,
            'sender_id' => $request->user()->id,
            'risk_id' => $unlockRequest->risk_id,
            'type' => $approved ? 'unlocked' : 'rejected',
            'requires_action' => $approved,
            'title' => $approved
                ? 'Permohonan Buka Kunci Disetujui Admin (' . $unlockRequest->riskPeriod->year . ')'
                : 'Permohonan Buka Kunci Ditolak Admin (' . $unlockRequest->riskPeriod->year . ')',
            'message' => $approved
                ? 'Akses pengisian fase ' . ($unlockRequest->phase === 'monitoring' ? 'Monitoring' : 'Perencanaan') . ' dibuka hingga ' . $unlockedUntil->format('d/m/Y H:i') . ' WIB.' . ($adminNote !== '' ? ' Catatan Admin: ' . $adminNote : '')
                : 'Permohonan buka kunci belum disetujui.' . ($adminNote !== '' ? ' Alasan Admin: ' . $adminNote : ''),
            'action_url' => route('risks.index', ['period_year' => $unlockRequest->riskPeriod->year]),
        ]);

        AdminActivityLog::record(
            action: 'unlock_reviewed',
            entityType: 'period',
            entityCode: 'UNLOCK-' . $unlockRequest->riskPeriod->year,
            note: ($approved ? 'Permohonan buka kunci disetujui.' : 'Permohonan buka kunci ditolak.') . ($adminNote !== '' ? ' Catatan: ' . $adminNote : ''),
            riskUnitId: $unlockRequest->risk_unit_id,
            statusLabel: $approved ? 'Disetujui' : 'Ditolak'
        );

        return redirect()->route('admin.governance.index', ['tab' => 'periods'])
            ->with('ok', $approved ? 'Permohonan buka kunci unit telah disetujui.' : 'Permohonan buka kunci ditolak.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:risk_categories,code'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'between:1,999'],
        ]);

        $nextOrder = (int) ($data['sort_order'] ?? ((int) RiskCategory::max('sort_order') + 1));

        $createdCat = RiskCategory::create([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'description' => isset($data['description']) && trim((string) $data['description']) !== '' ? trim((string) $data['description']) : null,
            'sort_order' => $nextOrder,
            'is_active' => true,
        ]);

        AdminActivityLog::record(
            action: 'category_created',
            entityType: 'category',
            entityCode: $createdCat->code,
            note: 'Kategori risiko baru ditambahkan: ' . $createdCat->code . ' - ' . $createdCat->name . '.',
            statusLabel: 'Aktif'
        );

        return redirect()->route('admin.governance.index', ['tab' => 'categories'])
            ->with('ok', 'Kategori risiko ' . strtoupper(trim($data['code'])) . ' berhasil ditambahkan.');
    }

    public function updateCategory(Request $request, RiskCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('risk_categories', 'code')->ignore($category->id)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ]);

        $updatePayload = [
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'is_active' => (bool) $data['is_active'],
        ];
        if ($request->has('description')) {
            $desc = trim((string) ($data['description'] ?? ''));
            $updatePayload['description'] = $desc !== '' ? $desc : null;
        }
        $category->update($updatePayload);

        AdminActivityLog::record(
            action: 'category_updated',
            entityType: 'category',
            entityCode: $category->code,
            note: 'Kategori risiko ' . $category->code . ' diperbarui menjadi "' . $category->name . '" (' . ($category->is_active ? 'Aktif' : 'Nonaktif') . ').',
            statusLabel: $category->is_active ? 'Aktif' : 'Nonaktif'
        );

        return redirect()->route('admin.governance.index', ['tab' => 'categories'])
            ->with('ok', 'Kategori risiko ' . $category->code . ' berhasil diperbarui.');
    }

    public function destroyCategory(RiskCategory $category): RedirectResponse
    {
        if ($category->risks()->exists()) {
            return redirect()->route('admin.governance.index', ['tab' => 'categories'])
                ->withErrors(['category' => 'Kategori ' . $category->code . ' masih digunakan pada entri risiko. Nonaktifkan kategori alih-alih menghapus permanen.']);
        }

        $code = $category->code;
        $name = $category->name;
        $category->delete();

        AdminActivityLog::record(
            action: 'category_deleted',
            entityType: 'category',
            entityCode: $code,
            note: 'Kategori risiko ' . $code . ' (' . $name . ') dihapus permanen oleh Admin.',
            statusLabel: 'Dihapus'
        );

        return redirect()->route('admin.governance.index', ['tab' => 'categories'])
            ->with('ok', 'Kategori risiko ' . $code . ' berhasil dihapus permanen.');
    }

    public function storeObjective(Request $request): RedirectResponse
    {
        return $this->redirectDisabledObjectiveMaster();
    }

    public function updateObjective(Request $request, RiskObjective $objective): RedirectResponse
    {
        return $this->redirectDisabledObjectiveMaster();
    }

    public function destroyObjective(RiskObjective $objective): RedirectResponse
    {
        return $this->redirectDisabledObjectiveMaster();
    }

    private function redirectDisabledObjectiveMaster(): RedirectResponse
    {
        return redirect()
            ->route('admin.governance.index', ['tab' => 'categories'])
            ->withErrors([
                'objective' => 'Pengelolaan Master Sasaran di sisi Admin dinonaktifkan karena data SS/SK bersumber dari RKA 2026 (dan ke depan dari API Triwulan). Data sasaran lama tetap utuh.',
            ]);
    }
}
