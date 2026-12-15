<?php

namespace Tests\Feature;

use App\Contracts\StrategicObjectiveProvider;
use App\Models\Risk;
use App\Models\RiskCategory;
use App\Models\RiskObjective;
use App\Models\RiskPeriod;
use App\Models\RiskUnit;
use App\Models\SystemNotification;
use App\Models\User;
use Database\Seeders\RiskMasterExcel2026Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProgressPresentationRevisionTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Administrator Sistem Risiko',
            'email' => 'admin-rev@itpln.test',
            'role' => User::ROLE_ADMIN,
            'risk_unit_id' => null,
            'must_change_password' => false,
        ]);
    }

    private function createUnitUser(string $unitCode): array
    {
        $unit = RiskUnit::where('code', $unitCode)->firstOrFail();
        $user = User::factory()->create([
            'name' => $unit->head_title . ' - ' . $unit->code,
            'email' => strtolower($unitCode) . '-rev@itpln.test',
            'role' => User::ROLE_UNIT,
            'risk_unit_id' => $unit->id,
            'must_change_password' => false,
        ]);

        return [$user, $unit];
    }

    private function basePayload(int $unitId, int $catId, RiskObjective $obj, array $overrides = []): array
    {
        return array_merge([
            'period_year' => 2026,
            'risk_unit_id' => $unitId,
            'risk_category_id' => $catId,
            'risk_objective_id' => $obj->id,
            'ss_code' => $obj->ss_code,
            'sk_code' => $obj->sk_code,
            'objective_code' => $obj->sk_code,
            'objective' => $obj->name,
            'kpi_indicator' => 'Indikator kinerja sasaran unit 2026',
            'work_program' => 'Program kerja RKA unit kerja 2026',
            'event' => 'Risiko Uji Presentasi Progres',
            'cause' => 'Ketidaksesuaian jadwal koordinasi unit',
            'source' => 'Internal',
            'impact_desc' => 'Target kinerja triwulanan tertunda',
            'owner' => 'Kepala PRP',
            'related_unit' => 'Internal Unit Sendiri',
            'raci_r' => 'Kepala Bagian BPSR',
            'raci_a' => 'Kepala PRP',
            'raci_c' => 'Unit Kerja Terkait / Admin',
            'raci_i' => 'Pimpinan Institusi / Rektorat',
            'li' => 4,
            'ii' => 4,
            'control_availability' => 'Ada (Formal)',
            'control_adequacy' => 'Memadai',
            'control_execution' => 80,
            'control' => 'SOP evaluasi bulanan dan triwulanan',
            'lr' => 3,
            'ir' => 3,
            'option' => 'Reducing',
            'mitigation_actions' => [['description' => 'Rapat evaluasi rutin bersama tim RKA']],
            'pic' => 'Kepala PRP',
            'start_date' => '2026-01-15',
            'due' => '2026-12-15',
            'monitoring_media' => 'Laporan Triwulan',
            'monitoring_frequency' => 'Triwulan',
            'status' => Risk::STATUS_NOT_STARTED,
            'lt' => 2,
            'it' => 2,
        ], $overrides);
    }

    public function test_tugas1_official_eight_ss_cascading_sk_unique_sk_enforcement_kpi_and_kr_definitions(): void
    {
        $this->seed(RiskMasterExcel2026Seeder::class);

        $provider = app(StrategicObjectiveProvider::class);
        $ssList = $provider->getStrategicObjectives();
        $this->assertCount(8, $ssList);
        $this->assertSame('SS-01 - Academic Excellence', $ssList['SS-01']['dropdown_label']);
        $this->assertSame('SS-08 - Integrated Smart & Green Campus', $ssList['SS-08']['dropdown_label']);

        // KR-01 s/d KR-10 tersinkron dengan Master Kriteria Severity (typo KR-02 baris 1 menjadi KR-01)
        $kr01 = RiskCategory::where('code', 'KR-01')->firstOrFail();
        $kr09 = RiskCategory::where('code', 'KR-09')->firstOrFail();
        $this->assertSame('Strategis & Perencanaan', $kr01->name);
        $this->assertNotEmpty($kr01->description);
        $this->assertSame('Operasional, Sarpras, K3 & Lingkungan', $kr09->name);

        [$prpUser, $prp] = $this->createUnitUser('PRP');
        $prpObjectives = $provider->getUnitObjectives($prp->id, RiskPeriod::current()->id);
        $this->assertCount(27, $prpObjectives);

        $prp01 = $prpObjectives->firstWhere('sk_code', 'PRP-01');
        $prp02 = $prpObjectives->firstWhere('sk_code', 'PRP-02');
        $this->assertNotNull($prp01);
        $this->assertNotNull($prp02);

        // 1. Simpan risiko pertama memakai PRP-01 dengan indikator teks bebas
        $this->actingAs($prpUser)
            ->post(route('risks.store'), $this->basePayload($prp->id, $kr01->id, $prp01, [
                'event' => 'Risiko Pertama PRP-01',
                'kpi_indicator' => 'Indikator khusus teks bebas PRP',
            ]))
            ->assertRedirect()
            ->assertSessionHas('ok');

        $risk1 = Risk::where('event', 'Risiko Pertama PRP-01')->firstOrFail();
        $this->assertSame('PRP-01', $risk1->sk_code);
        $this->assertSame('Indikator khusus teks bebas PRP', $risk1->kpi_indicator);

        // 2. Pada pengisian berikutnya, PRP-01 disembunyikan dari dropdown (hanya PRP-02 dst.)
        $registerHtml = (string) $this->actingAs($prpUser)->get(route('risks.index'))->assertOk()->getContent();
        preg_match('/<script type="application\/json" id="risk-wizard-config">([\s\S]*?)<\/script>/', $registerHtml, $m);
        $cfg = json_decode($m[1], true, 512, JSON_THROW_ON_ERROR);
        $availCodes = collect($cfg['objectivesCatalog'])->pluck('sk_code')->all();
        $this->assertNotContains('PRP-01', $availCodes);
        $this->assertContains('PRP-02', $availCodes);

        // Tabel Risk Register menonjolkan SS dan SK berdampingan
        $this->assertStringContainsString($risk1->ssDropdownLabel(), $registerHtml);
        $this->assertStringContainsString('PRP-01', $registerHtml);

        // 3. Backend menolak penggunaan ulang PRP-01 pada risiko kedua
        $this->actingAs($prpUser)
            ->post(route('risks.store'), $this->basePayload($prp->id, $kr01->id, $prp01, [
                'event' => 'Risiko Duplikat PRP-01 Harus Ditolak',
            ]))
            ->assertSessionHasErrors(['sk_code']);

        // 4. Edit risiko 1 sendiri tetap menampilkan & menerima PRP-01
        $editHtml = (string) $this->actingAs($prpUser)->get(route('risks.edit', $risk1))->assertOk()->getContent();
        preg_match('/<script type="application\/json" id="risk-wizard-config">([\s\S]*?)<\/script>/', $editHtml, $em);
        $editCfg = json_decode($em[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertContains('PRP-01', collect($editCfg['objectivesCatalog'])->pluck('sk_code')->all());

        $this->actingAs($prpUser)
            ->put(route('risks.update', $risk1), $this->basePayload($prp->id, $kr01->id, $prp01, [
                'event' => 'Risiko Pertama PRP-01 Diperbarui',
            ]))
            ->assertRedirect()
            ->assertSessionHas('ok');

        // 5. Hapus risiko 1 -> PRP-01 kembali tersedia
        $this->actingAs($prpUser)->delete(route('risks.destroy', $risk1))->assertRedirect();
        $this->assertFalse($provider->isSkCodeUsed($prp->id, RiskPeriod::current()->id, 'PRP-01'));
    }

    public function test_tugas2_matriks_raci_first_simplified_heading_dropdowns_and_edit_prefill(): void
    {
        $this->seed(RiskMasterExcel2026Seeder::class);
        [$bpsrUser, $bpsr] = $this->createUnitUser('BPSR');
        $kr01 = RiskCategory::where('code', 'KR-01')->firstOrFail();
        $obj = app(StrategicObjectiveProvider::class)->getUnitObjectives($bpsr->id, RiskPeriod::current()->id)->firstOrFail();

        $html = (string) $this->actingAs($bpsrUser)->get(route('risks.index'))->assertOk()->getContent();

        // RACI berada di posisi PALING AWAL sebelum SS/SK, judul bersih "Matriks RACI", tanpa nomor, tanda bintang, embel-embel & subjudul
        $posRaci = strpos($html, '>Matriks RACI</p>');
        $posSs = strpos($html, '3. Sasaran Strategis');
        $this->assertNotFalse($posRaci);
        $this->assertNotFalse($posSs);
        $this->assertLessThan($posSs, $posRaci);
        $this->assertStringNotContainsString('1. Matriks RACI', $html);
        $this->assertStringNotContainsString('Matriks RACI Program Kerja (Tanggung Jawab Pelaksana', $html);
        $this->assertStringNotContainsString('Tentukan peran Responsible, Accountable, Consulted, dan Informed untuk program kerja RKA ini.', $html);

        // Keempat field RACI adalah <select> dropdown
        libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        $xpath = new \DOMXPath($dom);
        foreach (['f_raci_r', 'f_raci_a', 'f_raci_c', 'f_raci_i'] as $id) {
            $node = $xpath->query("//*[@id='{$id}']")->item(0);
            $this->assertInstanceOf(\DOMElement::class, $node);
            $this->assertSame('select', strtolower($node->tagName));
        }

        // Nilai RACI lama (custom legacy text maupun unit dropdown) tetap terprefill utuh saat Edit
        $this->actingAs($bpsrUser)
            ->post(route('risks.store'), $this->basePayload($bpsr->id, $kr01->id, $obj, [
                'raci_r' => 'Tim Ad-Hoc Lama Legacy',
                'raci_a' => 'Bagian Perencanaan Strategis dan Risiko (BPSR - PRP)',
                'raci_c' => 'Satuan Pengawas Internal (SPI)',
                'raci_i' => 'Rektor ITPLN',
                'evidence_url' => 'https://drive.google.com/file/d/prefill-check/view',
            ]))
            ->assertRedirect();

        $saved = Risk::latest('id')->firstOrFail();
        $editHtml = (string) $this->actingAs($bpsrUser)->get(route('risks.edit', $saved))->assertOk()->getContent();
        $editDom = new \DOMDocument();
        $editDom->loadHTML('<?xml encoding="utf-8" ?>' . $editHtml);
        $editXpath = new \DOMXPath($editDom);
        $selectedVal = function (string $id) use ($editXpath): ?string {
            $n = $editXpath->query("//*[@id='{$id}']//option[@selected]")->item(0);

            return $n instanceof \DOMElement ? $n->getAttribute('value') : null;
        };

        $this->assertSame('Tim Ad-Hoc Lama Legacy', $selectedVal('f_raci_r'));
        $this->assertSame('Bagian Perencanaan Strategis dan Risiko (BPSR - PRP)', $selectedVal('f_raci_a'));
        $this->assertSame('Satuan Pengawas Internal (SPI)', $selectedVal('f_raci_c'));
        $this->assertSame('Rektor ITPLN', $selectedVal('f_raci_i'));
        $this->assertStringContainsString('https://drive.google.com/file/d/prefill-check/view', $editHtml);
    }

    public function test_tugas3_save_as_draft_hidden_from_admin_bulk_submit_lock_and_no_double_send(): void
    {
        $this->seed(RiskMasterExcel2026Seeder::class);
        $admin = $this->createAdmin();
        [$bpsrUser, $bpsr] = $this->createUnitUser('BPSR');
        $kr01 = RiskCategory::where('code', 'KR-01')->firstOrFail();
        $objs = app(StrategicObjectiveProvider::class)->getUnitObjectives($bpsr->id, RiskPeriod::current()->id)->take(2)->values();

        // Tombol submit formulir bertuliskan "Simpan"
        $this->actingAs($bpsrUser)->get(route('risks.index'))
            ->assertOk()
            ->assertSee('>Simpan<', false)
            ->assertSee('Kirim ke Admin')
            ->assertDontSee('Kirim Revisi ke Validasi Admin');

        // Simpan 2 risiko -> status Draf, BELUM terkirim ke Admin
        $this->actingAs($bpsrUser)->post(route('risks.store'), $this->basePayload($bpsr->id, $kr01->id, $objs[0], [
            'event' => 'Risiko Draf Satu Unit BPSR',
        ]))->assertRedirect();
        $this->actingAs($bpsrUser)->post(route('risks.store'), $this->basePayload($bpsr->id, $kr01->id, $objs[1], [
            'event' => 'Risiko Draf Dua Unit BPSR',
        ]))->assertRedirect();

        $draft1 = Risk::where('event', 'Risiko Draf Satu Unit BPSR')->firstOrFail();
        $draft2 = Risk::where('event', 'Risiko Draf Dua Unit BPSR')->firstOrFail();
        $this->assertSame(Risk::REVIEW_DRAFT, $draft1->review_status);
        $this->assertNull($draft1->submitted_at);
        $this->assertSame(0, SystemNotification::where('for_admin', true)->count());

        // Draf TIDAK muncul di Dashboard Admin, Risk Register Admin, maupun Document Admin
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Risiko Draf Satu Unit BPSR');
        $this->actingAs($admin)->get(route('risks.index'))
            ->assertOk()
            ->assertDontSee('Risiko Draf Satu Unit BPSR')
            ->assertDontSee('Risiko Draf Dua Unit BPSR');

        // Admin tidak boleh mereview risiko Draf secara langsung
        $this->actingAs($admin)->post(route('risks.review', $draft1), [
            'review_status' => Risk::REVIEW_APPROVED,
        ])->assertForbidden();

        // Pengiriman massal via "Kirim ke Admin"
        $this->actingAs($bpsrUser)
            ->post(route('risks.submit-to-admin'), ['period_year' => 2026])
            ->assertRedirect()
            ->assertSessionHas('ok');

        $this->assertSame(Risk::REVIEW_PENDING, $draft1->fresh()->review_status);
        $this->assertNotNull($draft1->fresh()->submitted_at);
        $this->assertSame(Risk::REVIEW_PENDING, $draft2->fresh()->review_status);
        $this->assertSame(1, SystemNotification::where('for_admin', true)->count());

        // Admin kini melihat keduanya
        $this->actingAs($admin)->get(route('risks.index'))
            ->assertOk()
            ->assertSee('Risiko Draf Satu Unit BPSR')
            ->assertSee('Risiko Draf Dua Unit BPSR');

        // Cegah pengiriman ganda bila tidak ada draf tersisa
        $this->actingAs($bpsrUser)
            ->post(route('risks.submit-to-admin'), ['period_year' => 2026])
            ->assertSessionHasErrors(['submit_admin']);

        // Setelah dikirim, risiko terkunci dari edit & hapus bebas oleh unit
        $this->actingAs($bpsrUser)->get(route('risks.edit', $draft1))
            ->assertRedirect()
            ->assertSessionHasErrors(['period_lock']);
        $this->actingAs($bpsrUser)->delete(route('risks.destroy', $draft1))
            ->assertForbidden();

        // Admin mengembalikan 1 risiko untuk revisi -> terbuka kembali bagi unit
        $this->actingAs($admin)->post(route('risks.review', $draft1), [
            'review_status' => Risk::REVIEW_REVISION,
            'review_note' => 'Lengkapi detail mitigasi.',
        ])->assertRedirect();

        $this->actingAs($bpsrUser)->get(route('risks.edit', $draft1))->assertOk();
        $this->actingAs($bpsrUser)->put(route('risks.update', $draft1), $this->basePayload($bpsr->id, $kr01->id, $objs[0], [
            'event' => 'Risiko Draf Satu Unit BPSR Revisi',
        ]))->assertRedirect();
        $this->assertSame(Risk::REVIEW_DRAFT, $draft1->fresh()->review_status);
        $this->assertSame('Lengkapi detail mitigasi.', $draft1->fresh()->last_admin_note);
    }

    public function test_tugas4_evidence_2mb_limit_external_url_and_legacy_file_preservation(): void
    {
        Storage::fake(config('filesystems.evidence_disk', 'public'));
        $this->seed(RiskMasterExcel2026Seeder::class);
        $admin = $this->createAdmin();
        [$bpsrUser, $bpsr] = $this->createUnitUser('BPSR');
        $kr01 = RiskCategory::where('code', 'KR-01')->firstOrFail();
        $obj = app(StrategicObjectiveProvider::class)->getUnitObjectives($bpsr->id, RiskPeriod::current()->id)->firstOrFail();

        // 1. Tolak file > 2 MB dengan pesan Indonesia jelas
        $oversizedPdf = UploadedFile::fake()->createWithContent('terlalu_besar.pdf', '%PDF-1.4' . str_repeat('A', 2150000));
        $this->actingAs($bpsrUser)
            ->post(route('risks.store'), $this->basePayload($bpsr->id, $kr01->id, $obj, [
                'evidence_file' => $oversizedPdf,
            ]))
            ->assertSessionHasErrors(['evidence_file']);

        // 2. Tolak URL tidak valid (bukan http/https)
        $this->actingAs($bpsrUser)
            ->post(route('risks.store'), $this->basePayload($bpsr->id, $kr01->id, $obj, [
                'evidence_url' => 'javascript:alert(1)',
            ]))
            ->assertSessionHasErrors(['evidence_url']);

        // 3. Terima file <= 2 MB + URL valid sekaligus; berkas lama tetap utuh
        $smallPdf = UploadedFile::fake()->createWithContent('bukti_valid_1mb.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF\n");
        $driveUrl = 'https://drive.google.com/file/d/abc12345/view';

        $this->actingAs($bpsrUser)
            ->post(route('risks.store'), $this->basePayload($bpsr->id, $kr01->id, $obj, [
                'event' => 'Risiko Bukti File Dan Link',
                'evidence_file' => $smallPdf,
                'evidence_url' => $driveUrl,
            ]))
            ->assertRedirect()
            ->assertSessionHas('ok');

        $risk = Risk::where('event', 'Risiko Bukti File Dan Link')->firstOrFail();
        $originalPath = $risk->evidence_path;
        $this->assertNotNull($originalPath);
        $this->assertSame($driveUrl, $risk->evidence_url);

        // Kirim ke Admin agar muncul juga di halaman Document Admin
        $this->actingAs($bpsrUser)->post(route('risks.submit-to-admin'), ['period_year' => 2026])->assertRedirect();

        // Perbarui link dari halaman Document -> file lama TIDAK hilang
        $newDriveUrl = 'https://drive.google.com/file/d/updated999/view';
        $this->actingAs($bpsrUser)
            ->post(route('risks.monitoring.update', $risk), [
                'source_page' => 'documents',
                'status' => Risk::STATUS_ON_GOING,
                'realization_pct' => 50,
                'evidence_url' => $newDriveUrl,
            ])
            ->assertRedirect(route('documents.index', ['period_year' => 2026]));

        $risk->refresh();
        $this->assertSame($originalPath, $risk->evidence_path);
        $this->assertSame($newDriveUrl, $risk->evidence_url);

        // Tampil di Document (Unit & Admin) dengan tautan buka tab baru
        foreach ([$bpsrUser, $admin] as $actor) {
            $this->actingAs($actor)->get(route('documents.index'))
                ->assertOk()
                ->assertSee('bukti_valid_1mb.pdf')
                ->assertSee($newDriveUrl)
                ->assertSee('Buka Tautan')
                ->assertSee('target="_blank" rel="noopener noreferrer"', false);
        }

        // Keterangan 2 MB muncul di Wizard & Document (tidak ada lagi "5 MB")
        $this->actingAs($bpsrUser)->get(route('risks.index'))
            ->assertOk()
            ->assertSee('Ukuran maksimal 2 MB')
            ->assertDontSee('Ukuran maksimal 5 MB');
        $this->actingAs($bpsrUser)->get(route('documents.index'))
            ->assertOk()
            ->assertSee('Maks. 2 MB')
            ->assertDontSee('Maks. 5 MB');
    }

    public function test_tugas5_and_6_sidebar_cleanup_user_sasaran_readonly_and_wizard_scroll_hooks(): void
    {
        $this->seed(RiskMasterExcel2026Seeder::class);
        $admin = $this->createAdmin();
        [$bpsrUser] = $this->createUnitUser('BPSR');

        $objCountBefore = RiskObjective::count();

        // Sidebar Admin: Kategori Risiko ada; Category, Sasaran master, Pusat Notifikasi tidak ada
        $adminDash = (string) $this->actingAs($admin)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('<span>Kategori Risiko</span>', $adminDash);
        $this->assertStringNotContainsString('<span>Category</span>', $adminDash);
        $this->assertStringNotContainsString('<span>Sasaran</span>', $adminDash);
        $this->assertStringNotContainsString('Pusat Notifikasi', $adminDash);

        // Tab objectives di Admin Governance dialihkan aman & data risk_objectives tidak terhapus
        $this->actingAs($admin)
            ->get(route('admin.governance.index', ['tab' => 'objectives']))
            ->assertRedirect(route('admin.governance.index', ['tab' => 'categories']));
        $this->assertSame($objCountBefore, RiskObjective::count());

        // Sidebar User: ada Sasaran (read-only), tidak ada Pusat Notifikasi
        $unitDash = (string) $this->actingAs($bpsrUser)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('<span>Sasaran</span>', $unitDash);
        $this->assertStringNotContainsString('Pusat Notifikasi', $unitDash);

        // Halaman /sasaran (read-only) menampilkan 8 SS dan daftar SK unit BPSR
        $this->actingAs($bpsrUser)
            ->get(route('objectives.index'))
            ->assertOk()
            ->assertSee('8 Sasaran Strategis (SS-01 s/d SS-08)')
            ->assertSee('Academic Excellence')
            ->assertSee('BPSR-01')
            ->assertSee('Tersedia');

        // Tugas 6: Form wizard membawa scroll-mt-20 untuk scroll ke atas yang rapi
        $this->actingAs($bpsrUser)
            ->get(route('risks.index'))
            ->assertOk()
            ->assertSee('scroll-mt-20', false);
    }
}
