<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\RiskUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RiskUnitController extends Controller
{
    public function index(): View
    {
        return view('admin.risk-units.index', [
            'units' => RiskUnit::withCount(['risks', 'users'])
                ->orderBy('org_tier_color')
                ->orderBy('parent_group')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:24'],
            'name' => ['required', 'string', 'max:255', 'unique:risk_units,name'],
            'parent_group' => ['nullable', 'string', 'max:120'],
            'org_tier_color' => ['nullable', Rule::in([RiskUnit::TIER_BIRU, RiskUnit::TIER_HIJAU, RiskUnit::TIER_COKELAT_MUDA])],
            'head_title' => ['nullable', 'string', 'max:180'],
            'positions_text' => ['nullable', 'string', 'max:2000'],
        ]);

        $positions = $this->parsePositions($data['positions_text'] ?? '', $data['name'], $data['head_title'] ?? null);
        $code = strtoupper(trim((string) ($data['code'] ?? ''))) ?: strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $data['name']), 0, 8) ?: 'UNIT');

        $createdUnit = RiskUnit::create([
            'code' => $code,
            'name' => $data['name'],
            'parent_group' => $data['parent_group'] ?: 'Rektorat',
            'org_tier_color' => $data['org_tier_color'] ?: RiskUnit::TIER_COKELAT_MUDA,
            'head_title' => $data['head_title'] ?: ('Kepala Bagian ' . $code),
            'positions' => $positions,
            'is_active' => true,
        ]);

        AdminActivityLog::record(
            action: 'unit_created',
            entityType: 'unit',
            entityCode: $createdUnit->code,
            note: 'Unit kerja baru ditambahkan: ' . $createdUnit->code . ' - ' . $createdUnit->name . '.',
            riskUnitId: $createdUnit->id,
            statusLabel: 'Aktif'
        );

        return redirect()->route('admin.risk-units.index')->with('ok', 'Unit kerja beserta nomenklatur jabatan pemilik risiko 2026 berhasil ditambahkan.');
    }

    public function update(Request $request, RiskUnit $riskUnit): RedirectResponse
    {
        if ($request->has('positions_text') || $request->has('name')) {
            $data = $request->validate([
                'code' => ['nullable', 'string', 'max:24'],
                'name' => ['required', 'string', 'max:255', Rule::unique('risk_units', 'name')->ignore($riskUnit->id)],
                'parent_group' => ['nullable', 'string', 'max:120'],
                'org_tier_color' => ['nullable', Rule::in([RiskUnit::TIER_BIRU, RiskUnit::TIER_HIJAU, RiskUnit::TIER_COKELAT_MUDA])],
                'head_title' => ['nullable', 'string', 'max:180'],
                'positions_text' => ['nullable', 'string', 'max:2000'],
                'is_active' => ['nullable', 'boolean'],
            ]);

            $riskUnit->update([
                'code' => strtoupper(trim((string) ($data['code'] ?? $riskUnit->code))),
                'name' => $data['name'],
                'parent_group' => $data['parent_group'] ?? $riskUnit->parent_group,
                'org_tier_color' => $data['org_tier_color'] ?? $riskUnit->org_tier_color,
                'head_title' => $data['head_title'] ?? $riskUnit->head_title,
                'positions' => $this->parsePositions($data['positions_text'] ?? '', $data['name'], $data['head_title'] ?? $riskUnit->head_title),
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $riskUnit->is_active,
            ]);

            AdminActivityLog::record(
                action: 'unit_updated',
                entityType: 'unit',
                entityCode: $riskUnit->code,
                note: 'Data unit kerja ' . $riskUnit->name . ' diperbarui.',
                riskUnitId: $riskUnit->id,
                statusLabel: $riskUnit->is_active ? 'Aktif' : 'Nonaktif'
            );

            return redirect()->route('admin.risk-units.index')->with('ok', 'Data Unit Kerja ' . $riskUnit->name . ' diperbarui.');
        }

        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $riskUnit->update(['is_active' => $data['is_active']]);

        AdminActivityLog::record(
            action: 'unit_updated',
            entityType: 'unit',
            entityCode: $riskUnit->code,
            note: 'Status unit kerja ' . $riskUnit->name . ' diubah menjadi ' . ($data['is_active'] ? 'Aktif' : 'Nonaktif') . '.',
            riskUnitId: $riskUnit->id,
            statusLabel: $data['is_active'] ? 'Aktif' : 'Nonaktif'
        );

        return redirect()->route('admin.risk-units.index')->with('ok', $data['is_active']
            ? 'Unit pemilik risiko diaktifkan.'
            : 'Unit pemilik risiko dinonaktifkan.');
    }

    public function destroy(RiskUnit $riskUnit): RedirectResponse
    {
        if ($riskUnit->risks()->exists() || $riskUnit->users()->exists()) {
            return redirect()->route('admin.risk-units.index')
                ->withErrors(['risk_unit' => 'Unit kerja ' . $riskUnit->name . ' masih memiliki risiko atau akun tertaut. Nonaktifkan unit alih-alih menghapus permanen.']);
        }

        $code = $riskUnit->code ?: 'UNIT';
        $name = $riskUnit->name;
        $riskUnit->delete();

        AdminActivityLog::record(
            action: 'unit_deleted',
            entityType: 'unit',
            entityCode: $code,
            note: 'Unit kerja ' . $code . ' (' . $name . ') dihapus permanen oleh Admin.',
            statusLabel: 'Dihapus'
        );

        return redirect()->route('admin.risk-units.index')
            ->with('ok', 'Unit kerja ' . $name . ' berhasil dihapus permanen.');
    }

    private function parsePositions(string $raw, string $unitName, ?string $headTitle = null): array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n|,/', $raw) ?: [])));
        if ($lines !== []) {
            return $lines;
        }

        return [
            $headTitle ?: ('Kepala Bagian ' . $unitName),
            'Kepala Subbagian ' . $unitName,
            'Koordinator Program Kerja ' . $unitName,
        ];
    }
}
