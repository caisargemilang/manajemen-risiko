<?php

namespace Tests\Feature;

use App\Models\Risk;
use App\Models\RiskCategory;
use App\Models\RiskHistory;
use App\Models\RiskObjective;
use App\Models\RiskPeriod;
use App\Models\RiskUnit;
use App\Models\SystemNotification;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class ComprehensiveRevisionAGTest extends TestCase
{
    use RefreshDatabase;

    public function test_section_a_notifications_behavior_privacy_broadcast_and_no_passive_monitoring_spam(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $bpsr = RiskUnit::where('code', 'BPSR')->firstOrFail();
        $ften = RiskUnit::where('code', 'FTEN')->firstOrFail();
        $userBpsr = User::factory()->create(['name' => 'Kepala Bagian BPSR', 'risk_unit_id' => $bpsr->id]);
        $userFten = User::factory()->create(['name' => 'Dekan FTEN', 'risk_unit_id' => $ften->id]);
        $cat = RiskCategory::query()->firstOrFail();

        // A.2: Unit menyimpan draf lalu menekan Kirim ke Admin -> notifikasi HANYA masuk ke Admin (requires_action = true)
        $this->actingAs($userBpsr)->post(route('risks.store'), $this->validPayload($bpsr->id, $cat->id, [
            'event' => 'Risiko Pengajuan BPSR',
        ]))->assertRedirect();

        $risk = Risk::where('event', 'Risiko Pengajuan BPSR')->firstOrFail();
        $this->assertSame(Risk::REVIEW_DRAFT, $risk->review_status);
        $this->assertSame(0, $this->actingAs($admin)->getJson(route('notifications.poll'))->json('unread_count'));

        $this->actingAs($userBpsr)->post(route('risks.submit-to-admin'), ['period_year' => 2026])->assertRedirect();
        $this->assertSame(1, $this->actingAs($admin)->getJson(route('notifications.poll'))->json('unread_count'));
        $this->assertSame(0, $this->actingAs($userBpsr)->getJson(route('notifications.poll'))->json('unread_count'));

        // A.1.1: Notifikasi aksi (Admin) TIDAK hilang hanya karena diklik/dibaca; baru hilang setelah aksi Validasi Admin dieksekusi
        $adminNotif = SystemNotification::where('for_admin', true)->where('risk_id', $risk->id)->firstOrFail();
        $this->assertTrue($adminNotif->requires_action);
        $this->actingAs($admin)->postJson(route('notifications.read', $adminNotif))->assertOk();
        $this->assertSame(1, $this->actingAs($admin)->getJson(route('notifications.poll'))->json('unread_count'));

        // Admin mengeksekusi Validasi Admin (Perlu Revisi) -> notifikasi Admin otomatis hilang, notifikasi privat masuk HANYA ke BPSR
        $this->actingAs($admin)->post(route('risks.review', $risk), [
            'review_status' => Risk::REVIEW_REVISION,
            'review_note' => 'Dokumen bukti RKA belum sesuai dan skor perlu diperbaiki.',
        ])->assertRedirect();

        $this->assertSame(0, $this->actingAs($admin)->getJson(route('notifications.poll'))->json('unread_count'));
        $this->assertSame(1, $this->actingAs($userBpsr)->getJson(route('notifications.poll'))->json('unread_count'));
        $this->assertSame(0, $this->actingAs($userFten)->getJson(route('notifications.poll'))->json('unread_count'));

        // A.1.2 & A.3: Admin kirim Broadcast Global -> masuk ke semua unit, dan langsung hilang begitu dibaca/diklik
        $this->actingAs($admin)->post(route('notifications.direct-notice'), [
            'notice_scope' => 'global',
            'title' => 'Pengumuman Global Evaluasi 2026',
            'message' => 'Harap seluruh unit menuntaskan pengisian sebelum tenggat.',
        ])->assertRedirect();

        $this->assertSame(2, $this->actingAs($userBpsr)->getJson(route('notifications.poll'))->json('unread_count'));
        $this->assertSame(1, $this->actingAs($userFten)->getJson(route('notifications.poll'))->json('unread_count'));

        $ftenBroadcast = SystemNotification::where('recipient_risk_unit_id', $ften->id)->where('is_broadcast', true)->firstOrFail();
        $this->assertFalse($ftenBroadcast->requires_action);
        $this->actingAs($userFten)->postJson(route('notifications.read', $ftenBroadcast))->assertOk();
        $this->assertSame(0, $this->actingAs($userFten)->getJson(route('notifications.poll'))->json('unread_count'));

        // A.4: Pembaruan monitoring pasif TIDAK membuat notifikasi baru pada lonceng Admin maupun Unit
        $countBeforeMon = SystemNotification::count();
        $this->actingAs($userBpsr)->post(route('risks.monitoring.update', $risk), [
            'status' => Risk::STATUS_ON_GOING,
            'realization_pct' => 50,
            'monitoring_note' => 'Progres rutin triwulan I.',
        ])->assertRedirect();
        $this->assertSame($countBeforeMon, SystemNotification::count());
    }

    public function test_section_b_admin_naming_2026_org_seeder_and_admin_forbidden_to_fill_risks(): void
    {
        // Buat akun legacy kr01 untuk memastikan seeder menghapus akun lama
        User::factory()->create(['email' => 'kr01@itpln.test', 'name' => 'Legacy KR01']);

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseMissing('users', ['email' => 'kr01@itpln.test']);
        $this->assertDatabaseHas('users', ['email' => 'admin@itpln.test', 'role' => User::ROLE_ADMIN]);
        $this->assertDatabaseHas('users', ['email' => 'bpsr@itpln.test', 'role' => User::ROLE_UNIT]);
        $this->assertDatabaseHas('users', ['email' => 'bpk@itpln.test', 'role' => User::ROLE_UNIT]);
        $this->assertDatabaseHas('users', ['email' => 'bpi@itpln.test', 'role' => User::ROLE_UNIT]);
        $this->assertDatabaseHas('users', ['email' => 'rektorat@itpln.test', 'role' => User::ROLE_UNIT]);
        $this->assertDatabaseHas('users', ['email' => 'vokasi@itpln.test', 'role' => User::ROLE_UNIT]);
        $this->assertDatabaseHas('users', ['email' => 'pasca@itpln.test', 'role' => User::ROLE_UNIT]);

        $admin = User::where('email', 'admin@itpln.test')->firstOrFail();
        $admin->update(['must_change_password' => false]);
        $bpsrUser = User::where('email', 'bpsr@itpln.test')->firstOrFail();

        // B.1: Tidak ada lagi istilah "Validasi PRP" atau "Reviewer PRP" pada halaman utama
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Validasi Admin')
            ->assertDontSee('Validasi PRP')
            ->assertDontSee('Reviewer PRP');

        $this->actingAs($admin)->get(route('risks.index'))
            ->assertOk()
            ->assertSee('Validasi Admin')
            ->assertDontSee('Validasi PRP')
            ->assertDontSee('Acknowledge PRP');

        // B.3: Admin dilarang mengisi atau memodifikasi data risiko unit kerja
        $cat = RiskCategory::query()->firstOrFail();
        $this->actingAs($admin)->post(route('risks.store'), $this->validPayload($bpsrUser->risk_unit_id, $cat->id))
            ->assertForbidden();
    }

    public function test_section_c_permanent_admin_correction_notes_audit_trail_filter_and_precision_diff(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $bpsr = RiskUnit::where('code', 'BPSR')->firstOrFail();
        $ften = RiskUnit::where('code', 'FTEN')->firstOrFail();
        $userBpsr = User::factory()->create(['risk_unit_id' => $bpsr->id]);
        $userFten = User::factory()->create(['risk_unit_id' => $ften->id]);
        $cat = RiskCategory::query()->firstOrFail();

        $this->actingAs($userBpsr)->post(route('risks.store'), $this->validPayload($bpsr->id, $cat->id, [
            'event' => 'Keterlambatan pelaporan RKA BPSR',
            'li' => 4, 'ii' => 4, 'lr' => 3, 'ir' => 3, 'lt' => 2, 'it' => 2,
        ]))->assertRedirect();
        $this->actingAs($userBpsr)->post(route('risks.submit-to-admin'), ['period_year' => 2026])->assertRedirect();

        $this->actingAs($userFten)->post(route('risks.store'), $this->validPayload($ften->id, $cat->id, [
            'event' => 'Risiko praktikum FTEN',
        ]))->assertRedirect();
        $this->actingAs($userFten)->post(route('risks.submit-to-admin'), ['period_year' => 2026])->assertRedirect();

        $riskBpsr = Risk::where('event', 'Keterlambatan pelaporan RKA BPSR')->firstOrFail();

        // Admin mengembalikan form dengan catatan koreksi permanen
        $note = 'Angka Likelihood Residual salah dan mohon perbaiki uraian Program Kerja RKA.';
        $this->actingAs($admin)->post(route('risks.review', $riskBpsr), [
            'review_status' => Risk::REVIEW_REVISION,
            'review_note' => $note,
        ])->assertRedirect();

        // Unit menyimpan perubahan lalu menekan Kirim ke Admin -> catatan koreksi lama tetap tersimpan permanen di last_admin_note & RiskHistory mencatat diff presisi
        $this->actingAs($userBpsr)->put(route('risks.update', $riskBpsr), $this->validPayload($bpsr->id, $cat->id, [
            'event' => 'Keterlambatan pelaporan RKA BPSR',
            'work_program' => 'Sinkronisasi RKA & Laporan Triwulan 2026 (Revisi)',
            'li' => 4, 'ii' => 4, 'lr' => 2, 'ir' => 3, 'lt' => 2, 'it' => 2,
        ]))->assertRedirect();
        $this->actingAs($userBpsr)->post(route('risks.submit-to-admin'), ['period_year' => 2026])->assertRedirect();

        $riskBpsr->refresh();
        $this->assertSame($note, $riskBpsr->last_admin_note);

        $diffLog = RiskHistory::where('risk_id', $riskBpsr->id)
            ->where('action', RiskHistory::ACTION_DRAFT_SAVED)
            ->latest('id')
            ->firstOrFail();

        $changedKeys = collect($diffLog->changed_fields)->pluck('field')->all();
        $this->assertContains('work_program', $changedKeys);
        $this->assertContains('lr', $changedKeys);

        // C.2: Audit Trail Admin memiliki filter berdasarkan Unit Kerja
        $this->actingAs($admin)
            ->get(route('admin.audit-trail.index', ['risk_unit_id' => $bpsr->id]))
            ->assertOk()
            ->assertSee($note)
            ->assertSee('Sinkronisasi RKA &amp; Laporan Triwulan 2026 (Revisi)', false)
            ->assertDontSee('Risiko praktikum FTEN');
    }

    public function test_sections_d_e_f_ss_sk_raci_five_treatments_evidence_documents_buku_unit_and_ui_fixes(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $bpsr = RiskUnit::where('code', 'BPSR')->firstOrFail();
        $ften = RiskUnit::where('code', 'FTEN')->firstOrFail();
        $userBpsr = User::factory()->create(['name' => 'Kepala Bagian BPSR', 'risk_unit_id' => $bpsr->id]);
        $userFten = User::factory()->create(['name' => 'Dekan FTEN', 'risk_unit_id' => $ften->id]);
        $cat = RiskCategory::query()->firstOrFail();

        // D.2 & D.3: Master SS-01..SS-08 tanpa kata ITPLN dan SK berjenjang
        $this->assertDatabaseHas('risk_objectives', ['ss_code' => 'SS-01', 'sk_code' => 'SS01-SK01', 'is_active' => true]);
        $this->assertDatabaseHas('risk_objectives', ['ss_code' => 'SS-08', 'sk_code' => 'SS08-SK02', 'is_active' => true]);
        $this->assertSame(0, RiskObjective::where('is_active', true)->where('code', 'like', '%ITPLN%')->count());

        // D.4..D.9 & E.1..E.2: Input 2C & 2D (RKA), RACI, 5 strategi (Sharing), Media & Frekuensi Pemantauan, Upload Evidence Choose File
        $evidenceFile = UploadedFile::fake()->createWithContent('berita-acara-rka-2026.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF\n");
        $this->actingAs($userBpsr)->post(route('risks.store'), $this->validPayload($bpsr->id, $cat->id, [
            'ss_code' => 'SS-04',
            'sk_code' => 'SS04-SK02',
            'kpi_indicator' => 'Persentase kepatuhan laporan risiko triwulanan 100%',
            'work_program' => 'Penyusunan & Evaluasi RKA Risiko Institusi 2026',
            'owner' => 'Kepala Bagian BPSR',
            'raci_r' => 'Kepala Subbagian Manajemen Risiko',
            'raci_a' => 'Kepala Bagian BPSR',
            'raci_c' => 'Bagian Pengendalian Kinerja (BPK)',
            'raci_i' => 'Rektorat & Admin',
            'option' => 'Sharing',
            'monitoring_media' => 'Dashboard Sistem & Rapat Evaluasi Triwulan',
            'monitoring_frequency' => 'Triwulan',
            'evidence_file' => $evidenceFile,
        ]))->assertRedirect();

        $risk = Risk::where('sk_code', 'SS04-SK02')->firstOrFail();
        $this->assertSame('SS-04', $risk->ss_code);
        $this->assertSame('Sharing', $risk->option);
        $this->assertSame('Kepala Bagian BPSR', $risk->raci_a);
        $this->assertSame('Triwulan', $risk->monitoring_frequency);
        $this->assertSame('berita-acara-rka-2026.pdf', $risk->evidence_original_name);
        Storage::disk('public')->assertExists($risk->evidence_path);

        // Kirim ke Admin agar dokumen dan risiko dapat diunduh Admin
        $this->actingAs($userBpsr)->post(route('risks.submit-to-admin'), ['period_year' => 2026])->assertRedirect();

        // E.2: Preview (?view=1) & Download oleh pemilik + Admin berhasil, unit lain 403, muncul di menu Document, Excel, dan PDF
        $this->actingAs($userBpsr)->get(route('risks.evidence.download', ['risk' => $risk, 'view' => 1]))->assertOk();
        $this->actingAs($admin)->get(route('risks.evidence.download', ['risk' => $risk]))->assertOk();
        $this->actingAs($userFten)->get(route('risks.evidence.download', ['risk' => $risk]))->assertForbidden();

        $this->actingAs($userBpsr)->get(route('documents.index'))
            ->assertOk()
            ->assertSee('berita-acara-rka-2026.pdf');
        $this->actingAs($userFten)->get(route('documents.index'))
            ->assertOk()
            ->assertDontSee('berita-acara-rka-2026.pdf');

        // Cek Excel & PDF memuat evidence + SS/SK + Validasi Admin
        $this->actingAs($userBpsr)->get(route('risks.pdf'))
            ->assertOk()
            ->assertSee('berita-acara-rka-2026.pdf')
            ->assertSee('SS04-SK02')
            ->assertSee('Validasi Admin');

        $xlsxResp = $this->actingAs($userBpsr)->get(route('risks.export.excel'))->assertOk();
        $tmp = tempnam(sys_get_temp_dir(), 'ag_xlsx_');
        file_put_contents($tmp, $xlsxResp->getContent());
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($tmp) === true);
        $sheet1 = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $sheet2 = (string) $zip->getFromName('xl/worksheets/sheet2.xml');
        $zip->close();
        @unlink($tmp);
        $this->assertStringContainsString('berita-acara-rka-2026.pdf', $sheet1);
        $this->assertStringContainsString('Status Validasi Admin', $sheet1);
        $this->assertStringContainsString('Status Validasi Admin', $sheet2);
        $this->assertStringNotContainsString('Status Validasi PRP', $sheet2);

        // F.1, F.2, F.3, F.4:
        // - Buku Unit (tidak ada "Buku Besar")
        // - Tidak ada kolom redundan "Status Aktual" pada Gantt
        // - Menu Navbar bersih: Dashboard, Risk Register, Category, Sasaran, Unit Kerja, Posts, Document
        // - Tombol "+ Tambah Risk Baru" di tabel utama Risk Register
        // - Footer TIDAK memiliki link "Buka Risk Register"
        // - Dashboard Watchlist memiliki ekspansi in-place "showAllWatchlist"
        $unitRegister = $this->actingAs($userBpsr)->get(route('risks.index'))->assertOk();
        $unitRegister
            ->assertSee('Buku Unit Risiko')
            ->assertSee('+ Tambah Risk Baru')
            ->assertSee('Program kerja disesuaikan dengan RKA')
            ->assertDontSee('Buku Besar')
            ->assertDontSee('Buka Risk Register')
            ->assertDontSee('Status Aktual');

        $adminNavbar = $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $adminNavbar
            ->assertSee('Dashboard')
            ->assertSee('Risk Register')
            ->assertSee('Kategori Risiko')
            ->assertSee('Unit Kerja')
            ->assertSee('Posts')
            ->assertSee('Document')
            ->assertSee('showAllWatchlist', false)
            ->assertDontSee('Pusat Notifikasi')
            ->assertDontSee('Buku Besar')
            ->assertDontSee('Buka Risk Register');

        $this->actingAs($userBpsr)->get(route('posts.index'))->assertOk()->assertSee('Posts &amp; Pengumuman Resmi', false);
    }

    private function validPayload(int $unitId, int $catId, array $overrides = []): array
    {
        return array_merge([
            'risk_unit_id' => $unitId,
            'risk_category_id' => $catId,
            'ss_code' => 'SS-01',
            'sk_code' => 'SS01-SK01',
            'kpi_indicator' => 'Indikator kinerja unit tahun 2026',
            'work_program' => 'Program kerja RKA unit kerja tahun 2026',
            'event' => 'Peristiwa risiko operasional unit',
            'cause' => 'Keterlambatan sinkronisasi jadwal kegiatan',
            'source' => 'Internal',
            'impact_desc' => 'Target kinerja triwulanan meleset',
            'owner' => 'Kepala Bagian BPSR',
            'related_unit' => 'Internal Unit Sendiri',
            'raci_r' => 'Koordinator Program Kerja',
            'raci_a' => 'Kepala Bagian BPSR',
            'raci_c' => 'Bagian Pengendalian Kinerja (BPK)',
            'raci_i' => 'Admin Sistem Risiko',
            'li' => 4,
            'ii' => 3,
            'control_availability' => 'Ada (Formal)',
            'control_adequacy' => 'Memadai',
            'control_execution' => 80,
            'control' => 'SOP Monitoring & Evaluasi RKA',
            'lr' => 3,
            'ir' => 2,
            'option' => 'Reducing',
            'mitigation_actions' => [['description' => 'Rapat evaluasi berkala setiap bulan']],
            'pic' => 'Kepala Bagian BPSR',
            'start_date' => '2026-01-15',
            'due' => '2026-11-30',
            'monitoring_media' => 'Rapat Evaluasi Bulanan & Laporan Triwulan',
            'monitoring_frequency' => 'Bulanan',
            'status' => Risk::STATUS_NOT_STARTED,
            'lt' => 2,
            'it' => 2,
        ], $overrides);
    }
}
