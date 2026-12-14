<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Risk;
use App\Models\RiskCategory;
use App\Models\RiskObjective;
use App\Models\RiskPeriod;
use App\Models\RiskUnit;
use App\Models\SystemNotification;
use App\Models\UnlockRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class RevisionTenPointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_multiple_units_can_submit_same_kr_with_dynamic_master_objectives_and_categories(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $ften = RiskUnit::where('code', 'FTEN')->firstOrFail();
        $bpdsi = RiskUnit::where('code', 'BPDSI')->firstOrFail();

        $userFten = User::factory()->create(['name' => 'Akun FTEN', 'risk_unit_id' => $ften->id]);
        $userBpdsi = User::factory()->create(['name' => 'Akun BPDSI', 'risk_unit_id' => $bpdsi->id]);

        // Admin menambah Kategori Risiko dinamis KR-11 & Master Sasaran 2A-2D
        $this->actingAs($admin)->post(route('admin.governance.categories.store'), [
            'code' => 'KR-11',
            'name' => 'Transisi Energi & Dekarbonisasi',
        ])->assertRedirect();

        $kr11 = RiskCategory::where('code', 'KR-11')->firstOrFail();

        $obj = RiskObjective::create([
            'ss_code' => 'SS-08',
            'ss_short_name' => 'Integrated Smart & Green Campus',
            'ss_name' => RiskObjective::ssFullDescription('SS-08'),
            'sk_code' => 'SK-ENERGI-01',
            'code' => 'SK-ENERGI-01',
            'name' => 'Akselerasi Laboratorium Smart Grid',
            'kpi_indicator' => 'Kesiapan modul praktikum Smart Grid 100%',
            'work_programs' => ['Pengadaan simulator mikrogrid', 'Pelatihan dosen pengampu', 'Uji coba integrasi SCADA kampus'],
            'is_active' => true,
        ]);

        // FTEN dan BPDSI keduanya mengisi KR-11 tanpa saling menimpa
        foreach ([[$userFten, 'Gangguan modul FTEN', 'Dekan FTEN'], [$userBpdsi, 'Gangguan server BPDSI', 'Kepala Bagian BPDSI']] as [$acc, $evt, $own]) {
            $this->actingAs($acc)->post(route('risks.store'), [
                'risk_objective_id' => $obj->id,
                'work_program' => 'Uji coba integrasi SCADA kampus',
                'event' => $evt,
                'risk_category_id' => $kr11->id,
                'cause' => 'Keterlambatan kalibrasi perangkat',
                'source' => 'Eksternal',
                'impact_desc' => 'Jadwal layanan mundur',
                'owner' => $own,
                'related_unit' => 'Bagian Manajemen Aset (BMA)',
                'li' => 4,
                'ii' => 4,
                'control_availability' => 'Tidak Ada',
                'control_adequacy' => 'Belum Memadai',
                'control_execution' => 0,
                'control' => 'Belum ada SOP kalibrasi terpadu',
                'lr' => 3,
                'ir' => 3,
                'option' => 'Mitigasi',
                'mitigation_actions' => [
                    ['description' => 'Menyusun SOP kalibrasi lintas unit'],
                    ['description' => 'Menjadwalkan inspeksi vendor resmi'],
                ],
                'pic' => $acc->riskUnit->availablePositions()[0],
                'start_date' => '2026-02-01',
                'due' => '2026-06-30',
                'status' => Risk::STATUS_ON_GOING,
                'lt' => 2,
                'it' => 2,
            ])->assertRedirect();
        }

        $this->assertDatabaseCount('risks', 2);
        $this->assertDatabaseHas('risks', [
            'risk_unit_id' => $ften->id,
            'objective_code' => 'SK-ENERGI-01',
            'work_program' => 'Uji coba integrasi SCADA kampus',
            'related_unit' => 'Bagian Manajemen Aset (BMA)',
            'control_execution' => 0,
            'control_execution_status' => 'Tidak Dijalankan / Belum Dijalankan',
            'status' => Risk::STATUS_ON_GOING,
        ]);
        $this->assertDatabaseCount('risk_mitigation_actions', 4);
    }

    public function test_low_inherent_risk_automatically_skips_residual_assessment(): void
    {
        $ften = RiskUnit::where('code', 'FTEN')->firstOrFail();
        $user = User::factory()->create(['risk_unit_id' => $ften->id]);
        $obj = RiskObjective::query()->firstOrFail();
        $cat = RiskCategory::query()->firstOrFail();

        // Inherent P=2, I=3 (Skor 6 = Area Kuning Mi / Dalam Appetite) -> dikirim tanpa lr & ir
        $this->actingAs($user)->post(route('risks.store'), [
            'risk_objective_id' => $obj->id,
            'ss_code' => $obj->ss_code ?: 'SS 01',
            'sk_code' => $obj->sk_code ?: $obj->code,
            'kpi_indicator' => 'Indikator kinerja teks bebas 2C',
            'work_program' => 'Program kerja RKA teks bebas 2D',
            'event' => 'Risiko rendah area kuning',
            'risk_category_id' => $cat->id,
            'cause' => 'Faktor operasional ringan',
            'source' => 'Internal',
            'impact_desc' => 'Penundaan minor',
            'owner' => 'Dekan FTEN',
            'related_unit' => 'Internal Unit Sendiri',
            'li' => 2,
            'ii' => 3,
            'control_availability' => 'Ada (Formal)',
            'control_adequacy' => 'Memadai',
            'control_execution' => 90,
            'control' => 'SOP pemeliharaan berjalan',
            'option' => 'Mitigasi',
            'mitigation_actions' => [['description' => 'Evaluasi berkala']],
            'pic' => 'Wakil Dekan I FTEN',
            'start_date' => '2026-01-10',
            'due' => '2026-04-30',
            'status' => Risk::STATUS_NOT_STARTED,
            'lt' => 1,
            'it' => 2,
        ])->assertRedirect();

        $this->assertDatabaseHas('risks', [
            'event' => 'Risiko rendah area kuning',
            'li' => 2,
            'ii' => 3,
            'lr' => 2,
            'ir' => 3,
            'residual_skipped' => true,
        ]);
    }

    public function test_monitoring_gantt_updates_and_evidence_upload_enforce_unit_isolation(): void
    {
        Storage::fake('public');

        $units = RiskUnit::query()->orderBy('id')->take(2)->get();
        $userA = User::factory()->create(['risk_unit_id' => $units[0]->id]);
        $userB = User::factory()->create(['risk_unit_id' => $units[1]->id]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $period = RiskPeriod::current();
        $period->update(['active_phase' => RiskPeriod::PHASE_MONITORING, 'active_quarter' => 2]);

        $risk = Risk::create([
            'user_id' => $userA->id,
            'risk_period_id' => $period->id,
            'risk_unit_id' => $units[0]->id,
            'risk_category_id' => RiskCategory::query()->value('id'),
            'code' => 'ITPLN-2026-KR-01-FKET-99',
            'category' => 1,
            'owner' => 'Dekan FKET',
            'related_unit' => 'Internal Unit Sendiri',
            'objective' => 'Sasaran Mutu',
            'objective_code' => 'SK-ITPLN-01',
            'kpi_indicator' => 'Akreditasi Unggul',
            'work_program' => 'Audit Mutu Internal',
            'event' => 'Temuan audit laboratorium',
            'cause' => 'Kalibrasi alat',
            'impact_desc' => 'Catatan akreditasi',
            'source' => 'Internal',
            'control' => 'SOP Lab',
            'li' => 4, 'ii' => 3, 'lr' => 3, 'ir' => 3, 'lt' => 2, 'it' => 2,
            'option' => 'Mitigasi',
            'action' => '1. Kalibrasi ulang alat ukur',
            'pic' => 'Kepala Laboratorium FKET',
            'start_date' => '2026-01-15',
            'due' => '2026-06-30',
            'status' => Risk::STATUS_NOT_STARTED,
        ]);
        $action = $risk->mitigationActions()->create([
            'sort_order' => 1,
            'description' => 'Kalibrasi ulang alat ukur',
            'pic' => 'Kepala Laboratorium FKET',
            'target_months' => [1, 2, 3, 4, 5, 6],
            'actual_months' => [],
            'status' => Risk::STATUS_NOT_STARTED,
            'realization_pct' => 0,
        ]);

        // Pada fase monitoring, pengubahan data perencanaan Tahap 1-5 diblokir (read-only)
        $this->actingAs($userA)
            ->put(route('risks.update', $risk), ['event' => 'Coba ubah perencanaan saat fase monitoring'])
            ->assertSessionHasErrors(['period_lock']);

        // Sedangkan pengisian Tahap 6 Monitoring & unggah bukti dokumen berhasil
        $file = UploadedFile::fake()->create('bukti-kalibrasi-tw2.pdf', 120, 'application/pdf');
        $this->actingAs($userA)->post(route('risks.monitoring.update', $risk), [
            'status' => Risk::STATUS_COMPLETED,
            'realization_pct' => 100,
            'monitoring_note' => 'Seluruh alat ukur telah dikalibrasi bersertifikat KAN.',
            'actions' => [
                [
                    'id' => $action->id,
                    'actual_months' => [1, 2, 4, 5],
                    'status' => Risk::STATUS_COMPLETED,
                    'realization_pct' => 100,
                    'evidence_file' => $file,
                ],
            ],
        ])->assertRedirect();

        $action->refresh();
        $this->assertSame([1, 2, 4, 5], $action->actual_months);
        $this->assertNotNull($action->evidence_path);
        Storage::disk('public')->assertExists($action->evidence_path);

        // Pemilik unit & Admin dapat mengunduh bukti, sedangkan Unit B ditolak (403)
        $this->actingAs($userA)->get(route('risks.evidence.download', [$risk, $action]))->assertOk();
        $this->actingAs($admin)->get(route('risks.evidence.download', [$risk, $action]))->assertOk();
        $this->actingAs($userB)->get(route('risks.evidence.download', [$risk, $action]))->assertForbidden();
    }

    public function test_deadline_auto_lock_request_unlock_admin_revoke_approval_and_historical_archive(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $ften = RiskUnit::where('code', 'FTEN')->firstOrFail();
        $user = User::factory()->create(['risk_unit_id' => $ften->id]);
        $period2026 = RiskPeriod::where('year', 2026)->firstOrFail();

        // Set batas waktu perencanaan sudah lewat -> otomatis terkunci
        $period2026->update(['planning_deadline' => now()->subHour()]);

        $obj = RiskObjective::query()->firstOrFail();
        $cat = RiskCategory::query()->firstOrFail();
        $payload = [
            'risk_objective_id' => $obj->id,
            'ss_code' => $obj->ss_code ?: 'SS 01',
            'sk_code' => $obj->sk_code ?: $obj->code,
            'kpi_indicator' => 'Indikator RKA susulan',
            'work_program' => 'Program kerja RKA susulan',
            'event' => 'Risiko susulan setelah deadline',
            'risk_category_id' => $cat->id,
            'cause' => 'Kendala teknis',
            'source' => 'Internal',
            'impact_desc' => 'Dampak layanan',
            'owner' => 'Dekan FTEN',
            'related_unit' => 'Internal Unit Sendiri',
            'li' => 2, 'ii' => 2,
            'control_availability' => 'Ada (Formal)',
            'control_adequacy' => 'Memadai',
            'control_execution' => 80,
            'control' => 'SOP berjalan',
            'option' => 'Terima',
            'status' => Risk::STATUS_NOT_STARTED,
            'lt' => 2, 'it' => 2,
        ];

        $this->actingAs($user)->post(route('risks.store'), $payload)
            ->assertSessionHasErrors(['period_lock']);

        // Unit mengajukan Request Unlock -> Admin menyetujui -> Unit berhasil menyimpan
        $this->actingAs($user)->post(route('unlock-requests.store'), [
            'risk_period_id' => $period2026->id,
            'phase' => 'planning',
            'reason' => 'Menunggu pengesahan rapat fakultas.',
        ])->assertRedirect();

        $unlockReq = UnlockRequest::firstOrFail();
        $this->actingAs($admin)->post(route('admin.governance.unlock-requests.review', $unlockReq), [
            'status' => UnlockRequest::STATUS_APPROVED,
            'unlocked_hours' => 48,
        ])->assertRedirect();

        $this->actingAs($user)->post(route('risks.store'), $payload)->assertRedirect();
        $this->actingAs($user)->post(route('risks.submit-to-admin'), ['period_year' => 2026])->assertRedirect();
        $createdRisk = Risk::where('event', 'Risiko susulan setelah deadline')->firstOrFail();

        // Admin menyetujui (Acknowledge) -> terkunci -> Admin membatalkan validasi (Unlock) -> terbuka kembali
        $this->actingAs($admin)->post(route('risks.review', $createdRisk), [
            'review_status' => Risk::REVIEW_APPROVED,
        ])->assertRedirect();
        $this->assertTrue($createdRisk->fresh()->isLockedByApproval());

        $this->actingAs($admin)->post(route('risks.unlock', $createdRisk), [
            'review_note' => 'Dibuka kembali atas hasil konsultasi dengan Dekan FTEN.',
        ])->assertRedirect();
        $this->assertFalse($createdRisk->fresh()->isLockedByApproval());
        $this->assertSame(Risk::REVIEW_REVISION, $createdRisk->fresh()->review_status);

        // Arsip masa lampau 2025 tampil dalam mode read-only
        $this->actingAs($user)->get(route('risks.index', ['period_year' => 2025]))
            ->assertOk()
            ->assertSee('Mode Arsip Historis Permanen: Periode 2025');
    }

    public function test_notifications_direct_notice_global_and_targeted_announcements_and_sorted_excel(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $ften = RiskUnit::where('code', 'FTEN')->firstOrFail();
        $fket = RiskUnit::where('code', 'FKET')->firstOrFail();
        $userFten = User::factory()->create(['risk_unit_id' => $ften->id]);
        $userFket = User::factory()->create(['risk_unit_id' => $fket->id]);

        // 1. Direct Notice hanya masuk ke FTEN, tidak ke FKET
        $this->actingAs($admin)->post(route('notifications.direct-notice'), [
            'risk_unit_ids' => [$ften->id],
            'title' => 'Lengkapi Bukti Triwulan I FTEN',
            'message' => 'Mohon unggah berita acara pemeliharaan server fakultas.',
        ])->assertRedirect();

        $pollFten = $this->actingAs($userFten)->getJson(route('notifications.poll'))->assertOk()->json();
        $pollFket = $this->actingAs($userFket)->getJson(route('notifications.poll'))->assertOk()->json();
        $this->assertSame(1, $pollFten['unread_count']);
        $this->assertSame(0, $pollFket['unread_count']);

        // 2. Pengumuman Global vs Pengumuman Tertarget
        $this->actingAs($admin)->post(route('admin.announcements.store'), [
            'title' => 'Edaran Global Siklus Risiko 2026',
            'label' => 'Siklus Tahunan',
            'body' => 'Berlaku bagi seluruh 30 unit kerja.',
            'scope' => Announcement::SCOPE_GLOBAL,
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.announcements.store'), [
            'title' => 'Pengumuman Khusus Laboratorium FTEN',
            'label' => 'Batas Waktu Monitoring',
            'body' => 'Khusus untuk Fakultas Telematika Energi.',
            'scope' => Announcement::SCOPE_TARGETED,
            'risk_unit_ids' => [$ften->id],
        ])->assertRedirect();

        $this->actingAs($userFten)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Edaran Global Siklus Risiko 2026')
            ->assertSee('Pengumuman Khusus Laboratorium FTEN');

        $this->actingAs($userFket)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Edaran Global Siklus Risiko 2026')
            ->assertDontSee('Pengumuman Khusus Laboratorium FTEN');

        // 3. Ekspor Report Excel diurutkan berdasarkan Kategori Risiko (KR) lalu Unit Kerja
        $kr01 = RiskCategory::where('code', 'KR-01')->firstOrFail();
        $kr08 = RiskCategory::where('code', 'KR-08')->firstOrFail();
        $period = RiskPeriod::current();

        Risk::create([
            'user_id' => $userFten->id, 'risk_period_id' => $period->id, 'risk_unit_id' => $ften->id,
            'risk_category_id' => $kr08->id, 'category' => 8, 'code' => 'ITPLN-2026-KR-08-FTEN-01',
            'owner' => 'Dekan FTEN', 'related_unit' => 'Internal Unit Sendiri',
            'objective' => 'Sasaran TI', 'objective_code' => 'SK-03', 'kpi_indicator' => 'SLA', 'work_program' => 'Backup',
            'event' => 'Risiko KR Delapan', 'cause' => 'Sebab', 'impact_desc' => 'Dampak', 'source' => 'Internal',
            'control' => 'SOP', 'li' => 3, 'ii' => 3, 'lr' => 2, 'ir' => 2, 'lt' => 1, 'it' => 2,
            'option' => 'Terima', 'status' => Risk::STATUS_NOT_STARTED,
        ]);
        Risk::create([
            'user_id' => $userFket->id, 'risk_period_id' => $period->id, 'risk_unit_id' => $fket->id,
            'risk_category_id' => $kr01->id, 'category' => 1, 'code' => 'ITPLN-2026-KR-01-FKET-01',
            'owner' => 'Dekan FKET', 'related_unit' => 'Internal Unit Sendiri',
            'objective' => 'Sasaran Strategis', 'objective_code' => 'SK-01', 'kpi_indicator' => 'IKU', 'work_program' => 'AMI',
            'event' => 'Risiko KR Satu', 'cause' => 'Sebab', 'impact_desc' => 'Dampak', 'source' => 'Internal',
            'control' => 'SOP', 'li' => 3, 'ii' => 3, 'lr' => 2, 'ir' => 2, 'lt' => 1, 'it' => 2,
            'option' => 'Terima', 'status' => Risk::STATUS_NOT_STARTED,
        ]);

        $xlsx = $this->actingAs($admin)->get(route('risks.export.excel', ['period_year' => 2026]))->assertOk();
        $tmp = tempnam(sys_get_temp_dir(), 'sort_xlsx_');
        file_put_contents($tmp, $xlsx->getContent());
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($tmp) === true);
        $sheet1 = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmp);

        $posKr1 = strpos($sheet1, 'Risiko KR Satu');
        $posKr8 = strpos($sheet1, 'Risiko KR Delapan');
        $this->assertNotFalse($posKr1);
        $this->assertNotFalse($posKr8);
        $this->assertLessThan($posKr8, $posKr1, 'KR-01 harus diurutkan lebih dahulu daripada KR-08 pada Report Excel.');
    }
}
