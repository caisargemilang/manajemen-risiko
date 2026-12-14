<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Risk;
use App\Models\RiskPeriod;
use App\Models\RiskUnit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DocumentController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();
        $periods = RiskPeriod::orderByDesc('year')->get();
        $selectedPeriod = $request->filled('period_year')
            ? (RiskPeriod::where('year', (int) $request->input('period_year'))->first() ?? RiskPeriod::current())
            : RiskPeriod::current();

        $selectedUnitId = $isAdmin ? $request->query('owner_unit_id') : null;

        $risks = Risk::with(['riskUnit', 'riskCategory', 'mitigationActions'])
            ->where(function (Builder $q) use ($selectedPeriod) {
                $q->where('risk_period_id', $selectedPeriod->id)->orWhereNull('risk_period_id');
            })
            ->when($isAdmin, fn (Builder $q) => $q->where('review_status', '!=', Risk::REVIEW_DRAFT))
            ->when(! $isAdmin, function (Builder $q) use ($user) {
                $q->where(function (Builder $sub) use ($user) {
                    $sub->where('user_id', $user->id);
                    if ($user->risk_unit_id) {
                        $sub->orWhere('risk_unit_id', $user->risk_unit_id);
                    }
                });
            })
            ->when($isAdmin && $selectedUnitId, fn (Builder $q) => $q->where('risk_unit_id', (int) $selectedUnitId))
            ->latest()
            ->get();

        $documents = collect();
        foreach ($risks as $risk) {
            if ($risk->evidence_path) {
                $documents->push((object) [
                    'risk' => $risk,
                    'action' => null,
                    'is_link' => false,
                    'kind' => 'Berkas Dokumen Utama / Evaluasi Risiko',
                    'name' => $risk->evidence_original_name ?: basename($risk->evidence_path),
                    'unit_name' => $risk->riskUnit?->name ?? '-',
                    'updated_at' => $risk->updated_at,
                    'view_url' => route('risks.evidence.download', ['risk' => $risk, 'view' => 1]),
                    'download_url' => route('risks.evidence.download', ['risk' => $risk]),
                    'external_url' => null,
                ]);
            }

            if ($risk->evidence_url) {
                $documents->push((object) [
                    'risk' => $risk,
                    'action' => null,
                    'is_link' => true,
                    'kind' => 'Tautan Dokumen Utama (Link Eksternal)',
                    'name' => $risk->evidence_url,
                    'unit_name' => $risk->riskUnit?->name ?? '-',
                    'updated_at' => $risk->updated_at,
                    'view_url' => $risk->evidence_url,
                    'download_url' => null,
                    'external_url' => $risk->evidence_url,
                ]);
            }

            foreach ($risk->mitigationActions as $act) {
                if ($act->evidence_path) {
                    $documents->push((object) [
                        'risk' => $risk,
                        'action' => $act,
                        'is_link' => false,
                        'kind' => 'Berkas Bukti Butir Mitigasi #' . $act->sort_order,
                        'name' => $act->evidence_original_name ?: basename($act->evidence_path),
                        'unit_name' => $risk->riskUnit?->name ?? '-',
                        'updated_at' => $act->updated_at,
                        'view_url' => route('risks.evidence.download', ['risk' => $risk, 'action' => $act, 'view' => 1]),
                        'download_url' => route('risks.evidence.download', ['risk' => $risk, 'action' => $act]),
                        'external_url' => null,
                    ]);
                }

                if ($act->evidence_url) {
                    $documents->push((object) [
                        'risk' => $risk,
                        'action' => $act,
                        'is_link' => true,
                        'kind' => 'Tautan Bukti Butir Mitigasi #' . $act->sort_order,
                        'name' => $act->evidence_url,
                        'unit_name' => $risk->riskUnit?->name ?? '-',
                        'updated_at' => $act->updated_at,
                        'view_url' => $act->evidence_url,
                        'download_url' => null,
                        'external_url' => $act->evidence_url,
                    ]);
                }
            }
        }

        return view('documents.index', [
            'documents' => $documents,
            'risks' => $risks,
            'periods' => $periods,
            'selectedPeriod' => $selectedPeriod,
            'riskUnits' => $isAdmin ? RiskUnit::where('is_active', true)->orderBy('name')->get() : collect(),
            'selectedUnitId' => $selectedUnitId,
            'isAdmin' => $isAdmin,
        ]);
    }

    public function posts(Request $request): View
    {
        $user = $request->user();
        $announcements = Announcement::with(['riskUnits', 'creator'])
            ->activeForUser($user)
            ->latest()
            ->get();

        return view('posts.index', [
            'announcements' => $announcements,
            'isAdmin' => $user->isAdmin(),
        ]);
    }
}
