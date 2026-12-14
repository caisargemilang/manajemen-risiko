<?php

namespace Tests\Feature;

use App\Models\AdminActivityLog;
use App\Models\Risk;
use App\Models\RiskCategory;
use App\Models\RiskDocument;
use App\Models\RiskObjective;
use App\Models\RiskPeriod;
use App\Models\RiskUnit;
use App\Models\User;
use Database\Seeders\RiskMasterExcel2026Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BatchElevenRevisionTest extends TestCase
{
    use RefreshDatabase;

    private function createUnitRisk(User $unitUser, RiskUnit $unit): Risk
    {
        $period = RiskPeriod::current();
        $category = RiskCategory::query()->firstOrFail();
        $objective = RiskObjective::where('risk_unit_id', $unit->id)
            ->where('is_active', true)
            ->first();

        return Risk::create([
            'user_id' => $unitUser->id,
            'risk_unit_id' => $unit->id,
            'risk_period_id' => $period->id,
            'risk_category_id' => $category->id,
            'risk_objective_id' => $objective?->id,
            'code' => '2026-' . $category->code . '-' . $unit->code . '-01',
            'category' => $category->sort_order ?: 1,
            'ss_code' => $objective?->ss_code ?: 'SS-06',
            'sk_code' => $objective?->sk_code ?: ($unit->code . '-01'),
            'objective_code' => $objective?->sk_code ?: ($unit->code . '-01'),
            'objective' => $objective?->name ?: 'Sasaran Kinerja Unit',
            'kpi_indicator' => 'Capaian indikator kinerja unit',
            'work_program' => 'Program Kerja RKA Unit 2026',
            'owner' => 'Kepala ' . $unit->code,
            'related_unit' => 'Internal Unit Sendiri',
            'raci_r' => $unit->name,
            'raci_a' => 'Kepala ' . $unit->code,
            'raci_c' => 'Unit Kerja Terkait / Admin',
            'raci_i' => 'Pimpinan Institusi / Rektorat',
            'event' => 'Risiko Uji Batch 11 Multi Dokumen',
            'cause' => 'Ketidaksesuaian arsip bukti',
            'impact_desc' => 'Temuan audit internal',
            'source' => 'Internal',
            'control' => 'Review berkala dokumen oleh kepala unit',
            'li' => 3,
            'ii' => 3,
            'lr' => 2,
            'ir' => 2,
            'lt' => 1,
            'it' => 2,
            'option' => 'Reducing',
            'action' => 'Menyusun arsip bukti mitigasi terstruktur',
            'pic' => 'Kepala ' . $unit->code,
            'due' => '2026-12-15',
            'start_date' => '2026-01-15',
            'monitoring_media' => 'Rapat Evaluasi Triwulan',
            'monitoring_frequency' => 'Triwulan',
            'status' => Risk::STATUS_ON_GOING,
            'review_status' => Risk::REVIEW_DRAFT,
        ]);
    }

    public function test_poin10_documents_support_multiple_files_links_per_risk_and_delete(): void
    {
        Storage::fake('public');
        $this->seed(RiskMasterExcel2026Seeder::class);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $prp = RiskUnit::where('code', 'PRP')->firstOrFail();
        $fket = RiskUnit::where('code', 'FKET')->firstOrFail();
        $prpUser = User::factory()->create(['role' => User::ROLE_UNIT, 'risk_unit_id' => $prp->id]);
        $fketUser = User::factory()->create(['role' => User::ROLE_UNIT, 'risk_unit_id' => $fket->id]);

        $risk = $this->createUnitRisk($prpUser, $prp);

        // 1. Unggah berkas pertama -> tersimpan sebagai Berkas Utama
        $file1 = UploadedFile::fake()->create('bukti-pertama.pdf', 120, 'application/pdf');
        $this->actingAs($prpUser)
            ->post(route('documents.store'), [
                'risk_id' => $risk->id,
                'evidence_file' => $file1,
            ])
            ->assertRedirect(route('documents.index', ['period_year' => 2026]));

        $risk->refresh();
        $this->assertSame('bukti-pertama.pdf', $risk->evidence_original_name);
        $this->assertNotNull($risk->evidence_path);

        // 2. Unggah berkas kedua ke risiko yang SAMA -> tidak menimpa berkas pertama, menjadi baris kedua (RiskDocument)
        $file2 = UploadedFile::fake()->create('bukti-kedua.pdf', 180, 'application/pdf');
        $this->actingAs($prpUser)
            ->post(route('documents.store'), [
                'risk_id' => $risk->id,
                'label' => 'Notulen Rapat TW-1',
                'evidence_file' => $file2,
            ])
            ->assertRedirect(route('documents.index', ['period_year' => 2026]));

        // 3. Tambahkan tautan eksternal pada risiko yang sama
        $this->actingAs($prpUser)
            ->post(route('documents.store'), [
                'risk_id' => $risk->id,
                'label' => 'Folder Drive Audit',
                'evidence_url' => 'https://drive.google.com/file/d/b11-evidence/view',
            ])
            ->assertRedirect(route('documents.index', ['period_year' => 2026]));

        $risk->refresh();
        $this->assertSame('bukti-pertama.pdf', $risk->evidence_original_name);
        $this->assertCount(2, $risk->documents);

        // 4. Batas 2 MB tetap ditegakkan pada endpoint Document
        $oversize = UploadedFile::fake()->create('terlalu-besar.pdf', 2600, 'application/pdf');
        $this->actingAs($prpUser)
            ->post(route('documents.store'), [
                'risk_id' => $risk->id,
                'evidence_file' => $oversize,
            ])
            ->assertSessionHasErrors('evidence_file');

        // 5. Halaman Document menampilkan ketiga item (berkas #1, berkas #2, dan tautan eksternal) + tombol Hapus
        $this->actingAs($prpUser)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertSee('bukti-pertama.pdf')
            ->assertSee('bukti-kedua.pdf')
            ->assertSee('Notulen Rapat TW-1')
            ->assertSee('https://drive.google.com/file/d/b11-evidence/view')
            ->assertSee('3 Item')
            ->assertSee('Hapus');

        // 6. Isolasi akses download: unit lain & Admin pada risiko Draf ditolak (403); pemilik diizinkan (200)
        $extraFileDoc = RiskDocument::where('risk_id', $risk->id)->whereNotNull('file_path')->firstOrFail();
        $this->actingAs($fketUser)->get(route('documents.download', $extraFileDoc))->assertForbidden();
        $this->actingAs($admin)->get(route('documents.download', $extraFileDoc))->assertForbidden();
        $this->actingAs($prpUser)->get(route('documents.download', $extraFileDoc))->assertOk();

        // 7. Admin tidak boleh menghapus berkas unit; unit pemilik boleh menghapus berkas tambahan & utama tanpa menghapus risiko
        $this->actingAs($admin)->delete(route('documents.items.destroy', $extraFileDoc))->assertForbidden();

        $this->actingAs($prpUser)
            ->delete(route('documents.items.destroy', $extraFileDoc))
            ->assertRedirect(route('documents.index', ['period_year' => 2026]));
        $this->assertDatabaseMissing('risk_documents', ['id' => $extraFileDoc->id]);

        $this->actingAs($prpUser)
            ->delete(route('documents.primary.destroy', ['risk' => $risk, 'kind' => 'file']))
            ->assertRedirect(route('documents.index', ['period_year' => 2026]));

        $risk->refresh();
        $this->assertNull($risk->evidence_path);
        $this->assertNull($risk->evidence_original_name);
        $this->assertDatabaseHas('risks', ['id' => $risk->id]);
        $this->assertCount(1, $risk->documents);
    }

    public function test_poin11_protected_period_delete_blocks_non_empty_or_default_and_deletes_empty_2027(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $prp = RiskUnit::where('code', 'PRP')->firstOrFail();
        $prpUser = User::factory()->create(['role' => User::ROLE_UNIT, 'risk_unit_id' => $prp->id]);

        $period2026 = RiskPeriod::where('year', 2026)->firstOrFail();
        $period2027 = RiskPeriod::create([
            'year' => 2027,
            'name' => 'Periode Tahun Anggaran 2027',
            'status' => RiskPeriod::STATUS_OPEN,
            'active_phase' => RiskPeriod::PHASE_PLANNING,
            'active_quarter' => 1,
            'is_active' => false,
        ]);

        // Unit biasa dilarang menghapus periode
        $this->actingAs($prpUser)
            ->delete(route('admin.governance.periods.destroy', $period2027))
            ->assertForbidden();

        // Periode default aktif (2026) terproteksi tidak boleh dihapus
        $this->actingAs($admin)
            ->delete(route('admin.governance.periods.destroy', $period2026))
            ->assertSessionHasErrors('period_delete');
        $this->assertDatabaseHas('risk_periods', ['id' => $period2026->id]);

        // Periode non-default yang masih memiliki risiko juga terproteksi
        $period2028 = RiskPeriod::create([
            'year' => 2028,
            'name' => 'Periode Tahun Anggaran 2028',
            'status' => RiskPeriod::STATUS_OPEN,
            'active_phase' => RiskPeriod::PHASE_PLANNING,
            'active_quarter' => 1,
            'is_active' => false,
        ]);
        $cat = RiskCategory::query()->firstOrFail();
        Risk::create([
            'user_id' => $prpUser->id,
            'risk_unit_id' => $prp->id,
            'risk_period_id' => $period2028->id,
            'risk_category_id' => $cat->id,
            'code' => '2028-KR-01-PRP-01',
            'category' => 1,
            'ss_code' => 'SS-06',
            'sk_code' => 'PRP-01',
            'objective' => 'Sasaran 2028',
            'owner' => 'Kepala PRP',
            'event' => 'Risiko Pengunci Periode 2028',
            'cause' => 'Penyebab',
            'source' => 'Internal',
            'control' => 'Kontrol',
            'li' => 2, 'ii' => 2, 'lr' => 2, 'ir' => 2, 'lt' => 1, 'it' => 1,
            'option' => 'Reducing',
            'review_status' => Risk::REVIEW_DRAFT,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.governance.periods.destroy', $period2028))
            ->assertSessionHasErrors('period_delete');
        $this->assertDatabaseHas('risk_periods', ['id' => $period2028->id]);

        // Halaman governance menampilkan tombol Hapus Periode untuk 2027 kosong
        $this->actingAs($admin)
            ->get(route('admin.governance.index', ['tab' => 'periods']))
            ->assertOk()
            ->assertSee('Hapus Periode')
            ->assertSee('2027');

        // Periode 2027 kosong & bukan default berhasil dihapus permanen + tercatat di Audit Trail
        $this->actingAs($admin)
            ->delete(route('admin.governance.periods.destroy', $period2027))
            ->assertRedirect(route('admin.governance.index', ['tab' => 'periods']))
            ->assertSessionHas('ok');

        $this->assertDatabaseMissing('risk_periods', ['id' => $period2027->id]);
        $this->assertDatabaseHas('admin_activity_logs', [
            'action' => 'period_deleted',
            'entity_code' => '2027',
        ]);
        $log = AdminActivityLog::where('action', 'period_deleted')->firstOrFail();
        $this->assertSame('Periode Kosong Dihapus Permanen', $log->actionLabel());
    }

    public function test_poin12_dashboard_shows_last_updated_and_freshness_updates_on_period_toggle(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $period2026 = RiskPeriod::where('year', 2026)->firstOrFail();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Terakhir diperbarui:')
            ->assertSee('Segarkan Data');

        $res1 = $this->actingAs($admin)
            ->getJson(route('dashboard.freshness', ['period_year' => 2026]))
            ->assertOk()
            ->assertJsonStructure(['authenticated', 'signature', 'total_risks', 'period_year', 'checked_at']);
        $this->assertStringContainsString('WIB', (string) $res1->json('checked_at'));
        $sig1 = (string) $res1->json('signature');

        // Mengubah status periode (open -> closed) harus mengubah signature freshness
        $period2026->update(['status' => RiskPeriod::STATUS_CLOSED]);

        $res2 = $this->actingAs($admin)
            ->getJson(route('dashboard.freshness', ['period_year' => 2026]))
            ->assertOk();
        $this->assertNotSame($sig1, (string) $res2->json('signature'));
    }

    public function test_poin13_csrf_token_endpoint_returns_live_session_token_with_no_cache(): void
    {
        $guestRes = $this->getJson(route('csrf.token'))
            ->assertOk()
            ->assertJsonStructure(['token', 'refreshed_at']);

        $this->assertNotEmpty($guestRes->json('token'));
        $this->assertStringContainsString('no-store', strtolower((string) $guestRes->headers->get('Cache-Control')));

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $authRes = $this->actingAs($admin)
            ->getJson(route('csrf.token'))
            ->assertOk();

        $this->assertNotEmpty($authRes->json('token'));
        $this->assertStringContainsString('WIB', (string) $authRes->json('refreshed_at'));
    }
}
