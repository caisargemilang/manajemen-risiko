<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Risk;
use App\Models\RiskDocument;
use App\Models\RiskHistory;
use App\Models\RiskMitigationAction;
use App\Models\RiskPeriod;
use App\Models\RiskUnit;
use App\Models\StoredEvidence;
use App\Models\User;
use App\Support\EvidenceUploadValidator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

        $risks = Risk::with(['riskUnit', 'riskCategory', 'mitigationActions', 'documents'])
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

        $canManageDocuments = ! $isAdmin && $selectedPeriod->isOpen();
        $documents = collect();

        foreach ($risks as $risk) {
            if ($risk->evidence_path) {
                $name = $risk->evidence_original_name ?: basename($risk->evidence_path);
                $primaryFileKind = $risk->evidence_label
                    ? 'Berkas Utama: ' . $risk->evidence_label
                    : 'Berkas Dokumen Utama / Evaluasi Risiko';
                $documents->push((object) [
                    'risk' => $risk,
                    'action' => null,
                    'document' => null,
                    'is_link' => false,
                    'kind' => $primaryFileKind,
                    'name' => $name,
                    'unit_name' => $risk->riskUnit?->name ?? '-',
                    'updated_at' => $risk->updated_at,
                    'view_url' => route('risks.evidence.download', ['risk' => $risk, 'view' => 1]),
                    'download_url' => route('risks.evidence.download', ['risk' => $risk]),
                    'external_url' => null,
                    'can_delete' => $canManageDocuments,
                    'delete_url' => route('documents.primary.destroy', ['risk' => $risk, 'kind' => 'file']),
                    'delete_label' => 'Berkas Utama "' . $name . '" pada ' . $risk->code,
                ]);
            }

            if ($risk->evidence_url) {
                $primaryUrlKind = $risk->evidence_label
                    ? 'Tautan Utama: ' . $risk->evidence_label
                    : 'Tautan Dokumen Utama (Link Eksternal)';
                $documents->push((object) [
                    'risk' => $risk,
                    'action' => null,
                    'document' => null,
                    'is_link' => true,
                    'kind' => $primaryUrlKind,
                    'name' => $risk->evidence_url,
                    'unit_name' => $risk->riskUnit?->name ?? '-',
                    'updated_at' => $risk->updated_at,
                    'view_url' => $risk->evidence_url,
                    'download_url' => null,
                    'external_url' => $risk->evidence_url,
                    'can_delete' => $canManageDocuments,
                    'delete_url' => route('documents.primary.destroy', ['risk' => $risk, 'kind' => 'url']),
                    'delete_label' => 'Tautan Utama pada ' . $risk->code,
                ]);
            }

            foreach ($risk->documents as $extraDoc) {
                $isLink = $extraDoc->isLink();
                $displayName = $extraDoc->displayName();
                $kindLabel = $extraDoc->label
                    ? ($isLink ? 'Tautan Pendukung: ' . $extraDoc->label : 'Berkas Pendukung: ' . $extraDoc->label)
                    : ($isLink ? 'Tautan Dokumen Tambahan (Link Eksternal)' : 'Berkas Dokumen Tambahan');

                $documents->push((object) [
                    'risk' => $risk,
                    'action' => null,
                    'document' => $extraDoc,
                    'is_link' => $isLink,
                    'kind' => $kindLabel,
                    'name' => $displayName,
                    'unit_name' => $risk->riskUnit?->name ?? '-',
                    'updated_at' => $extraDoc->updated_at,
                    'view_url' => $isLink
                        ? $extraDoc->external_url
                        : route('documents.download', ['document' => $extraDoc, 'view' => 1]),
                    'download_url' => $isLink
                        ? null
                        : route('documents.download', ['document' => $extraDoc]),
                    'external_url' => $isLink ? $extraDoc->external_url : null,
                    'can_delete' => $canManageDocuments,
                    'delete_url' => route('documents.items.destroy', ['document' => $extraDoc]),
                    'delete_label' => ($isLink ? 'Tautan "' : 'Berkas "') . $displayName . '" pada ' . $risk->code,
                ]);
            }

            foreach ($risk->mitigationActions as $act) {
                if ($act->evidence_path) {
                    $name = $act->evidence_original_name ?: basename($act->evidence_path);
                    $documents->push((object) [
                        'risk' => $risk,
                        'action' => $act,
                        'document' => null,
                        'is_link' => false,
                        'kind' => 'Berkas Bukti Butir Mitigasi #' . $act->sort_order,
                        'name' => $name,
                        'unit_name' => $risk->riskUnit?->name ?? '-',
                        'updated_at' => $act->updated_at,
                        'view_url' => route('risks.evidence.download', ['risk' => $risk, 'action' => $act, 'view' => 1]),
                        'download_url' => route('risks.evidence.download', ['risk' => $risk, 'action' => $act]),
                        'external_url' => null,
                        'can_delete' => $canManageDocuments,
                        'delete_url' => route('documents.mitigations.destroy', ['action' => $act, 'kind' => 'file']),
                        'delete_label' => 'Berkas Bukti Butir #' . $act->sort_order . ' "' . $name . '" pada ' . $risk->code,
                    ]);
                }

                if ($act->evidence_url) {
                    $documents->push((object) [
                        'risk' => $risk,
                        'action' => $act,
                        'document' => null,
                        'is_link' => true,
                        'kind' => 'Tautan Bukti Butir Mitigasi #' . $act->sort_order,
                        'name' => $act->evidence_url,
                        'unit_name' => $risk->riskUnit?->name ?? '-',
                        'updated_at' => $act->updated_at,
                        'view_url' => $act->evidence_url,
                        'download_url' => null,
                        'external_url' => $act->evidence_url,
                        'can_delete' => $canManageDocuments,
                        'delete_url' => route('documents.mitigations.destroy', ['action' => $act, 'kind' => 'url']),
                        'delete_label' => 'Tautan Bukti Butir #' . $act->sort_order . ' pada ' . $risk->code,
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

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->isAdmin(), 403, 'Administrator tidak mengunggah berkas bukti atas nama unit kerja.');

        $validator = Validator::make($request->all(), [
            'risk_id' => ['required', 'integer', 'exists:risks,id'],
            'label' => ['nullable', 'string', 'max:255'],
            'evidence_url' => ['nullable', 'string', 'max:1000'],
        ], [
            'risk_id.required' => 'Pilih entri risiko terlebih dahulu.',
        ]);

        $validatedUrl = null;
        $validator->after(function ($v) use ($request, &$validatedUrl): void {
            $fileErr = EvidenceUploadValidator::validateFromRequest($request, 'evidence_file');
            if ($fileErr !== null) {
                $v->errors()->add('evidence_file', $fileErr);
            }

            $urlCheck = EvidenceUploadValidator::validateUrl($request->input('evidence_url'));
            if ($urlCheck['error'] !== null) {
                $v->errors()->add('evidence_url', $urlCheck['error']);
            } else {
                $validatedUrl = $urlCheck['url'];
            }

            if (! $request->hasFile('evidence_file') && ! $validatedUrl) {
                $v->errors()->add('evidence_file', 'Unggah minimal satu berkas bukti (maks. 2 MB) atau masukkan tautan URL bukti eksternal.');
            }
        });

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $risk = Risk::with('riskPeriod')->findOrFail((int) $request->input('risk_id'));
        abort_unless($this->userOwnsRisk($user, $risk), 403);

        $period = $risk->riskPeriod ?? RiskPeriod::current();
        if (! $period->isOpen()) {
            return redirect()->route('documents.index', ['period_year' => $period->year])
                ->withErrors(['period_lock' => 'Periode ' . $period->year . ' berstatus Arsip (Read-Only) sehingga berkas bukti tidak dapat ditambahkan.']);
        }

        $label = trim((string) $request->input('label', '')) ?: null;
        $savedNames = [];

        DB::transaction(function () use ($request, $risk, $user, $label, $validatedUrl, &$savedNames): void {
            $disk = config('filesystems.evidence_disk', 'public');

            if ($request->hasFile('evidence_file')) {
                $file = $request->file('evidence_file');
                $originalName = $file->getClientOriginalName();
                $sizeBytes = (int) ($file->getSize() ?: 0);
                $storedPath = StoredEvidence::storeUploadedFile($file, 'evidences/' . $risk->id, $disk);

                if (empty($risk->evidence_path) && $label === null) {
                    $risk->evidence_path = $storedPath;
                    $risk->evidence_original_name = $originalName;
                    $risk->save();
                } else {
                    RiskDocument::create([
                        'risk_id' => $risk->id,
                        'uploaded_by' => $user->id,
                        'label' => $label,
                        'file_path' => $storedPath,
                        'original_name' => $originalName,
                        'file_size' => $sizeBytes > 0 ? $sizeBytes : null,
                    ]);
                }

                $savedNames[] = $originalName;
            }

            if ($validatedUrl !== null) {
                if (empty($risk->evidence_url) && $label === null) {
                    $risk->evidence_url = $validatedUrl;
                    $risk->save();
                } else {
                    RiskDocument::create([
                        'risk_id' => $risk->id,
                        'uploaded_by' => $user->id,
                        'label' => $label,
                        'external_url' => $validatedUrl,
                    ]);
                }

                $savedNames[] = $validatedUrl;
            }

            RiskHistory::create([
                'risk_id' => $risk->id,
                'risk_unit_id' => $risk->risk_unit_id,
                'actor_id' => $user->id,
                'actor_role' => 'unit',
                'action' => RiskHistory::ACTION_EVIDENCE_UPLOADED,
                'review_status' => $risk->review_status,
                'note' => 'Dokumen / tautan bukti baru ditambahkan melalui halaman Document: ' . implode(', ', $savedNames),
                'changed_fields' => [[
                    'field' => 'documents',
                    'label' => 'Dokumen / Tautan Bukti',
                    'before' => '(Ditambahkan tanpa menimpa berkas lama)',
                    'after' => implode(', ', $savedNames),
                ]],
            ]);
        });

        return redirect()->route('documents.index', ['period_year' => $period->year])
            ->with('ok', 'Dokumen/tautan bukti untuk ' . $risk->code . ' berhasil ditambahkan tanpa menimpa berkas sebelumnya.');
    }

    public function download(Request $request, RiskDocument $document): StreamedResponse|Response
    {
        $risk = $document->risk()->firstOrFail();
        $user = $request->user();
        abort_unless($user->isAdmin() || $this->userOwnsRisk($user, $risk), 403);
        abort_if($user->isAdmin() && $risk->isDraft(), 403, 'Dokumen pada risiko berstatus Draf belum dikirim ke Admin.');

        $path = $document->file_path;
        $name = $document->original_name ?: ($path ? basename($path) : 'dokumen-bukti');
        abort_if(! $path, 404, 'Berkas bukti pelaksanaan tidak ditemukan.');

        $disk = config('filesystems.evidence_disk', 'public');
        if (Storage::disk($disk)->exists($path)) {
            if ($request->boolean('view')) {
                return Storage::disk($disk)->response($path, $name);
            }

            return Storage::disk($disk)->download($path, $name);
        }

        $stored = StoredEvidence::findByPath($path);
        abort_if(! $stored, 404, 'Berkas bukti pelaksanaan tidak ditemukan.');

        $binary = base64_decode($stored->content_base64, true);
        abort_if($binary === false, 404, 'Berkas bukti pelaksanaan tidak dapat dibaca.');

        $disposition = $request->boolean('view') ? 'inline' : 'attachment';
        $safeName = str_replace(['"', "\r", "\n"], '', $name ?: $stored->original_name);

        return response($binary, 200, [
            'Content-Type' => $stored->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => $disposition . '; filename="' . $safeName . '"',
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function destroyDocument(Request $request, RiskDocument $document): RedirectResponse
    {
        $user = $request->user();
        $risk = $document->risk()->with('riskPeriod')->firstOrFail();
        abort_unless(! $user->isAdmin() && $this->userOwnsRisk($user, $risk), 403);

        $period = $risk->riskPeriod ?? RiskPeriod::current();
        if (! $period->isOpen()) {
            return redirect()->route('documents.index', ['period_year' => $period->year])
                ->withErrors(['period_lock' => 'Periode ' . $period->year . ' berstatus Arsip (Read-Only) sehingga berkas tidak dapat dihapus.']);
        }

        $deletedName = $document->displayName();
        $oldPath = $document->file_path;

        DB::transaction(function () use ($document, $risk, $user, $deletedName): void {
            $document->delete();

            RiskHistory::create([
                'risk_id' => $risk->id,
                'risk_unit_id' => $risk->risk_unit_id,
                'actor_id' => $user->id,
                'actor_role' => 'unit',
                'action' => RiskHistory::ACTION_EVIDENCE_UPLOADED,
                'review_status' => $risk->review_status,
                'note' => 'Dokumen / tautan bukti "' . $deletedName . '" dihapus oleh unit.',
                'changed_fields' => [[
                    'field' => 'documents',
                    'label' => 'Dokumen / Tautan Bukti',
                    'before' => $deletedName,
                    'after' => '(Dihapus)',
                ]],
            ]);
        });

        if ($oldPath) {
            StoredEvidence::removeByPath($oldPath);
        }

        return redirect()->route('documents.index', ['period_year' => $period->year])
            ->with('ok', 'Dokumen/tautan "' . $deletedName . '" berhasil dihapus.');
    }

    public function destroyPrimary(Request $request, Risk $risk, string $kind): RedirectResponse
    {
        $user = $request->user();
        abort_unless(! $user->isAdmin() && $this->userOwnsRisk($user, $risk), 403);
        abort_unless(in_array($kind, ['file', 'url'], true), 404);

        $period = $risk->riskPeriod ?? RiskPeriod::current();
        if (! $period->isOpen()) {
            return redirect()->route('documents.index', ['period_year' => $period->year])
                ->withErrors(['period_lock' => 'Periode ' . $period->year . ' berstatus Arsip (Read-Only) sehingga berkas tidak dapat dihapus.']);
        }

        $oldPath = null;
        $deletedLabel = '';

        DB::transaction(function () use ($risk, $kind, $user, &$oldPath, &$deletedLabel): void {
            if ($kind === 'file') {
                $oldPath = $risk->evidence_path;
                $deletedLabel = $risk->evidence_original_name ?: ($oldPath ? basename($oldPath) : 'Berkas Utama');
                $risk->evidence_path = null;
                $risk->evidence_original_name = null;
            } else {
                $deletedLabel = (string) ($risk->evidence_url ?: 'Tautan Utama');
                $risk->evidence_url = null;
            }
            if (empty($risk->evidence_path) && empty($risk->evidence_url)) {
                $risk->evidence_label = null;
            }
            $risk->save();

            RiskHistory::create([
                'risk_id' => $risk->id,
                'risk_unit_id' => $risk->risk_unit_id,
                'actor_id' => $user->id,
                'actor_role' => 'unit',
                'action' => RiskHistory::ACTION_EVIDENCE_UPLOADED,
                'review_status' => $risk->review_status,
                'note' => 'Bukti utama "' . $deletedLabel . '" dihapus oleh unit.',
                'changed_fields' => [[
                    'field' => $kind === 'file' ? 'evidence_original_name' : 'evidence_url',
                    'label' => $kind === 'file' ? 'Berkas Bukti Utama' : 'Tautan Bukti Utama',
                    'before' => $deletedLabel,
                    'after' => '(Dihapus)',
                ]],
            ]);
        });

        if ($oldPath) {
            StoredEvidence::removeByPath($oldPath);
        }

        return redirect()->route('documents.index', ['period_year' => $period->year])
            ->with('ok', 'Bukti "' . $deletedLabel . '" pada ' . $risk->code . ' berhasil dihapus.');
    }

    public function destroyMitigation(Request $request, RiskMitigationAction $action, string $kind): RedirectResponse
    {
        $user = $request->user();
        $risk = $action->risk()->with('riskPeriod')->firstOrFail();
        abort_unless(! $user->isAdmin() && $this->userOwnsRisk($user, $risk), 403);
        abort_unless(in_array($kind, ['file', 'url'], true), 404);

        $period = $risk->riskPeriod ?? RiskPeriod::current();
        if (! $period->isOpen()) {
            return redirect()->route('documents.index', ['period_year' => $period->year])
                ->withErrors(['period_lock' => 'Periode ' . $period->year . ' berstatus Arsip (Read-Only) sehingga berkas tidak dapat dihapus.']);
        }

        $oldPath = null;
        $deletedLabel = '';

        DB::transaction(function () use ($action, $risk, $kind, $user, &$oldPath, &$deletedLabel): void {
            if ($kind === 'file') {
                $oldPath = $action->evidence_path;
                $deletedLabel = $action->evidence_original_name ?: ($oldPath ? basename($oldPath) : 'Berkas Butir Mitigasi');
                $action->evidence_path = null;
                $action->evidence_original_name = null;
            } else {
                $deletedLabel = (string) ($action->evidence_url ?: 'Tautan Butir Mitigasi');
                $action->evidence_url = null;
            }
            $action->save();

            RiskHistory::create([
                'risk_id' => $risk->id,
                'risk_unit_id' => $risk->risk_unit_id,
                'actor_id' => $user->id,
                'actor_role' => 'unit',
                'action' => RiskHistory::ACTION_EVIDENCE_UPLOADED,
                'review_status' => $risk->review_status,
                'note' => 'Bukti butir mitigasi #' . $action->sort_order . ' ("' . $deletedLabel . '") dihapus oleh unit.',
                'changed_fields' => [[
                    'field' => 'action_evidence_' . $action->sort_order,
                    'label' => 'Bukti Butir Mitigasi #' . $action->sort_order,
                    'before' => $deletedLabel,
                    'after' => '(Dihapus)',
                ]],
            ]);
        });

        if ($oldPath) {
            StoredEvidence::removeByPath($oldPath);
        }

        return redirect()->route('documents.index', ['period_year' => $period->year])
            ->with('ok', 'Bukti butir mitigasi #' . $action->sort_order . ' berhasil dihapus.');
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

    private function userOwnsRisk(User $user, Risk $risk): bool
    {
        if ($risk->user_id === $user->id) {
            return true;
        }

        return $user->risk_unit_id !== null && (int) $risk->risk_unit_id === (int) $user->risk_unit_id;
    }
}
