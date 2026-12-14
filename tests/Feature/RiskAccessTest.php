<?php

namespace Tests\Feature;

use App\Models\Risk;
use App\Models\RiskPeriod;
use App\Models\RiskUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class RiskAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_unit_accounts_are_strictly_isolated_across_dashboard_register_pdf_excel_and_csv(): void
    {
        $units = RiskUnit::query()->orderBy('id')->take(2)->get();
        $unitA = User::factory()->create(['name' => $units[0]->name, 'risk_unit_id' => $units[0]->id]);
        $unitB = User::factory()->create(['name' => $units[1]->name, 'risk_unit_id' => $units[1]->id]);

        $ownRisk = $this->createRisk($unitA, 'ITPLN-2026-KR-01-FKET-01', 'Risiko milik Unit A', Risk::REVIEW_DRAFT);
        $otherRisk = $this->createRisk($unitB, 'ITPLN-2026-KR-01-FTIK-01', 'Risiko rahasia Unit B', Risk::REVIEW_DRAFT);

        // 1. Dashboard isolation
        $this->actingAs($unitA)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Isolasi Unit Aktif')
            ->assertSee('Risiko milik Unit A')
            ->assertDontSee('Risiko rahasia Unit B');

        // 2. Register list isolation (including tampered ?unit_id=UnitB parameter)
        $this->actingAs($unitA)
            ->get(route('risks.index', ['unit_id' => $unitB->id]))
            ->assertOk()
            ->assertSee('Risiko milik Unit A')
            ->assertDontSee('Risiko rahasia Unit B');

        // 3. PDF report isolation (even with tampered ?unit_id=UnitB parameter)
        $this->actingAs($unitA)
            ->get(route('risks.pdf', ['unit_id' => $unitB->id]))
            ->assertOk()
            ->assertSee('Risiko milik Unit A')
            ->assertDontSee('Risiko rahasia Unit B');

        // 4. CSV export isolation
        $csvContent = $this->actingAs($unitA)
            ->get(route('risks.export', ['unit_id' => $unitB->id]))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString('Risiko milik Unit A', $csvContent);
        $this->assertStringNotContainsString('Risiko rahasia Unit B', $csvContent);

        // 5. Excel (.xlsx) export isolation
        $xlsxResponse = $this->actingAs($unitA)
            ->get(route('risks.export.excel', ['unit_id' => $unitB->id]))
            ->assertOk();
        $tmpXlsx = tempnam(sys_get_temp_dir(), 'iso_test_');
        file_put_contents($tmpXlsx, $xlsxResponse->getContent());
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($tmpXlsx) === true);
        $sheet1 = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $sheet2 = (string) $zip->getFromName('xl/worksheets/sheet2.xml');
        $zip->close();
        @unlink($tmpXlsx);

        $this->assertStringContainsString('Risiko milik Unit A', $sheet1);
        $this->assertStringNotContainsString('Risiko rahasia Unit B', $sheet1);
        $this->assertStringNotContainsString('Risiko rahasia Unit B', $sheet2);

        // 6. Edit / Update / Delete isolation
        $this->actingAs($unitA)
            ->get(route('risks.edit', $ownRisk))
            ->assertOk()
            ->assertSee('Revisi Risiko');

        $this->actingAs($unitA)
            ->get(route('risks.edit', $otherRisk))
            ->assertForbidden();

        $this->actingAs($unitA)
            ->put(route('risks.update', $otherRisk), ['event' => 'Percobaan ubah ilegal'])
            ->assertForbidden();

        $this->actingAs($unitA)
            ->delete(route('risks.destroy', $otherRisk))
            ->assertForbidden();
    }

    public function test_admin_can_view_all_units_and_filter_the_risk_register_by_unit(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $units = RiskUnit::query()->orderBy('id')->take(2)->get();
        $unitA = User::factory()->create(['name' => 'Unit A', 'risk_unit_id' => $units[0]->id]);
        $unitB = User::factory()->create(['name' => 'Unit B', 'risk_unit_id' => $units[1]->id]);
        $this->createRisk($unitA, 'ITPLN-STR-01', 'Risiko milik Unit A');
        $this->createRisk($unitB, 'ITPLN-OPS-01', 'Risiko milik Unit B');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Risiko milik Unit A')
            ->assertSee('Risiko milik Unit B')
            ->assertSee($units[0]->name)
            ->assertSee($units[1]->name);

        $this->actingAs($admin)
            ->get(route('risks.index'))
            ->assertOk()
            ->assertSee('Risiko milik Unit A')
            ->assertSee('Risiko milik Unit B');

        $this->actingAs($admin)
            ->get(route('risks.index', ['owner_unit_id' => $units[0]->id]))
            ->assertOk()
            ->assertSee('Risiko milik Unit A')
            ->assertDontSee('Risiko milik Unit B');

        $export = $this->actingAs($admin)
            ->get(route('risks.export', ['owner_unit_id' => $units[0]->id]))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Risiko milik Unit A', $export);
        $this->assertStringNotContainsString('Risiko milik Unit B', $export);
    }

    public function test_unit_can_update_its_risk_but_admin_cannot_write_to_the_register(): void
    {
        $unit = User::factory()->create();
        $risk = $this->createRisk($unit, 'ITPLN-STR-01', 'Risiko awal', Risk::REVIEW_DRAFT);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($unit)
            ->put(route('risks.update', $risk), [
                'category' => 1,
                'risk_unit_id' => $unit->risk_unit_id,
                'owner' => 'Kepala Unit',
                'related_unit' => 'Internal Unit Sendiri',
                'objective' => 'Sasaran unit',
                'objective_code' => 'SK-01',
                'kpi_indicator' => 'Indikator kinerja unit',
                'work_program' => 'Program kerja utama',
                'event' => 'Risiko yang diperbarui',
                'cause' => 'Penyebab risiko',
                'impact_desc' => 'Dampak risiko',
                'source' => 'Internal',
                'control' => 'Kontrol yang ada',
                'li' => 4,
                'ii' => 3,
                'lr' => 2,
                'ir' => 2,
                'option' => 'Mitigasi',
                'action' => 'Tinjau kontrol',
                'pic' => 'PIC Unit',
                'start_date' => today()->toDateString(),
                'due' => today()->addMonth()->toDateString(),
                'status' => Risk::STATUS_NOT_STARTED,
            ])
            ->assertRedirect(route('risks.index', ['period_year' => RiskPeriod::current()->year]));

        $this->assertDatabaseHas('risks', [
            'id' => $risk->id,
            'event' => 'Risiko yang diperbarui',
            'user_id' => $unit->id,
        ]);

        $this->actingAs($admin)
            ->get(route('risks.edit', $risk))
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('risks.destroy', $risk))
            ->assertForbidden();
    }

    private function createRisk(User $user, string $code, string $event, string $reviewStatus = Risk::REVIEW_PENDING): Risk
    {
        return Risk::create([
            'user_id' => $user->id,
            'risk_period_id' => RiskPeriod::current()->id,
            'risk_unit_id' => $user->risk_unit_id ?? RiskUnit::query()->firstOrFail()->id,
            'code' => $code,
            'category' => 1,
            'owner' => 'Kepala Unit',
            'related_unit' => 'Internal Unit Sendiri',
            'objective' => 'Sasaran unit',
            'objective_code' => 'SK-01',
            'kpi_indicator' => 'Indikator unit',
            'work_program' => 'Program unit',
            'event' => $event,
            'cause' => 'Penyebab risiko',
            'impact_desc' => 'Dampak risiko',
            'source' => 'Internal',
            'control' => 'Kontrol yang ada',
            'li' => 4,
            'ii' => 3,
            'lr' => 3,
            'ir' => 3,
            'option' => 'Mitigasi',
            'action' => 'Tinjau kontrol',
            'pic' => 'PIC Unit',
            'due' => '2026-12-01',
            'status' => Risk::STATUS_NOT_STARTED,
            'review_status' => $reviewStatus,
        ]);
    }
}
