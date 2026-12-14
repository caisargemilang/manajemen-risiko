<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Risk;
use App\Models\RiskCategory;
use App\Models\RiskObjective;
use App\Models\RiskPeriod;
use App\Models\RiskUnit;
use App\Models\SystemNotification;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class QaBatchOneFixesTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Administrator Sistem Risiko',
            'email' => 'admin-qa@itpln.test',
            'role' => User::ROLE_ADMIN,
            'risk_unit_id' => null,
            'must_change_password' => false,
        ]);
    }

    private function createUnitUser(string $code = 'BPSR'): array
    {
        $unit = RiskUnit::where('code', $code)->first() ?? RiskUnit::create([
            'code' => $code,
            'name' => 'Unit Uji ' . $code,
            'parent_group' => 'Rektorat',
            'org_tier_color' => RiskUnit::TIER_COKELAT_MUDA,
            'head_title' => 'Kepala Bagian ' . $code,
            'positions' => ['Kepala Bagian ' . $code],
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'name' => 'Kepala Bagian ' . $code,
            'email' => strtolower($code) . '-qa@itpln.test',
            'role' => User::ROLE_UNIT,
            'risk_unit_id' => $unit->id,
            'must_change_password' => false,
        ]);

        return [$user, $unit];
    }

    public function test_c1_all_35_seeded_accounts_can_authenticate_cleanly(): void
    {
        $this->seed(DatabaseSeeder::class);

        $users = User::orderBy('id')->get();
        $this->assertCount(35, $users);

        foreach ($users as $account) {
            $account->forceFill([
                'password' => Hash::make('pasword'),
                'must_change_password' => false,
            ])->save();

            $response = $this->post('/login', [
                'email' => $account->email,
                'password' => 'pasword',
            ]);

            $this->assertAuthenticatedAs($account);
            $response->assertRedirect('/dashboard');

            $this->post('/logout');
            $this->assertGuest();
        }
    }

    public function test_m1_risk_and_announcement_delete_use_accessible_modals_and_delete_records(): void
    {
        $admin = $this->createAdmin();
        [$unitUser, $unit] = $this->createUnitUser('BPSR');
        $period = RiskPeriod::current();
        $category = RiskCategory::first();

        $risk = Risk::create([
            'user_id' => $unitUser->id,
            'risk_period_id' => $period->id,
            'risk_unit_id' => $unit->id,
            'risk_category_id' => $category->id,
            'category' => $category->sort_order,
            'code' => 'ITPLN-2026-KR-01-BPSR-99',
            'ss_code' => 'SS 01',
            'sk_code' => 'SS01-SK01',
            'objective_code' => 'SS01-SK01',
            'objective' => 'Sasaran Uji',
            'kpi_indicator' => 'Indikator Uji',
            'work_program' => 'Program Uji',
            'event' => 'Peristiwa Risiko Hapus Modal',
            'cause' => 'Penyebab Uji',
            'source' => 'Internal',
            'impact_desc' => 'Dampak Uji',
            'owner' => 'Kepala Bagian BPSR',
            'related_unit' => 'Internal Unit Sendiri',
            'control' => 'SOP Uji',
            'li' => 3,
            'ii' => 3,
            'lr' => 2,
            'ir' => 2,
            'lt' => 1,
            'it' => 2,
            'option' => 'Reducing',
            'action' => 'Tindakan Uji',
            'pic' => 'Kepala Bagian BPSR',
            'review_status' => Risk::REVIEW_DRAFT,
        ]);

        $riskPage = $this->actingAs($unitUser)->get('/risks?view_tab=register');
        $riskPage->assertOk()
            ->assertSee('Konfirmasi Hapus Entri Risiko')
            ->assertDontSee('onsubmit="return confirm(', false);

        $this->actingAs($unitUser)
            ->delete(route('risks.destroy', $risk))
            ->assertRedirect(route('risks.index', ['period_year' => $period->year, 'view_tab' => 'register']));
        $this->assertDatabaseMissing('risks', ['id' => $risk->id]);

        $announcement = Announcement::create([
            'created_by' => $admin->id,
            'title' => 'Pengumuman Hapus Modal',
            'label' => 'Siklus Tahunan',
            'body' => 'Isi pengumuman untuk uji hapus.',
            'scope' => 'global',
            'is_active' => true,
        ]);

        $annPage = $this->actingAs($admin)->get(route('admin.announcements.index'));
        $annPage->assertOk()
            ->assertSee('Konfirmasi Hapus Pengumuman')
            ->assertDontSee('onsubmit="return confirm(', false);

        $this->actingAs($admin)
            ->delete(route('admin.announcements.destroy', $announcement))
            ->assertRedirect(route('admin.announcements.index'));
        $this->assertDatabaseMissing('announcements', ['id' => $announcement->id]);
    }

    public function test_m2_and_m3_logout_rotates_remember_token_handles_get_logout_and_sets_no_cache(): void
    {
        [$unitUser] = $this->createUnitUser('BPSR');
        $unitUser->setRememberToken('old-remember-token-value');
        $unitUser->save();

        // Authenticated pages carry no-store cache headers (m3)
        $dash = $this->actingAs($unitUser)->get('/dashboard');
        $dash->assertOk();
        $cacheControl = (string) $dash->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);

        // GET /logout while authenticated shows confirmation screen (never 405)
        $this->actingAs($unitUser)
            ->get('/logout')
            ->assertOk()
            ->assertSee('Konfirmasi Keluar Sistem');

        // POST /logout destroys session and rotates remember_token (M2)
        $logoutResponse = $this->actingAs($unitUser)->post('/logout');
        $logoutResponse->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotSame('old-remember-token-value', $unitUser->fresh()->getRememberToken());

        // GET /logout while guest redirects cleanly to /login (never 405)
        $this->get('/logout')->assertRedirect(route('login'));
    }

    public function test_m1_error_views_render_branded_indonesian_recovery_links(): void
    {
        $this->get('/halaman-tidak-ditemukan-qa')
            ->assertNotFound()
            ->assertSee('Halaman atau data yang Anda cari tidak ditemukan')
            ->assertSee('Masuk ke Sistem')
            ->assertSee('/images/logo_pln.png', false);

        $html419 = view('errors.419')->render();
        $this->assertStringContainsString('Sesi keamanan formulir Anda telah berakhir', $html419);
        $this->assertStringContainsString('Masuk ke Sistem', $html419);
    }

    public function test_m2_forgot_password_does_not_leak_account_existence(): void
    {
        $response = $this->post('/forgot-password', [
            'email' => 'tidak-terdaftar-sama-sekali@itpln.test',
        ]);

        $response->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Jika alamat email terdaftar di sistem, tautan pengaturan ulang kata sandi telah dikirim.');
    }

    public function test_m4_risk_search_stays_on_register_tab_even_during_monitoring_phase(): void
    {
        $admin = $this->createAdmin();
        $period = RiskPeriod::current();
        $period->update(['active_phase' => RiskPeriod::PHASE_MONITORING]);

        $response = $this->actingAs($admin)->get('/risks?period_year=' . $period->year . '&q=uji');
        $response->assertOk();
        $this->assertSame('register', $response->viewData('activeViewTab'));
    }

    public function test_m5_inactive_units_excluded_from_audit_trail_and_unused_master_data_deletable(): void
    {
        $admin = $this->createAdmin();

        $inactiveUnit = RiskUnit::create([
            'code' => 'QATEST',
            'name' => 'QA TEST Unit Nonaktif',
            'parent_group' => 'Rektorat',
            'org_tier_color' => RiskUnit::TIER_COKELAT_MUDA,
            'head_title' => 'Kepala Bagian QATEST',
            'positions' => ['Kepala Bagian QATEST'],
            'is_active' => false,
        ]);

        $audit = $this->actingAs($admin)->get(route('admin.audit-trail.index'));
        $audit->assertOk()->assertDontSee('QA TEST Unit Nonaktif');

        $this->actingAs($admin)
            ->delete(route('admin.risk-units.destroy', $inactiveUnit))
            ->assertRedirect(route('admin.risk-units.index'));
        $this->assertDatabaseMissing('risk_units', ['id' => $inactiveUnit->id]);

        $cat = RiskCategory::create([
            'code' => 'KR-QA99',
            'name' => 'Kategori Sementara QA',
            'sort_order' => 99,
            'is_active' => false,
        ]);
        $this->actingAs($admin)
            ->delete(route('admin.governance.categories.destroy', $cat))
            ->assertRedirect(route('admin.governance.index', ['tab' => 'categories']));
        $this->assertDatabaseMissing('risk_categories', ['id' => $cat->id]);

        $obj = RiskObjective::create([
            'ss_code' => 'SS-01',
            'ss_name' => 'Sasaran Strategis 01',
            'sk_code' => 'SK99',
            'code' => 'SK99',
            'name' => 'Sasaran Sementara QA',
            'kpi_indicator' => 'Indikator Sementara QA',
            'work_programs' => [],
            'is_active' => false,
        ]);
        // Master Sasaran di sisi Admin dinonaktifkan -> data risk_objectives tidak boleh terhapus
        $this->actingAs($admin)
            ->delete(route('admin.governance.objectives.destroy', $obj))
            ->assertRedirect(route('admin.governance.index', ['tab' => 'categories']));
        $this->assertDatabaseHas('risk_objectives', ['id' => $obj->id]);
    }

    public function test_m6_m7_m8_m9_upload_hints_indonesian_validation_pdf_base64_and_accounts_pagination(): void
    {
        $admin = $this->createAdmin();
        [$unitUser] = $this->createUnitUser('BPSR');

        // m7: Indonesian login error and duplicate period year error
        $this->post('/login', [
            'email' => $unitUser->email,
            'password' => 'salah-total',
        ])->assertSessionHasErrors([
            'email' => 'Email atau kata sandi tidak sesuai dengan catatan sistem.',
        ]);

        $period = RiskPeriod::current();
        $this->actingAs($admin)
            ->post(route('admin.governance.periods.store'), [
                'year' => $period->year,
                'name' => 'Duplikat',
                'status' => 'open',
                'active_phase' => 'planning',
                'active_quarter' => 1,
            ])
            ->assertSessionHasErrors([
                'year' => 'Tahun periode sudah terdaftar di sistem.',
            ]);

        // m6: Upload format & max size hints (2 MB) visible on risks & documents
        $this->actingAs($unitUser)
            ->get('/risks')
            ->assertOk()
            ->assertSee('Ukuran maksimal 2 MB');

        // m8: PDF embeds inline base64 logo
        $this->actingAs($admin)
            ->get('/risks-pdf')
            ->assertOk()
            ->assertSee('data:image/png;base64,', false);

        // m9: Unit accounts page supports search and pagination
        $this->seed(DatabaseSeeder::class);
        $accountsPage = $this->actingAs($admin)->get(route('admin.accounts.index'));
        $accountsPage->assertOk()->assertSee('halaman 1 dari');

        $filteredPage = $this->actingAs($admin)->get(route('admin.accounts.index', ['q' => 'bpsr@itpln.test']));
        $filteredPage->assertOk()->assertSee('bpsr@itpln.test');
    }

    public function test_sidebar_pusat_notifikasi_tandai_dibaca_sudah_sesuai_audit_filter_and_no_itpln_code_prefix(): void
    {
        $admin = $this->createAdmin();
        [$bpsrUser, $bpsr] = $this->createUnitUser('BPSR');
        $cat = RiskCategory::where('code', 'KR-01')->firstOrFail();

        // 1. Sidebar kiri + bar Tandai telah dibaca (menu Pusat Notifikasi dihapus dari sidebar karena dobel dengan Posts)
        $dash = $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $dash->assertSee('Navigasi sidebar utama')
            ->assertDontSee('Pusat Notifikasi')
            ->assertSee('Kategori Risiko')
            ->assertSee('Document')
            ->assertSee('Tandai telah dibaca');

        // 2. Pengumuman beruntun (5 item -> klik 1x Tandai telah dibaca -> menjadi 4)
        for ($i = 1; $i <= 5; $i++) {
            $this->actingAs($admin)->post(route('admin.announcements.store'), [
                'title' => 'Pengumuman Uji #' . $i,
                'label' => 'Siklus Tahunan',
                'body' => 'Isi pengumuman uji nomor ' . $i,
                'scope' => Announcement::SCOPE_TARGETED,
                'risk_unit_ids' => [$bpsr->id],
            ])->assertRedirect();
        }

        $pollBefore = $this->actingAs($bpsrUser)->getJson(route('notifications.poll'))->assertOk()->json();
        $this->assertSame(5, $pollBefore['unread_count']);

        $firstItem = $pollBefore['items'][0];
        $this->assertFalse($firstItem['requires_action']);

        $markRes = $this->actingAs($bpsrUser)->postJson($firstItem['read_url'])->assertOk()->json();
        $this->assertSame(4, $markRes['unread_count']);

        // 3. Kode risiko baru tidak memuat awalan ITPLN- dan tombol validasi berlabel "Sudah Sesuai"
        $generatedCode = Risk::nextCode($cat->id, $bpsr->id, 2026);
        $this->assertSame('2026-KR-01-BPSR-01', $generatedCode);
        $this->assertStringNotContainsString('ITPLN', $generatedCode);

        $period = RiskPeriod::current();
        $risk = Risk::create([
            'user_id' => $bpsrUser->id,
            'risk_period_id' => $period->id,
            'risk_unit_id' => $bpsr->id,
            'risk_category_id' => $cat->id,
            'category' => $cat->sort_order,
            'code' => $generatedCode,
            'ss_code' => 'SS 01',
            'sk_code' => 'SS01-SK01',
            'objective_code' => 'SS01-SK01',
            'objective' => 'Sasaran Uji',
            'kpi_indicator' => 'Indikator Uji',
            'work_program' => 'Program Uji',
            'event' => 'Risiko Uji Sudah Sesuai',
            'cause' => 'Penyebab Uji',
            'source' => 'Internal',
            'impact_desc' => 'Dampak Uji',
            'owner' => 'Kepala Bagian BPSR',
            'related_unit' => 'Internal Unit Sendiri',
            'control' => 'SOP Uji',
            'li' => 2, 'ii' => 2, 'lr' => 2, 'ir' => 2, 'lt' => 1, 'it' => 2,
            'option' => 'Reducing', 'action' => 'Aksi Uji', 'pic' => 'Kepala Bagian BPSR',
            'review_status' => Risk::REVIEW_PENDING,
        ]);

        $this->actingAs($admin)
            ->get(route('risks.index'))
            ->assertOk()
            ->assertSee('Sudah Sesuai')
            ->assertDontSee('Setujui (Validasi Admin)');

        // 4. Audit Trail menampilkan pemilih filter cepat per unit
        $this->actingAs($admin)->post(route('risks.review', $risk), [
            'review_status' => Risk::REVIEW_APPROVED,
        ])->assertRedirect();

        $this->actingAs($admin)
            ->get(route('admin.audit-trail.index'))
            ->assertOk()
            ->assertSee('Filter Cepat Unit Memiliki Riwayat')
            ->assertSee('Sudah Sesuai (Validasi Admin)')
            ->assertSee($generatedCode);
    }

    public function test_nb1_nb3_nb4_forgot_password_registered_email_no_500_and_dropdown_contrast(): void
    {
        $admin = $this->createAdmin();

        // NB1 + m2: Registered email returns the exact same generic Indonesian status as unknown email (never 500)
        $registeredResp = $this->post('/forgot-password', [
            'email' => $admin->email,
        ]);
        $registeredResp->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Jika alamat email terdaftar di sistem, tautan pengaturan ulang kata sandi telah dikirim.');

        // Even if mailer fails at runtime, controller catches safely and never exposes 500 or account existence
        [$unitUser] = $this->createUnitUser('FTEN');
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
            'mail.mailers.smtp.timeout' => 1,
        ]);
        $fallbackResp = $this->post('/forgot-password', [
            'email' => $unitUser->email,
        ]);
        $fallbackResp->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Jika alamat email terdaftar di sistem, tautan pengaturan ulang kata sandi telah dikirim.');

        // NB3: Login form binds safe submit handler
        $this->get('/login')
            ->assertOk()
            ->assertSee('handleSubmit($event)', false);

        // NB4: Account dropdown renders valid width w-60, high z-index z-[70], and high-contrast slate-900 text
        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('w-60', false)
            ->assertSee('z-[70]', false)
            ->assertSee('text-slate-900', false);
    }

    public function test_batch3_maintenance_mode_expanded_audit_trail_binary_pdf_and_notification_delete(): void
    {
        $admin = $this->createAdmin();
        [$bpsrUser, $bpsr] = $this->createUnitUser('BPSR');

        // B3: Maintenance Mode ON -> Unit gets 503, Admin stays allowed, /login stays allowed -> OFF restores 200
        $this->actingAs($admin)
            ->get(route('admin.maintenance.index'))
            ->assertOk()
            ->assertSee('Mode Maintenance Sistem');

        $this->actingAs($admin)
            ->put(route('admin.maintenance.update'), [
                'enabled' => '1',
                'message' => 'Pemeliharaan sinkronisasi data Risk Register 2026.',
                'until' => '08/12/2026 14:00 WIB',
            ])
            ->assertRedirect(route('admin.maintenance.index'));

        $this->actingAs($bpsrUser)
            ->get('/dashboard')
            ->assertStatus(503)
            ->assertSee('Pemeliharaan sinkronisasi data Risk Register 2026.')
            ->assertSee('08/12/2026 14:00 WIB');

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Mode Maintenance sedang AKTIF');

        $this->actingAs($admin)
            ->put(route('admin.maintenance.update'), [
                'enabled' => '0',
                'message' => 'Sistem normal kembali.',
            ])
            ->assertRedirect(route('admin.maintenance.index'));

        $this->actingAs($bpsrUser)
            ->get('/dashboard')
            ->assertOk();

        // N3 + Bab 6: Admin master actions & notification delete are recorded in Audit Trail
        $this->actingAs($admin)
            ->post(route('admin.governance.categories.store'), [
                'code' => 'KR-AUD1',
                'name' => 'Kategori Audit Trail',
            ])
            ->assertRedirect();

        $createdCat = RiskCategory::where('code', 'KR-AUD1')->firstOrFail();
        $this->actingAs($admin)
            ->delete(route('admin.governance.categories.destroy', $createdCat))
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('notifications.direct-notice'), [
                'notice_scope' => 'targeted',
                'risk_unit_ids' => [$bpsr->id],
                'title' => 'Notif Uji Hapus Admin',
                'message' => 'Pesan uji untuk dihapus oleh Admin.',
            ])
            ->assertRedirect();

        $sentNotif = \App\Models\SystemNotification::where('title', 'Notif Uji Hapus Admin')->firstOrFail();
        $this->actingAs($admin)
            ->delete(route('notifications.destroy', $sentNotif))
            ->assertRedirect();
        $this->assertDatabaseMissing('system_notifications', ['id' => $sentNotif->id]);

        $auditPage = $this->actingAs($admin)->get(route('admin.audit-trail.index'))->assertOk();
        $auditPage->assertSee('Kategori Risiko Ditambahkan')
            ->assertSee('Kategori Risiko Dihapus Permanen')
            ->assertSee('Status Mode Maintenance Diubah')
            ->assertSee('Notifikasi Dihapus oleh Admin');

        // m8: Direct downloadable binary PDF (%PDF-1.4) works for both Admin and Unit
        $pdfAdmin = $this->actingAs($admin)->get(route('risks.pdf.download'))->assertOk();
        $this->assertSame('application/pdf', $pdfAdmin->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment; filename="report-risk-register-itpln-2026.pdf"', (string) $pdfAdmin->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-1.4', $pdfAdmin->getContent());
        $this->assertStringEndsWith('%%EOF', $pdfAdmin->getContent());

        $pdfUnit = $this->actingAs($bpsrUser)->get('/risks-pdf?download=1')->assertOk();
        $this->assertSame('application/pdf', $pdfUnit->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-1.4', $pdfUnit->getContent());

        // m9 + N2 + N5: Login short viewport compact styles + email autocomplete + unit linked hint
        auth()->logout();
        $this->get('/login')
            ->assertOk()
            ->assertSee('max-height: 540px', false)
            ->assertSee('autocomplete="email"', false);

        $this->actingAs($admin)
            ->get(route('admin.risk-units.index'))
            ->assertOk()
            ->assertSee('Tertaut akun/risiko');
    }

    public function test_batch4_wizard_pdf_upload_invalid_file_feedback_pure_png_pdf_and_compact_login(): void
    {
        \Illuminate\Support\Facades\Storage::fake(config('filesystems.evidence_disk', 'public'));
        $admin = $this->createAdmin();
        [$bpsrUser, $bpsr] = $this->createUnitUser('BPSR');
        $cat = RiskCategory::where('code', 'KR-01')->firstOrFail();

        $basePayload = [
            'period_year' => 2026,
            'risk_unit_id' => $bpsr->id,
            'ss_code' => 'SS 01',
            'sk_code' => 'SS01-SK01',
            'objective_code' => 'SS01-SK01',
            'objective' => 'Peningkatan mutu layanan akademik dan operasional',
            'kpi_indicator' => 'Ketercapaian target layanan >= 95%',
            'work_program' => 'Program Kerja RKA Penguatan Layanan BPSR 2026',
            'event' => 'Risiko Uji Upload Wizard PDF Minimal Batch 4',
            'risk_category_id' => $cat->id,
            'cause' => 'Ketidaklengkapan dokumen pendukung',
            'source' => 'Internal',
            'impact_desc' => 'Proses validasi tertunda',
            'owner' => 'Kepala Bagian BPSR',
            'related_unit' => 'Internal Unit Sendiri',
            'raci_r' => 'Staf BPSR',
            'raci_a' => 'Kepala Bagian BPSR',
            'raci_c' => 'Admin Risiko',
            'raci_i' => 'Rektorat',
            'li' => 3,
            'ii' => 3,
            'control_availability' => 'Ada (Formal)',
            'control_adequacy' => 'Memadai',
            'control_execution' => 100,
            'control' => 'SOP pemeriksaan dokumen berkala',
            'lr' => 2,
            'ir' => 2,
            'option' => 'Reducing',
            'action' => 'Penerapan checklist verifikasi dokumen',
            'pic' => 'Kepala Bagian BPSR',
            'start_date' => '2026-01-15',
            'due' => '2026-12-15',
            'monitoring_media' => 'Laporan Triwulan',
            'monitoring_frequency' => 'Triwulan',
            'status' => Risk::STATUS_NOT_STARTED,
            'lt' => 1,
            'it' => 2,
        ];

        // BUG-4A: .txt dan .exe yang disamarkan menjadi .pdf ditolak tegas dengan pesan Indonesia
        $txtFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('catatan.txt', 'Ini file teks biasa bukan bukti.');
        $this->actingAs($bpsrUser)
            ->post(route('risks.store'), array_merge($basePayload, ['evidence_file' => $txtFile]))
            ->assertRedirect()
            ->assertSessionHasErrors(['evidence_file']);

        $fakeExePdf = \Illuminate\Http\UploadedFile::fake()->createWithContent('disguised.pdf', "MZ\x90\x00\x03\x00\x00\x00payload");
        $this->actingAs($bpsrUser)
            ->post(route('risks.store'), array_merge($basePayload, ['evidence_file' => $fakeExePdf]))
            ->assertRedirect()
            ->assertSessionHasErrors(['evidence_file']);

        $this->assertSame(0, Risk::where('event', 'Risiko Uji Upload Wizard PDF Minimal Batch 4')->count());

        // BUG-4A: PDF minimal 193-byte standar (%PDF-1.4) diterima, tersimpan di DB cadangan, dan dapat diunduh walau berkas disk dihapus
        $minimalPdf = "%PDF-1.4\n1 0 obj<<>>endobj\n2 0 obj<< /Type /Catalog /Pages 3 0 R >>endobj\n3 0 obj<< /Type /Pages /Kids [4 0 R] /Count 1 >>endobj\n4 0 obj<< /Type /Page /Parent 3 0 R /MediaBox [0 0 200 200] >>endobj\n%%EOF\n";
        $pdfUpload = \Illuminate\Http\UploadedFile::fake()->createWithContent('QA4_Bukti_Test.pdf', $minimalPdf);

        $this->actingAs($bpsrUser)
            ->post(route('risks.store'), array_merge($basePayload, ['evidence_file' => $pdfUpload]))
            ->assertRedirect()
            ->assertSessionHas('ok');

        $savedRisk = Risk::where('event', 'Risiko Uji Upload Wizard PDF Minimal Batch 4')->firstOrFail();
        $this->assertSame('QA4_Bukti_Test.pdf', $savedRisk->evidence_original_name);
        $this->assertDatabaseHas('stored_evidences', ['disk_path' => $savedRisk->evidence_path]);

        // Simulasikan cold-start serverless Vercel (/tmp hilang): unduhan tetap berhasil dari stored_evidences
        \Illuminate\Support\Facades\Storage::disk(config('filesystems.evidence_disk', 'public'))->delete($savedRisk->evidence_path);
        $dl = $this->actingAs($bpsrUser)->get(route('risks.evidence.download', ['risk' => $savedRisk]))->assertOk();
        $this->assertSame($minimalPdf, $dl->getContent());

        // m8: Generator PDF biner menanamkan logo PNG murni PHP tanpa GD + 3 peta matriks 5x5 (> 30 KB walau 0 entri)
        $pdfService = app(\App\Services\RiskRegisterPdfDocument::class);
        $pureLogo = $pdfService->loadLogoImage(false);
        $this->assertNotNull($pureLogo);
        $this->assertSame('png_indexed', $pureLogo['type']);
        $this->assertSame(1024, $pureLogo['width']);

        $emptyPdf = $pdfService->generate(collect(), 2026, 'Konsolidasi Seluruh Unit Kerja ITPLN (2026)', true);
        $this->assertStringStartsWith('%PDF-1.4', $emptyPdf);
        $this->assertStringEndsWith('%%EOF', $emptyPdf);
        $this->assertGreaterThan(30000, strlen($emptyPdf));
        $this->assertStringContainsString('/Indexed /DeviceRGB', $emptyPdf);

        // Halaman cetak PDF tidak lagi otomatis memblokir tab dengan setTimeout window.print()
        $printHtml = $this->actingAs($admin)->get(route('risks.pdf'))->assertOk();
        $printHtml->assertSee('download="report-risk-register-itpln-2026.pdf"', false)
            ->assertDontSee('setTimeout(function () { window.print(); }', false);

        // BUG-4C: Seluruh modal konfirmasi hapus dibungkus <template x-if> agar tidak tertinggal di DOM
        $this->actingAs($bpsrUser)->get(route('risks.index'))
            ->assertOk()
            ->assertSee('<template x-if="deleteModal.open">', false)
            ->assertSee('errorFor(\'evidence_file\')', false);
        $this->actingAs($admin)->get(route('admin.announcements.index'))
            ->assertOk()
            ->assertSee('<template x-if="deleteModal.open">', false);
        $this->actingAs($admin)->get(route('admin.governance.index'))
            ->assertOk()
            ->assertSee('<template x-if="deleteModal.open">', false);
        $this->actingAs($admin)->get(route('admin.risk-units.index'))
            ->assertOk()
            ->assertSee('<template x-if="deleteModal.open">', false);
        $this->actingAs($admin)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('<template x-if="deleteNotifModal.open">', false);

        // m9: Kartu login berada di urutan DOM pertama sebelum hero dan memakai aturan layar pendek 540px
        auth()->logout();
        $loginHtml = (string) $this->get('/login')->assertOk()->getContent();
        $this->assertStringContainsString('login-fields-grid', $loginHtml);
        $this->assertStringContainsString('max-height: 540px', $loginHtml);
        $this->assertLessThan(strpos($loginHtml, 'id="site-title"'), strpos($loginHtml, 'id="login-card"'));
    }

    public function test_batch6_all_six_minors_session_poll_monitoring_txt_password_reset_and_wizard_reset(): void
    {
        \Illuminate\Support\Facades\Storage::fake(config('filesystems.evidence_disk', 'public'));
        $admin = $this->createAdmin();
        [$fketUser, $fket] = $this->createUnitUser('FKET');
        $cat = RiskCategory::where('code', 'KR-01')->firstOrFail();

        // MINOR 1: Polling /notifications/poll saat guest harus 401 JSON tanpa Set-Cookie (tidak menimpa cookie CSRF /login)
        $guestPoll = $this->get(route('notifications.poll'));
        $guestPoll->assertStatus(401)
            ->assertJson(['authenticated' => false, 'unread_count' => 0]);
        $this->assertSame([], $guestPoll->headers->getCookies(), 'Guest 401 poll tidak boleh mengirim Set-Cookie.');

        // MINOR 1: Polling /notifications/poll saat login harus mempertahankan flash session (reflash)
        $this->actingAs($admin)
            ->withSession(['ok' => 'Pesan uji flash tetap aman'])
            ->get(route('notifications.poll'))
            ->assertOk();
        $this->assertSame('Pesan uji flash tetap aman', session('ok'));

        // MINOR 1: Logout langsung redirect ke /login dalam 1 hop
        $this->actingAs($admin)
            ->post('/logout')
            ->assertRedirect(route('login'));

        // MINOR 4: Password salah pada akun terdaftar & email tidak dikenal sama-sama redirect langsung ke /login dengan banner alert generik
        $wrongPassResp = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'PasswordSalah#999',
        ]);
        $wrongPassResp->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->followingRedirects()
            ->post('/login', [
                'email' => $admin->email,
                'password' => 'PasswordSalah#999',
            ])
            ->assertOk()
            ->assertSee('role="alert"', false)
            ->assertSee('Email atau kata sandi tidak sesuai dengan catatan sistem.');

        $this->followingRedirects()
            ->post('/login', [
                'email' => 'akun.tidak.ada@itpln.test',
                'password' => 'PasswordSalah#999',
            ])
            ->assertOk()
            ->assertSee('role="alert"', false)
            ->assertSee('Email atau kata sandi tidak sesuai dengan catatan sistem.');

        // MINOR 2: Upload .txt pada Berkas Utama di Tab II Monitoring tetap di Tab II dengan banner error jelas dan tidak membuka wizard Tab I
        $period = RiskPeriod::where('year', 2026)->firstOrFail();
        $risk = Risk::create([
            'risk_period_id' => $period->id,
            'risk_unit_id' => $fket->id,
            'user_id' => $fketUser->id,
            'code' => 'ITPLN-2026-KR-01-FKET-01',
            'ss_code' => 'SS 01',
            'sk_code' => 'SS01-SK01',
            'objective_code' => 'SS01-SK01',
            'objective' => 'Peningkatan mutu pembelajaran FKET',
            'kpi_indicator' => 'Ketercapaian target >= 95%',
            'work_program' => 'Program Kerja FKET 2026',
            'event' => 'Risiko Uji Batch 6 Monitoring Tab II',
            'category' => $cat->name,
            'risk_category_id' => $cat->id,
            'cause' => 'Dokumentasi belum lengkap',
            'source' => 'Internal',
            'impact_desc' => 'Validasi tertunda',
            'owner' => 'Dekan FKET',
            'related_unit' => 'Internal Unit Sendiri',
            'li' => 3,
            'ii' => 3,
            'control' => 'SOP pemeriksaan berkala',
            'lr' => 2,
            'ir' => 2,
            'option' => 'Reducing',
            'action' => 'Penerapan checklist verifikasi',
            'pic' => 'Dekan FKET',
            'start_date' => '2026-01-15',
            'due' => '2026-12-15',
            'status' => Risk::STATUS_NOT_STARTED,
            'lt' => 1,
            'it' => 2,
            'review_status' => Risk::REVIEW_PENDING,
        ]);

        SystemNotification::create([
            'for_admin' => true,
            'sender_id' => $fketUser->id,
            'risk_id' => $risk->id,
            'type' => 'risk_submitted',
            'requires_action' => true,
            'title' => 'Pengajuan Uji Batch 6',
            'message' => 'Pengajuan uji untuk verifikasi pembersihan notifikasi saat risiko dihapus.',
            'action_url' => route('risks.index'),
        ]);

        $txtEvidence = \Illuminate\Http\UploadedFile::fake()->createWithContent('dokumen_salah.txt', 'Teks biasa bukan PDF/Office.');
        $monResp = $this->actingAs($fketUser)->post(route('risks.monitoring.update', $risk), [
            'status' => Risk::STATUS_ON_GOING,
            'realization_pct' => 40,
            'evidence_file' => $txtEvidence,
        ]);

        $monResp->assertRedirect(route('risks.index', ['period_year' => 2026, 'view_tab' => 'monitoring']))
            ->assertSessionHasErrors('evidence_file')
            ->assertSessionHas('error_context', 'monitoring')
            ->assertSessionHas('error_risk_id', $risk->id);

        $monFollow = $this->actingAs($fketUser)
            ->followingRedirects()
            ->post(route('risks.monitoring.update', $risk), [
                'status' => Risk::STATUS_ON_GOING,
                'realization_pct' => 40,
                'evidence_file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('dokumen_salah2.txt', 'Teks biasa'),
            ]);
        $monFollow->assertOk()
            ->assertSee('role="alert"', false)
            ->assertSee(\App\Support\EvidenceUploadValidator::FORMAT_ERROR_MESSAGE)
            ->assertSee("mainTab: 'monitoring'", false)
            ->assertSee('formOpen: false', false);

        // MINOR 3: Reset password Akun Unit dengan konfirmasi tidak cocok menampilkan banner jelas dan tidak mengubah sandi lama
        $originalHash = $fketUser->password;
        $resetResp = $this->actingAs($admin)->put(route('admin.accounts.password.reset', $fketUser), [
            'password' => 'SandiBaru#2026!',
            'password_confirmation' => 'SandiBeda#2026!',
            'page' => '2',
        ]);
        $resetResp->assertRedirect(route('admin.accounts.index', ['page' => '2']))
            ->assertSessionHasErrors('password')
            ->assertSessionHas('password_reset_error_user_id', $fketUser->id)
            ->assertSessionHas('password_reset_error_message', 'Konfirmasi kata sandi tidak cocok.');
        $this->assertSame($originalHash, $fketUser->fresh()->password);

        $this->actingAs($admin)
            ->followingRedirects()
            ->put(route('admin.accounts.password.reset', $fketUser), [
                'password' => 'SandiBaru#2026!',
                'password_confirmation' => 'SandiBeda#2026!',
            ])
            ->assertOk()
            ->assertSee('role="alert"', false)
            ->assertSee('Konfirmasi kata sandi tidak cocok.');

        // MINOR 5 & MINOR 6: Reset state wizard pada Batalkan, layout ringkas 845px (<details> + grid-cols-2 sm:grid-cols-4)
        $this->actingAs($fketUser)->get(route('risks.index'))
            ->assertOk()
            ->assertSee('resetWizard()', false)
            ->assertSee('open-fresh-risk-wizard', false)
            ->assertSee('cleanDefaults', false)
            ->assertSee('<details', false)
            ->assertSee('grid-cols-2 gap-1.5 sm:grid-cols-4', false);

        // Pembersihan notifikasi yatim saat risiko (draf/revisi) dihapus
        $risk->update(['review_status' => Risk::REVIEW_DRAFT]);
        $this->assertSame(1, SystemNotification::where('risk_id', $risk->id)->count());
        $this->actingAs($fketUser)->delete(route('risks.destroy', $risk))
            ->assertRedirect();
        $this->assertDatabaseMissing('risks', ['id' => $risk->id]);
        $this->assertSame(0, SystemNotification::where('risk_id', $risk->id)->count());
    }

    public function test_batch7_bug5a_edit_prefill_ssr_and_json_config_approver_editable_and_845px_compact_header(): void
    {
        \Illuminate\Support\Facades\Storage::fake(config('filesystems.evidence_disk', 'public'));
        [$bpsrUser, $bpsr] = $this->createUnitUser('BPSR');
        $cat = RiskCategory::where('code', 'KR-03')->firstOrFail();
        $obj = RiskObjective::where('ss_code', 'SS-02')->firstOrFail();

        $minimalPdf = "%PDF-1.4\n1 0 obj<<>>endobj\n2 0 obj<< /Type /Catalog /Pages 3 0 R >>endobj\n3 0 obj<< /Type /Pages /Kids [4 0 R] /Count 1 >>endobj\n4 0 obj<< /Type /Page /Parent 3 0 R /MediaBox [0 0 200 200] >>endobj\n%%EOF\n";
        $pdfUpload = \Illuminate\Http\UploadedFile::fake()->createWithContent('QA7_Bukti_Edit.pdf', $minimalPdf);

        // MINOR BARU: Pastikan kolom penyetuju pada halaman buat baru bertipe text dan dapat diisi
        $createHtml = (string) $this->actingAs($bpsrUser)->get(route('risks.index'))->assertOk()->getContent();
        $this->assertStringContainsString('id="f_approved_by_name" type="text" name="approved_by_name"', $createHtml);
        $this->assertStringContainsString('Ekspor / PDF', $createHtml);
        $this->assertStringContainsString('h-14 max-w-7xl', $createHtml);

        $payload = [
            'period_year' => 2026,
            'risk_unit_id' => $bpsr->id,
            'risk_objective_id' => $obj->id,
            'ss_code' => $obj->ss_code,
            'sk_code' => $obj->sk_code,
            'objective_code' => $obj->sk_code,
            'objective' => $obj->name,
            'kpi_indicator' => 'Indikator uji "Batch 7" >= 95%',
            'work_program' => "Program Kerja Batch 7\nBaris Kedua RKA",
            'event' => 'Peristiwa Risiko Uji Batch 7 "Eksternal" & \'Kutip\'',
            'risk_category_id' => $cat->id,
            'cause' => 'Akar penyebab eksternal Batch 7',
            'source' => 'Eksternal',
            'impact_desc' => 'Dampak layanan eksternal Batch 7',
            'owner' => 'Kepala Bagian BPSR',
            'related_unit' => 'Mitra Eksternal / Regulator / PLN Group',
            'raci_r' => 'Koordinator Perencanaan BPSR',
            'raci_a' => 'Kepala Bagian BPSR',
            'raci_c' => 'SPI',
            'raci_i' => 'Rektorat',
            'li' => 4,
            'ii' => 5,
            'control_availability' => 'Ada (Informal)',
            'control_adequacy' => 'Belum Memadai',
            'control_execution' => 75,
            'control' => 'SOP Kontrol Uji Batch 7 Lengkap',
            'lr' => 2,
            'ir' => 4,
            'option' => 'Avoiding',
            'action' => 'Rencana perlakuan Avoiding Batch 7',
            'mitigation_actions' => [
                ['id' => null, 'description' => 'Butir mitigasi Batch 7 #1'],
            ],
            'pic' => 'Kepala Bagian BPSR',
            'start_date' => '2026-03-01',
            'due' => '2026-11-30',
            'monitoring_media' => 'Dashboard Monitoring Bulanan',
            'monitoring_frequency' => 'Bulanan',
            'status' => Risk::STATUS_ON_GOING,
            'lt' => 1,
            'it' => 2,
            'approved_by_name' => 'Dr. Uji Penyetuju BPSR',
            'approved_at' => '2026-12-08',
            'evidence_file' => $pdfUpload,
        ];

        $this->actingAs($bpsrUser)
            ->post(route('risks.store'), $payload)
            ->assertRedirect()
            ->assertSessionHas('ok');

        $saved = Risk::where('event', $payload['event'])->firstOrFail();
        $this->assertSame('Dr. Uji Penyetuju BPSR', $saved->approved_by_name);
        $this->assertSame('2026-12-08', $saved->approved_at?->format('Y-m-d'));

        // Pastikan detail Buku Unit menampilkan kolom pengesahan unit
        $this->actingAs($bpsrUser)->get(route('risks.index'))
            ->assertOk()
            ->assertSee('21. Pengesahan Unit:')
            ->assertSee('Dr. Uji Penyetuju BPSR')
            ->assertSee('08/12/2026');

        // Meskipun sasaran dinonaktifkan kemudian, halaman Edit tetap memuat sasaran milik risiko ini
        $obj->update(['is_active' => false]);

        $editHtml = (string) $this->actingAs($bpsrUser)
            ->get(route('risks.edit', $saved))
            ->assertOk()
            ->getContent();

        // BUG-5A: Konfigurasi dipisah ke JSON script bersih dan form edit memakai x-data ringkas
        $this->assertStringContainsString('x-data="riskWizard(\'risk-wizard-config\')"', $editHtml);
        $this->assertMatchesRegularExpression('/<script type="application\/json" id="risk-wizard-config">([\s\S]*?)<\/script>/', $editHtml);
        preg_match('/<script type="application\/json" id="risk-wizard-config">([\s\S]*?)<\/script>/', $editHtml, $jsonMatch);
        $config = json_decode($jsonMatch[1], true, 512, JSON_THROW_ON_ERROR);

        $this->assertTrue($config['editing']);
        $this->assertSame($obj->ss_code, $config['values']['ssCode']);
        $this->assertSame($obj->sk_code, $config['values']['skCode']);
        $this->assertSame((string) $cat->id, (string) $config['values']['riskCategoryId']);
        $this->assertSame('Eksternal', $config['values']['source']);
        $this->assertSame(4, $config['values']['li']);
        $this->assertSame(5, $config['values']['ii']);
        $this->assertSame(2, $config['values']['lr']);
        $this->assertSame(4, $config['values']['ir']);
        $this->assertSame(1, $config['values']['lt']);
        $this->assertSame(2, $config['values']['it']);
        $this->assertSame('Avoiding', $config['values']['option']);
        $this->assertSame('Bulanan', $config['values']['monitoringFrequency']);
        $this->assertSame(Risk::STATUS_ON_GOING, $config['values']['status']);
        $this->assertSame('2026-03-01', $config['values']['startDate']);
        $this->assertSame('2026-11-30', $config['values']['dueDate']);
        $this->assertSame('Dashboard Monitoring Bulanan', $config['values']['monitoringMedia']);
        $this->assertSame('Dr. Uji Penyetuju BPSR', $config['values']['approvedByName']);
        $this->assertSame('2026-12-08', $config['values']['approvedAt']);

        // BUG-5A: Verifikasi DOM HTML mentah (tanpa JS) sudah mengisi seluruh input, textarea, dan select tersimpan
        libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $editHtml);
        $xpath = new \DOMXPath($dom);

        $selectedVal = function (string $id) use ($xpath): ?string {
            $node = $xpath->query("//*[@id='{$id}']//option[@selected]")->item(0);
            return $node instanceof \DOMElement ? $node->getAttribute('value') : null;
        };
        $inputVal = function (string $id) use ($xpath): ?string {
            $node = $xpath->query("//*[@id='{$id}']")->item(0);
            if (! $node instanceof \DOMElement) {
                return null;
            }
            return strtolower($node->tagName) === 'textarea' ? $node->textContent : $node->getAttribute('value');
        };

        $this->assertSame($obj->ss_code, $selectedVal('f_ss_code'));
        $this->assertSame($obj->sk_code, $selectedVal('f_sk_code'));
        $this->assertSame($payload['kpi_indicator'], $inputVal('f_kpi_indicator'));
        $this->assertSame($payload['work_program'], $inputVal('f_work_program'));
        $this->assertSame($payload['event'], $inputVal('f_event'));
        $this->assertSame((string) $cat->id, $selectedVal('f_risk_category_id'));
        $this->assertSame('Eksternal', $selectedVal('f_source'));
        $this->assertSame($payload['cause'], $inputVal('f_cause'));
        $this->assertSame($payload['impact_desc'], $inputVal('f_impact_desc'));
        $this->assertSame('Kepala Bagian BPSR', $inputVal('f_owner'));
        $this->assertSame('Mitra Eksternal / Regulator / PLN Group', $selectedVal('f_related_unit'));
        $this->assertSame('Koordinator Perencanaan BPSR', $selectedVal('f_raci_r'));
        $this->assertSame('4', $selectedVal('f_li'));
        $this->assertSame('5', $selectedVal('f_ii'));
        $this->assertSame('Ada (Informal)', $selectedVal('f_control_availability'));
        $this->assertSame('Belum Memadai', $selectedVal('f_control_adequacy'));
        $this->assertSame('75', $inputVal('f_control_execution'));
        $this->assertSame($payload['control'], $inputVal('f_control'));
        $this->assertSame('2', $selectedVal('f_lr'));
        $this->assertSame('4', $selectedVal('f_ir'));
        $this->assertSame('Avoiding', $selectedVal('f_option'));
        $this->assertSame($payload['action'], $inputVal('f_action_summary'));
        $this->assertSame('Kepala Bagian BPSR', $selectedVal('f_pic'));
        $this->assertSame(Risk::STATUS_ON_GOING, $selectedVal('f_status'));
        $this->assertSame('01/03/2026', $inputVal('f_start_date'));
        $this->assertSame('30/11/2026', $inputVal('f_due'));
        $this->assertSame('Dashboard Monitoring Bulanan', $inputVal('f_monitoring_media'));
        $this->assertSame('Bulanan', $selectedVal('f_monitoring_frequency'));
        $this->assertSame('1', $selectedVal('f_lt'));
        $this->assertSame('2', $selectedVal('f_it'));
        $this->assertSame('Dr. Uji Penyetuju BPSR', $inputVal('f_approved_by_name'));
        $this->assertSame('08/12/2026', $inputVal('f_approved_at'));

        // Uji simpan ubah-satu-kolom memastikan seluruh nilai lain tetap utuh
        $updatePayload = $payload;
        unset($updatePayload['evidence_file']);
        $updatePayload['monitoring_media'] = 'Dashboard Monitoring Bulanan (Revisi 1 Kolom)';
        $this->actingAs($bpsrUser)
            ->put(route('risks.update', $saved), $updatePayload)
            ->assertRedirect()
            ->assertSessionHas('ok');

        $updated = $saved->fresh();
        $this->assertSame('Dashboard Monitoring Bulanan (Revisi 1 Kolom)', $updated->monitoring_media);
        $this->assertSame('Eksternal', $updated->source);
        $this->assertSame(4, (int) $updated->li);
        $this->assertSame(5, (int) $updated->ii);
        $this->assertSame(2, (int) $updated->lr);
        $this->assertSame(4, (int) $updated->ir);
        $this->assertSame(1, (int) $updated->lt);
        $this->assertSame(2, (int) $updated->it);
        $this->assertSame('Dr. Uji Penyetuju BPSR', $updated->approved_by_name);
    }

    public function test_batch8_no_phantom_error_banner_residual_appetite_pdf_2025_approved_filter_and_instant_notif_read(): void
    {
        $admin = $this->createAdmin();
        [$bpsrUser, $bpsr] = $this->createUnitUser('BPSR');
        $cat = RiskCategory::where('code', 'KR-01')->firstOrFail();
        $obj = RiskObjective::where('ss_code', 'SS-01')->firstOrFail();
        $period2026 = RiskPeriod::where('year', 2026)->firstOrFail();

        // Buat arsip periode 2025 bila belum ada di lingkungan sqlite test
        RiskPeriod::firstOrCreate(
            ['year' => 2025],
            [
                'name' => 'Arsip Periode Tahunan 2025',
                'status' => 'closed',
                'active_phase' => 'monitoring',
                'active_quarter' => 4,
                'is_active' => false,
            ]
        );

        // ANOMALI (a): Simpan risiko sukses tidak boleh menyisakan elemen "Periksa kembali isian formulir:" aktif di DOM
        $payload = [
            'period_year' => 2026,
            'risk_unit_id' => $bpsr->id,
            'risk_objective_id' => $obj->id,
            'ss_code' => $obj->ss_code,
            'sk_code' => $obj->sk_code,
            'objective_code' => $obj->sk_code,
            'objective' => $obj->name,
            'kpi_indicator' => 'Indikator uji Batch 8',
            'work_program' => 'Program Kerja Batch 8',
            'event' => 'Risiko Uji Batch 8 Disetujui',
            'risk_category_id' => $cat->id,
            'cause' => 'Penyebab uji Batch 8',
            'source' => 'Internal',
            'impact_desc' => 'Dampak uji Batch 8',
            'owner' => 'Kepala Bagian BPSR',
            'related_unit' => 'Internal Unit Sendiri',
            'raci_r' => 'Staf BPSR',
            'raci_a' => 'Kepala Bagian BPSR',
            'raci_c' => 'Admin Risiko',
            'raci_i' => 'Rektorat',
            'li' => 4,
            'ii' => 5,
            'control_availability' => 'Ada (Formal)',
            'control_adequacy' => 'Memadai',
            'control_execution' => 100,
            'control' => 'SOP uji Batch 8',
            'lr' => 2,
            'ir' => 4,
            'option' => 'Reducing',
            'action' => 'Tindakan uji Batch 8',
            'pic' => 'Kepala Bagian BPSR',
            'start_date' => '2026-01-15',
            'due' => '2026-12-15',
            'monitoring_media' => 'Laporan Bulanan',
            'monitoring_frequency' => 'Bulanan',
            'status' => Risk::STATUS_NOT_STARTED,
            'lt' => 1,
            'it' => 2,
        ];

        $afterSaveHtml = (string) $this->actingAs($bpsrUser)
            ->followingRedirects()
            ->post(route('risks.store'), $payload)
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('berhasil disimpan', $afterSaveHtml);
        // Banner client-side dibungkus <template x-if> sehingga tidak merender div role="alert" kosong di DOM
        $this->assertStringContainsString('<template x-if="monitoringClientError">', $afterSaveHtml);
        $this->assertStringNotContainsString('Periksa kembali isian formulir: <span', $afterSaveHtml);

        $approvedRisk = Risk::where('event', 'Risiko Uji Batch 8 Disetujui')->firstOrFail();

        // ANOMALI (b): Form Edit menampilkan teks lengkap Appetite residual (tanpa "()" terpotong)
        $editHtml = (string) $this->actingAs($bpsrUser)
            ->get(route('risks.edit', $approvedRisk))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('id="f_residual_appetite_badge"', $editHtml);
        $this->assertStringContainsString('Moderat (Dalam Appetite)', $editHtml);
        $this->assertStringContainsString('<template x-if="!requiresResidual()">', $editHtml);

        // SEBAGIAN (2): Admin menyetujui risiko, lalu filter review_status=Disetujui & Menunggu Review bekerja presisi untuk BPSR dan Admin
        $pendingRisk = Risk::create([
            'risk_period_id' => $period2026->id,
            'risk_unit_id' => $bpsr->id,
            'user_id' => $bpsrUser->id,
            'code' => '2026-KR-01-BPSR-98',
            'ss_code' => 'SS 01',
            'sk_code' => 'SS01-SK01',
            'objective_code' => 'SS01-SK01',
            'objective' => $obj->name,
            'kpi_indicator' => 'Indikator pending',
            'work_program' => 'Program pending',
            'event' => 'Risiko Uji Batch 8 Menunggu Review',
            'category' => $cat->name,
            'risk_category_id' => $cat->id,
            'cause' => 'Penyebab pending',
            'source' => 'Internal',
            'impact_desc' => 'Dampak pending',
            'owner' => 'Kepala Bagian BPSR',
            'related_unit' => 'Internal Unit Sendiri',
            'li' => 3,
            'ii' => 3,
            'control' => 'SOP pending',
            'lr' => 2,
            'ir' => 2,
            'option' => 'Reducing',
            'action' => 'Mitigasi pending',
            'pic' => 'Kepala Bagian BPSR',
            'start_date' => '2026-01-15',
            'due' => '2026-12-15',
            'status' => Risk::STATUS_NOT_STARTED,
            'lt' => 1,
            'it' => 1,
            'review_status' => Risk::REVIEW_PENDING,
        ]);

        $this->actingAs($bpsrUser)
            ->post(route('risks.submit-to-admin'), ['period_year' => 2026])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('risks.review', $approvedRisk), [
                'review_status' => Risk::REVIEW_APPROVED,
            ])
            ->assertRedirect();
        $this->assertSame(Risk::REVIEW_APPROVED, $approvedRisk->fresh()->review_status);

        // Filter Disetujui (BPSR)
        $this->actingAs($bpsrUser)
            ->get(route('risks.index', ['period_year' => 2026, 'review_status' => Risk::REVIEW_APPROVED]))
            ->assertOk()
            ->assertSee('Risiko Uji Batch 8 Disetujui')
            ->assertDontSee('Risiko Uji Batch 8 Menunggu Review');

        // Filter Menunggu Review (BPSR)
        $this->actingAs($bpsrUser)
            ->get(route('risks.index', ['period_year' => 2026, 'review_status' => Risk::REVIEW_PENDING]))
            ->assertOk()
            ->assertSee('Risiko Uji Batch 8 Menunggu Review')
            ->assertDontSee('Risiko Uji Batch 8 Disetujui');

        // Filter Disetujui (Admin)
        $this->actingAs($admin)
            ->get(route('risks.index', ['period_year' => 2026, 'review_status' => Risk::REVIEW_APPROVED]))
            ->assertOk()
            ->assertSee('Risiko Uji Batch 8 Disetujui')
            ->assertDontSee('Risiko Uji Batch 8 Menunggu Review');

        // SEBAGIAN (1): Export PDF 2025 bekerja penuh untuk Admin & Unit (BPSR), serta sidebar & tombol menampilkan tahun 2025
        $dash2025Html = (string) $this->actingAs($bpsrUser)
            ->get(route('dashboard', ['period_year' => 2025]))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Unduh PDF 2025 (.pdf)', $dash2025Html);
        $this->assertStringContainsString('period_year=2025', $dash2025Html);

        foreach ([$bpsrUser, $admin] as $actor) {
            $pdf2025 = $this->actingAs($actor)
                ->get(route('risks.pdf.download', ['period_year' => 2025]))
                ->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $pdf2025->headers->get('Content-Type'));
            $this->assertStringContainsString('report-risk-register-itpln-2025.pdf', (string) $pdf2025->headers->get('Content-Disposition'));
            $this->assertStringStartsWith('%PDF-1.4', (string) $pdf2025->getContent());
            $this->assertStringEndsWith('%%EOF', (string) $pdf2025->getContent());
        }

        // ANOMALI (c): Endpoint markRead JSON langsung memperbarui read_at & mengembalikan unread_count akurat
        $infoNotif = SystemNotification::create([
            'recipient_risk_unit_id' => $bpsr->id,
            'for_admin' => false,
            'sender_id' => $admin->id,
            'type' => 'direct_notice',
            'requires_action' => false,
            'title' => 'Info Uji Batch 8',
            'message' => 'Uji tandai dibaca cepat.',
            'action_url' => route('dashboard'),
        ]);

        $this->actingAs($bpsrUser)
            ->postJson(route('notifications.read', $infoNotif))
            ->assertOk()
            ->assertJson(['ok' => true]);
        $this->assertNotNull($infoNotif->fresh()->read_at);
    }

    public function test_batch9_dashboard_freshness_editable_mitigation_items_custom_dates_and_drilldowns(): void
    {
        $admin = $this->createAdmin();
        [$bpsrUser, $bpsr] = $this->createUnitUser('BPSR');
        $cat = RiskCategory::where('code', 'KR-01')->firstOrFail();
        $obj = RiskObjective::where('ss_code', 'SS-01')->firstOrFail();
        $period2026 = RiskPeriod::where('year', 2026)->firstOrFail();

        // MINOR BARU 1: Guest endpoint freshness harus 401 tanpa Set-Cookie agar tidak memicu 419
        $guestFresh = $this->getJson(route('dashboard.freshness', ['period_year' => 2026]));
        $guestFresh->assertStatus(401)->assertJson(['authenticated' => false]);
        $this->assertEmpty($guestFresh->headers->getCookies());

        // Admin membuka Dashboard sebelum ada data (0 entri) dan mencatat signature awal
        $adminDashHtml = (string) $this->actingAs($admin)
            ->get(route('dashboard', ['period_year' => 2026]))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('dashboardFreshness', $adminDashHtml);
        preg_match('/data-dashboard-signature="([^"]+)"/', $adminDashHtml, $sigMatch);
        $initialSig = $sigMatch[1] ?? '';
        $this->assertNotSame('', $initialSig);

        $freshBefore = $this->actingAs($admin)
            ->getJson(route('dashboard.freshness', ['period_year' => 2026]))
            ->assertOk()
            ->assertJson([
                'authenticated' => true,
                'signature' => $initialSig,
                'total_risks' => 0,
                'period_year' => 2026,
            ]);
        $this->assertSame($initialSig, $freshBefore->json('signature'));

        // CATATAN PENGUJIAN + MINOR BARU 2: Simpan risiko dengan tanggal khas dd/mm/yyyy dan 2 butir mitigasi
        $payload = [
            'period_year' => 2026,
            'risk_unit_id' => $bpsr->id,
            'risk_objective_id' => $obj->id,
            'ss_code' => $obj->ss_code,
            'sk_code' => $obj->sk_code,
            'objective_code' => $obj->sk_code,
            'objective' => $obj->name,
            'kpi_indicator' => 'Indikator Batch 9',
            'work_program' => 'Program Kerja Batch 9',
            'event' => 'Risiko Uji Batch 9 Custom Date & Mitigasi',
            'risk_category_id' => $cat->id,
            'cause' => 'Penyebab uji Batch 9',
            'source' => 'Eksternal',
            'impact_desc' => 'Dampak uji Batch 9',
            'owner' => 'Kepala Bagian BPSR',
            'related_unit' => 'Internal Unit Sendiri',
            'raci_r' => 'Staf BPSR',
            'raci_a' => 'Kepala Bagian BPSR',
            'raci_c' => 'Admin Risiko',
            'raci_i' => 'Rektorat',
            'li' => 4,
            'ii' => 5,
            'control_availability' => 'Ada (Formal)',
            'control_adequacy' => 'Memadai',
            'control_execution' => 80,
            'control' => 'SOP uji Batch 9',
            'lr' => 4,
            'ir' => 4,
            'option' => 'Reducing',
            'action' => '',
            'mitigation_actions' => [
                ['description' => 'Butir mitigasi awal satu'],
                ['description' => 'Butir mitigasi awal dua'],
            ],
            'pic' => 'Kepala Bagian BPSR',
            'start_date' => '05/03/2026',
            'due' => '20/10/2026',
            'monitoring_media' => 'Laporan Bulanan',
            'monitoring_frequency' => 'Bulanan',
            'status' => Risk::STATUS_ON_GOING,
            'lt' => 2,
            'it' => 2,
            'approved_by_name' => 'Dr. Pimpinan BPSR',
            'approved_at' => '10/12/2026',
        ];

        $this->actingAs($bpsrUser)
            ->post(route('risks.store'), $payload)
            ->assertRedirect()
            ->assertSessionHas('ok');

        $saved = Risk::where('event', 'Risiko Uji Batch 9 Custom Date & Mitigasi')->firstOrFail();
        $this->assertSame('2026-03-05', $saved->start_date?->format('Y-m-d'));
        $this->assertSame('2026-10-20', $saved->due?->format('Y-m-d'));
        $this->assertSame('2026-12-10', $saved->approved_at?->format('Y-m-d'));
        $this->assertSame(['Butir mitigasi awal satu', 'Butir mitigasi awal dua'], $saved->mitigationActions()->pluck('description')->all());

        $this->actingAs($bpsrUser)->post(route('risks.submit-to-admin'), ['period_year' => 2026])->assertRedirect();

        // MINOR BARU 1: Signature freshness Admin HARUS berubah setelah unit mengirim risiko ke Admin
        $freshAfterCreate = $this->actingAs($admin)
            ->getJson(route('dashboard.freshness', ['period_year' => 2026]))
            ->assertOk()
            ->assertJson([
                'authenticated' => true,
                'total_risks' => 1,
            ]);
        $this->assertNotSame($initialSig, $freshAfterCreate->json('signature'));

        // Admin mengembalikan untuk revisi agar form Edit terbuka kembali untuk uji edit langsung
        $this->actingAs($admin)->post(route('risks.review', $saved), [
            'review_status' => Risk::REVIEW_REVISION,
            'review_note' => 'Uji revisi Batch 9',
        ])->assertRedirect();

        // MINOR BARU 2: Form Edit menampilkan penanda "Dapat Diedit", atribut aksesibel 14B, dan tanggal dd/mm/yyyy
        $editHtml = (string) $this->actingAs($bpsrUser)
            ->get(route('risks.edit', $saved))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Dapat Diedit', $editHtml);
        $this->assertStringContainsString('f_mitigation_action_', $editHtml);
        $this->assertStringContainsString('Butir mitigasi awal satu', $editHtml);
        $this->assertStringContainsString('Butir mitigasi awal dua', $editHtml);
        $this->assertStringContainsString('value="05/03/2026"', $editHtml);
        $this->assertStringContainsString('value="20/10/2026"', $editHtml);
        $this->assertStringContainsString('value="10/12/2026"', $editHtml);

        // Uji edit langsung butir mitigasi 14B (ubah butir #1 + tambah butir #3) dan tanggal baru dd/mm/yyyy
        $existingActions = $saved->mitigationActions()->orderBy('sort_order')->get();
        $updatePayload = $payload;
        $updatePayload['action'] = $saved->action;
        $updatePayload['mitigation_actions'] = [
            ['id' => $existingActions[0]->id, 'description' => 'Butir mitigasi satu REVISI'],
            ['id' => $existingActions[1]->id, 'description' => 'Butir mitigasi awal dua'],
            ['id' => null, 'description' => 'Butir mitigasi baru tiga'],
        ];
        $updatePayload['start_date'] = '12/04/2026';
        $updatePayload['due'] = '25/11/2026';

        $this->actingAs($bpsrUser)
            ->put(route('risks.update', $saved), $updatePayload)
            ->assertRedirect()
            ->assertSessionHas('ok');

        $saved->refresh();
        $this->assertSame('2026-04-12', $saved->start_date?->format('Y-m-d'));
        $this->assertSame('2026-11-25', $saved->due?->format('Y-m-d'));
        $this->assertSame(
            ['Butir mitigasi satu REVISI', 'Butir mitigasi awal dua', 'Butir mitigasi baru tiga'],
            $saved->mitigationActions()->orderBy('sort_order')->pluck('description')->all()
        );
        $this->assertStringContainsString('Butir mitigasi satu REVISI', (string) $saved->action);
        $this->assertStringContainsString('Butir mitigasi baru tiga', (string) $saved->action);

        // SEBAGIAN kecil: Drill-down overdue, appetite outside, dan Gantt 12 bulan untuk Admin & BPSR
        $overdueRisk = Risk::create([
            'risk_period_id' => $period2026->id,
            'risk_unit_id' => $bpsr->id,
            'user_id' => $bpsrUser->id,
            'code' => '2026-KR-01-BPSR-97',
            'ss_code' => 'SS 01',
            'sk_code' => 'SS01-SK01',
            'objective_code' => 'SS01-SK01',
            'objective' => $obj->name,
            'kpi_indicator' => 'Indikator overdue',
            'work_program' => 'Program overdue',
            'event' => 'Risiko Uji Overdue Batch 9',
            'category' => $cat->sort_order ?: 1,
            'risk_category_id' => $cat->id,
            'cause' => 'Penyebab overdue',
            'source' => 'Internal',
            'impact_desc' => 'Dampak overdue',
            'owner' => 'Kepala Bagian BPSR',
            'related_unit' => 'Internal Unit Sendiri',
            'li' => 4,
            'ii' => 4,
            'control' => 'SOP overdue',
            'lr' => 2,
            'ir' => 2,
            'option' => 'Reducing',
            'action' => 'Mitigasi overdue',
            'pic' => 'Kepala Bagian BPSR',
            'start_date' => today()->subMonths(2)->toDateString(),
            'due' => today()->subDays(3)->toDateString(),
            'status' => Risk::STATUS_ON_GOING,
            'lt' => 1,
            'it' => 1,
            'review_status' => Risk::REVIEW_PENDING,
        ]);

        // Pastikan $saved punya target masa depan dan berstatus terkirim agar terlihat Admin & tidak ikut overdue
        $saved->update([
            'review_status' => Risk::REVIEW_PENDING,
            'due' => today()->addMonths(4)->toDateString(),
            'next_review_date' => today()->addMonths(2)->toDateString(),
        ]);

        foreach ([$bpsrUser, $admin] as $actor) {
            // Overdue drill-down
            $this->actingAs($actor)
                ->get(route('risks.index', ['period_year' => 2026, 'monitoring' => 'overdue']))
                ->assertOk()
                ->assertSee('Jadwal Target Terlambat (Overdue)')
                ->assertSee('id="row-' . $overdueRisk->code . '"', false)
                ->assertDontSee('id="row-' . $saved->code . '"', false);

            // Outside appetite drill-down ($saved lr=4, ir=4 = Ekstrem luar appetite; $overdueRisk lr=2, ir=2 = dalam appetite)
            $this->actingAs($actor)
                ->get(route('risks.index', ['period_year' => 2026, 'appetite' => 'outside']))
                ->assertOk()
                ->assertSee('Di Luar Batas Risk Appetite')
                ->assertSee('id="row-' . $saved->code . '"', false)
                ->assertDontSee('id="row-' . $overdueRisk->code . '"', false);

            // Gantt 12 Bulan (Tab II Monitoring)
            $this->actingAs($actor)
                ->get(route('risks.index', ['period_year' => 2026, 'view_tab' => 'monitoring']))
                ->assertOk()
                ->assertSee('Monitoring &amp; Evaluasi Pelaksanaan Mitigasi Periode 2026', false)
                ->assertSee('Hanya baca di tab ini');
        }

        // Validasi tanggal tidak valid (31/02/2026) dan due < start_date ditolak bersih
        $saved->update(['review_status' => Risk::REVIEW_DRAFT]);
        $badDatePayload = $updatePayload;
        $badDatePayload['start_date'] = '31/02/2026';
        $this->actingAs($bpsrUser)
            ->put(route('risks.update', $saved), $badDatePayload)
            ->assertSessionHasErrors('start_date');

        $invertedDatePayload = $updatePayload;
        $invertedDatePayload['start_date'] = '20/11/2026';
        $invertedDatePayload['due'] = '01/05/2026';
        $this->actingAs($bpsrUser)
            ->put(route('risks.update', $saved), $invertedDatePayload)
            ->assertSessionHasErrors('due');
    }
}
