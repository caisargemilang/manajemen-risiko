<?php

namespace Tests\Feature;

use App\Models\Risk;
use App\Models\RiskCategory;
use App\Models\RiskPeriod;
use App\Models\RiskUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RiskWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_residual_scores_cannot_exceed_inherent_scores_when_creating_or_updating(): void
    {
        $unit = User::factory()->create();

        $this->actingAs($unit)
            ->post(route('risks.store'), $this->riskData(['li' => 4, 'ii' => 3, 'lr' => 5, 'ir' => 2]))
            ->assertSessionHasErrors(['lr']);

        $risk = $this->createRisk($unit, ['review_status' => Risk::REVIEW_DRAFT]);
        $this->actingAs($unit)
            ->put(route('risks.update', $risk), $this->riskData(['li' => 4, 'ii' => 3, 'lr' => 3, 'ir' => 4]))
            ->assertSessionHasErrors(['ir']);
    }

    public function test_action_pic_and_due_are_required_except_for_accepted_risks(): void
    {
        $unit = User::factory()->create();

        $this->actingAs($unit)
            ->post(route('risks.store'), $this->riskData([
                'option' => 'Mitigasi',
                'action' => '',
                'pic' => '',
                'due' => '',
            ]))
            ->assertSessionHasErrors(['action', 'pic', 'due']);

        $this->actingAs($unit)
            ->post(route('risks.store'), $this->riskData([
                'option' => 'Terima',
                'action' => '',
                'pic' => '',
                'due' => '',
            ]))
            ->assertRedirect(route('risks.index', ['period_year' => 2026]));

        $this->assertDatabaseHas('risks', [
            'user_id' => $unit->id,
            'option' => 'Accepting',
            'action' => null,
            'pic' => null,
            'due' => null,
        ]);
    }

    public function test_new_risk_code_uses_period_category_and_unit_code_without_collision(): void
    {
        $ftenUnit = RiskUnit::where('code', 'FTEN')->firstOrFail();
        $unit = User::factory()->create(['name' => $ftenUnit->name, 'risk_unit_id' => $ftenUnit->id]);
        $cat3 = RiskCategory::where('code', 'KR-03')->firstOrFail();

        $this->actingAs($unit)
            ->post(route('risks.store'), $this->riskData([
                'risk_category_id' => $cat3->id,
                'owner' => 'Dekan FTEN',
            ]))
            ->assertRedirect(route('risks.index', ['period_year' => 2026]));

        $this->assertDatabaseHas('risks', [
            'code' => '2026-KR-03-FTEN-01',
            'risk_category_id' => $cat3->id,
            'risk_unit_id' => $ftenUnit->id,
            'owner' => 'Dekan FTEN',
            'user_id' => $unit->id,
            'review_status' => Risk::REVIEW_DRAFT,
        ]);

        $this->actingAs($unit)
            ->post(route('risks.submit-to-admin'), ['period_year' => 2026])
            ->assertRedirect();

        $this->assertDatabaseHas('risks', [
            'code' => '2026-KR-03-FTEN-01',
            'review_status' => Risk::REVIEW_PENDING,
        ]);
    }

    public function test_deactivated_unit_cannot_submit_new_risks_but_existing_risk_retains_unit(): void
    {
        $unitModel = RiskUnit::query()->firstOrFail();
        $account = User::factory()->create(['risk_unit_id' => $unitModel->id]);
        $risk = $this->createRisk($account, ['risk_unit_id' => $unitModel->id, 'review_status' => Risk::REVIEW_DRAFT]);

        $unitModel->update(['is_active' => false]);

        $this->actingAs($account)
            ->put(route('risks.update', $risk), $this->riskData(['event' => 'Risiko lama diperbarui']))
            ->assertRedirect(route('risks.index', ['period_year' => 2026]));

        $this->assertDatabaseHas('risks', ['id' => $risk->id, 'risk_unit_id' => $unitModel->id, 'event' => 'Risiko lama diperbarui']);

        $this->post(route('risks.store'), $this->riskData())
            ->assertSessionHasErrors(['risk_unit_id']);
    }

    public function test_admin_can_filter_risks_by_owner_unit(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $firstUnit = RiskUnit::query()->firstOrFail();
        $secondUnit = RiskUnit::query()->skip(1)->firstOrFail();
        $acc1 = User::factory()->create(['risk_unit_id' => $firstUnit->id]);
        $acc2 = User::factory()->create(['risk_unit_id' => $secondUnit->id]);
        $this->createRisk($acc1, ['risk_unit_id' => $firstUnit->id, 'event' => 'Risiko milik unit pertama']);
        $this->createRisk($acc2, ['risk_unit_id' => $secondUnit->id, 'event' => 'Risiko milik unit kedua']);

        $this->actingAs($admin)
            ->get(route('risks.index', ['owner_unit_id' => $secondUnit->id]))
            ->assertOk()
            ->assertSee('Risiko milik unit kedua')
            ->assertDontSee('Risiko milik unit pertama');
    }

    public function test_only_admins_can_approve_reject_or_request_revision(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $unit = User::factory()->create();
        $risk = $this->createRisk($unit, ['lr' => 2, 'ir' => 2, 'review_status' => Risk::REVIEW_PENDING]);

        $this->actingAs($unit)
            ->post(route('risks.review', $risk), ['review_status' => Risk::REVIEW_APPROVED])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('risks.review', $risk), ['review_status' => Risk::REVIEW_REVISION])
            ->assertSessionHasErrors(['review_note']);

        $this->actingAs($admin)
            ->post(route('risks.review', $risk), ['review_status' => Risk::REVIEW_REJECTED])
            ->assertSessionHasErrors(['review_note']);

        $this->post(route('risks.review', $risk), [
            'review_status' => Risk::REVIEW_APPROVED,
        ])->assertRedirect(route('risks.index', ['period_year' => 2026]));

        $this->assertDatabaseHas('risks', [
            'id' => $risk->id,
            'review_status' => Risk::REVIEW_APPROVED,
            'reviewed_by' => $admin->id,
        ]);
    }

    public function test_approval_outside_risk_appetite_requires_a_justification(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $unitAccount = User::factory()->create();
        $risk = $this->createRisk($unitAccount, [
            'li' => 4,
            'ii' => 4,
            'lr' => 4,
            'ir' => 4,
            'review_status' => Risk::REVIEW_PENDING,
        ]);

        $this->actingAs($admin)
            ->post(route('risks.review', $risk), ['review_status' => Risk::REVIEW_APPROVED])
            ->assertSessionHasErrors(['review_note']);

        $this->post(route('risks.review', $risk), [
            'review_status' => Risk::REVIEW_APPROVED,
            'review_note' => 'Tindakan sementara berjalan dengan pemantauan pimpinan tiap minggu.',
        ])->assertRedirect(route('risks.index', ['period_year' => 2026]));

        $this->assertDatabaseHas('risks', [
            'id' => $risk->id,
            'review_status' => Risk::REVIEW_APPROVED,
            'review_note' => 'Tindakan sementara berjalan dengan pemantauan pimpinan tiap minggu.',
        ]);
    }

    public function test_requesting_revision_and_updating_risk_return_it_to_review_queue(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $unit = User::factory()->create();
        $risk = $this->createRisk($unit, ['review_status' => Risk::REVIEW_PENDING]);

        $this->actingAs($admin)
            ->post(route('risks.review', $risk), [
                'review_status' => Risk::REVIEW_REVISION,
                'review_note' => 'Jelaskan dampak terhadap layanan unit.',
            ])
            ->assertRedirect(route('risks.index', ['period_year' => 2026]));

        $this->actingAs($unit)
            ->put(route('risks.update', $risk), $this->riskData(['owner' => 'Kepala Subbagian Unit']))
            ->assertRedirect(route('risks.index', ['period_year' => 2026]));

        $this->assertDatabaseHas('risks', [
            'id' => $risk->id,
            'owner' => 'Kepala Subbagian Unit',
            'review_status' => Risk::REVIEW_DRAFT,
        ]);

        $this->actingAs($unit)
            ->post(route('risks.submit-to-admin'), ['period_year' => 2026])
            ->assertRedirect();

        $this->assertDatabaseHas('risks', [
            'id' => $risk->id,
            'owner' => 'Kepala Subbagian Unit',
            'review_status' => Risk::REVIEW_PENDING,
            'review_note' => null,
            'reviewed_by' => null,
        ]);
    }

    public function test_existing_control_is_required_and_status_is_limited_to_supported_values(): void
    {
        $unit = User::factory()->create();

        $this->actingAs($unit)
            ->post(route('risks.store'), $this->riskData(['control' => '']))
            ->assertSessionHasErrors(['control']);

        $this->actingAs($unit)
            ->post(route('risks.store'), $this->riskData(['status' => 'Ditunda']))
            ->assertSessionHasErrors(['status']);
    }

    public function test_risk_form_renders_the_alpine_wizard_and_moves_to_the_server_error_step(): void
    {
        $unit = User::factory()->create();

        $this->actingAs($unit)
            ->get(route('risks.index'))
            ->assertOk()
            ->assertSee("riskWizard('risk-wizard-config')", false)
            ->assertSee('id="risk-wizard-config"', false)
            ->assertSee('Matriks RACI')
            ->assertDontSee('1. Matriks RACI')
            ->assertSee('2. Unit Kerja')
            ->assertSee('Skor Risk After Mitigation')
            ->assertSee('+ Tambah Tindakan')
            ->assertSee('Selanjutnya');

        $this->from(route('risks.index'))
            ->post(route('risks.store'), $this->riskData(['li' => 4, 'ii' => 3, 'lr' => 5]))
            ->assertRedirect(route('risks.index'))
            ->assertSessionHasErrors(['lr']);

        $this->get(route('risks.index'))
            ->assertOk()
            ->assertSee('"initialStep":2', false)
            ->assertSee('Likelihood residual tidak boleh lebih besar dari likelihood inherent.');
    }

    public function test_official_org_2026_risk_units_are_seeded(): void
    {
        $this->assertSame(34, RiskUnit::query()->where('is_active', true)->count());
        $this->assertDatabaseHas('risk_units', ['name' => 'Fakultas Telematika Energi (FTEN)', 'is_active' => true]);
        $this->assertDatabaseHas('risk_units', ['name' => 'Pusat Perencanaan dan Pengembangan (PRP)', 'is_active' => true]);
        $this->assertDatabaseHas('risk_units', ['code' => 'BPSR', 'is_active' => true]);
        $this->assertDatabaseHas('risk_units', ['code' => 'BPK', 'is_active' => true]);
        $this->assertDatabaseHas('risk_units', ['code' => 'BPI', 'is_active' => true]);
    }

    public function test_catastrophic_impact_cell_1_5_is_outside_risk_appetite_per_sk6(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $unit = User::factory()->create();
        $risk = $this->createRisk($unit, [
            'li' => 2, 'ii' => 5,
            'lr' => 1, 'ir' => 5,
            'review_status' => Risk::REVIEW_PENDING,
        ]);

        $this->assertSame('Me', Risk::matrixCode(1, 5));
        $this->assertTrue(Risk::isOutsideAppetite(1, 5));

        $this->actingAs($admin)
            ->post(route('risks.review', $risk), ['review_status' => Risk::REVIEW_APPROVED])
            ->assertSessionHasErrors(['review_note']);
    }

    public function test_xlsx_report_and_blank_template_generate_valid_openxml_workbooks(): void
    {
        $unit = User::factory()->create();
        $this->createRisk($unit, [
            'event' => 'Gangguan pusat data kampus',
            'li' => 4, 'ii' => 4,
            'lr' => 3, 'ir' => 3,
            'lt' => 2, 'it' => 2,
        ]);

        $blankResponse = $this->actingAs($unit)->get(route('risks.template.excel', ['blank' => 1]));
        $blankResponse->assertOk();

        $tmpBlank = tempnam(sys_get_temp_dir(), 'test_blank_');
        file_put_contents($tmpBlank, $blankResponse->getContent());
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($tmpBlank) === true);
        $sheet1Xml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $workbookXml = (string) $zip->getFromName('xl/workbook.xml');
        $zip->close();
        @unlink($tmpBlank);

        $this->assertStringContainsString('2. EXISTING CONTROL (PENGENDALIAN YANG ADA)', $sheet1Xml);
        $this->assertStringContainsString('5. SKOR RISK AFTER MITIGATION', $sheet1Xml);
        $this->assertStringContainsString('1. Risk Register 1 dan 2', $workbookXml);
        $this->assertStringContainsString('2. Monitoring Risiko', $workbookXml);

        $exportResponse = $this->actingAs($unit)->get(route('risks.export.excel'));
        $exportResponse->assertOk();
        $tmpFilled = tempnam(sys_get_temp_dir(), 'test_filled_');
        file_put_contents($tmpFilled, $exportResponse->getContent());
        $this->assertTrue($zip->open($tmpFilled) === true);
        $filledSheet1 = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmpFilled);

        $this->assertStringContainsString('Gangguan pusat data kampus', $filledSheet1);
    }

    public function test_cetak_pdf_button_and_landscape_pdf_document_view_render_cleanly(): void
    {
        $unit = User::factory()->create();
        $this->createRisk($unit, [
            'event' => 'Dokumen Renstra terlambat disahkan',
            'li' => 3, 'ii' => 4,
            'lr' => 2, 'ir' => 3,
            'lt' => 1, 'it' => 2,
        ]);

        $this->actingAs($unit)
            ->get(route('risks.index'))
            ->assertOk()
            ->assertSee('Cetak PDF')
            ->assertDontSee('Cetak Kertas Kerja');

        $this->actingAs($unit)
            ->get(route('risks.pdf'))
            ->assertOk()
            ->assertSee('DOKUMEN KERTAS KERJA RISK REGISTER 1, RISK REGISTER 2 &amp; MONITORING', false)
            ->assertSee('size: A4 landscape', false)
            ->assertSee('FM-ITPLN-RR-2026')
            ->assertSee('Validasi Admin')
            ->assertDontSee('Validasi PRP')
            ->assertSee('Dokumen Renstra terlambat disahkan');
    }

    public function test_admin_can_filter_risks_by_category(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $unit = User::factory()->create();
        $this->createRisk($unit, ['category' => 1, 'risk_category_id' => RiskCategory::where('code', 'KR-01')->value('id'), 'event' => 'Risiko kategori strategis']);
        $this->createRisk($unit, ['category' => 2, 'risk_category_id' => RiskCategory::where('code', 'KR-02')->value('id'), 'event' => 'Risiko kategori akademik']);

        $this->actingAs($admin)
            ->get(route('risks.index', ['category' => 2]))
            ->assertOk()
            ->assertSee('Risiko kategori akademik')
            ->assertDontSee('Risiko kategori strategis');
    }

    public function test_appetite_filter_and_dashboard_priorities_use_the_same_matrix(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $account = User::factory()->create();
        $this->createRisk($account, ['event' => 'Gangguan jaringan prioritas', 'li' => 5, 'ii' => 2, 'lr' => 5, 'ir' => 2]);
        $this->createRisk($account, ['event' => 'Pemeliharaan server rutin', 'li' => 3, 'ii' => 3, 'lr' => 3, 'ir' => 3]);

        $this->actingAs($admin)
            ->get(route('risks.index', ['appetite' => 'outside']))
            ->assertOk()->assertSee('Gangguan jaringan prioritas')->assertDontSee('Pemeliharaan server rutin');
        $this->get(route('risks.index', ['appetite' => 'within']))
            ->assertOk()->assertSee('Pemeliharaan server rutin')->assertDontSee('Gangguan jaringan prioritas');
        $this->get(route('dashboard'))
            ->assertOk()->assertSee('Di luar appetite')->assertSee('Gangguan jaringan prioritas');
    }

    public function test_monitoring_filter_matches_dashboard(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $account = User::factory()->create();
        $this->createRisk($account, ['event' => 'Target terlambat', 'due' => today()->subDay(), 'status' => Risk::STATUS_NOT_STARTED]);
        $this->createRisk($account, ['event' => 'Tinjauan terlambat', 'next_review_date' => today()->subDay()]);
        $this->createRisk($account, ['event' => 'Tepat waktu', 'due' => today()->addDay()]);

        $this->actingAs($admin)
            ->get(route('risks.index', ['monitoring' => 'overdue']))
            ->assertOk()->assertSee('Target terlambat')->assertSee('Tinjauan terlambat')->assertDontSee('Tepat waktu');
        $this->get(route('dashboard'))->assertOk()->assertSee('data-count-up="2"', false);
    }

    public function test_only_admin_can_create_unit_accounts_and_reset_their_passwords(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $unit = User::factory()->create(['name' => 'Unit Lama']);
        $targetRiskUnit = RiskUnit::query()->firstOrFail();

        $this->actingAs($unit)
            ->get(route('admin.accounts.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.accounts.store'), [
                'risk_unit_id' => $targetRiskUnit->id,
                'name' => 'Admin Risiko Unit Baru',
                'email' => 'unit.baru@itpln.test',
                'password' => 'StrongPassword#2026',
                'password_confirmation' => 'StrongPassword#2026',
            ])
            ->assertRedirect(route('admin.accounts.index'));

        $this->assertDatabaseHas('users', [
            'name' => 'Admin Risiko Unit Baru',
            'email' => 'unit.baru@itpln.test',
            'role' => User::ROLE_UNIT,
            'risk_unit_id' => $targetRiskUnit->id,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.accounts.password.reset', $unit), [
                'password' => 'NewPassword#2026',
                'password_confirmation' => 'NewPassword#2026',
            ])
            ->assertRedirect(route('admin.accounts.index'));

        $this->assertTrue(Hash::check('NewPassword#2026', $unit->fresh()->password));
        $this->assertTrue($unit->fresh()->must_change_password);
    }

    public function test_temporary_password_must_be_changed_before_using_other_pages(): void
    {
        $unit = User::factory()->create(['must_change_password' => true]);

        $this->actingAs($unit)
            ->get(route('risks.index'))
            ->assertRedirect(route('profile.edit'));

        $this->actingAs($unit)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Kata sandi sementara wajib diganti');

        $this->actingAs($unit)
            ->put(route('password.update'), [
                'current_password' => 'password',
                'password' => 'ReplacementPassword#2026',
                'password_confirmation' => 'ReplacementPassword#2026',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertFalse($unit->fresh()->must_change_password);
        $this->actingAs($unit)
            ->get(route('risks.index'))
            ->assertOk();
    }

    private function riskData(array $overrides = []): array
    {
        $cat = RiskCategory::where('code', 'KR-01')->first();

        return array_merge([
            'category' => 1,
            'risk_category_id' => $cat?->id,
            'risk_unit_id' => RiskUnit::query()->firstOrFail()->id,
            'owner' => 'Kepala Unit',
            'related_unit' => 'Internal Unit Sendiri',
            'objective' => 'Menjaga layanan tetap berjalan',
            'objective_code' => 'SK-ITPLN-01',
            'kpi_indicator' => 'Ketersediaan layanan >= 99%',
            'work_program' => 'Pemeliharaan berkala infrastruktur layanan',
            'event' => 'Layanan terhenti',
            'cause' => 'Gangguan sistem',
            'impact_desc' => 'Layanan tidak dapat digunakan',
            'source' => 'Internal',
            'control' => 'Pencadangan data',
            'li' => 4,
            'ii' => 3,
            'lr' => 2,
            'ir' => 2,
            'lt' => 1,
            'it' => 2,
            'option' => 'Mitigasi',
            'action' => 'Tinjau kontrol',
            'pic' => 'PIC Unit',
            'start_date' => '2026-01-15',
            'due' => '2026-12-01',
            'status' => Risk::STATUS_NOT_STARTED,
            'next_review_date' => '2026-12-15',
            'monitoring_note' => null,
        ], $overrides);
    }

    private function createRisk(User $user, array $overrides = []): Risk
    {
        $unitId = $overrides['risk_unit_id'] ?? $user->risk_unit_id ?? RiskUnit::query()->firstOrFail()->id;

        return Risk::create(array_merge($this->riskData(['risk_unit_id' => $unitId]), [
            'user_id' => $user->id,
            'risk_period_id' => RiskPeriod::current()->id,
            'code' => Risk::nextCode(1, $unitId, 2026),
        ], $overrides));
    }
}
