<?php

namespace Tests\Feature;

use App\Models\Risk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiskAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_unit_accounts_only_see_their_own_risks_and_are_redirected_from_dashboard(): void
    {
        $unit = User::factory()->create(['name' => 'Unit A']);
        $otherUnit = User::factory()->create(['name' => 'Unit B']);
        $ownRisk = $this->createRisk($unit, 'ITPLN-STR-01', 'Risiko milik Unit A');
        $otherRisk = $this->createRisk($otherUnit, 'ITPLN-OPS-01', 'Risiko rahasia Unit B');

        $this->actingAs($unit)
            ->get(route('dashboard'))
            ->assertRedirect(route('risks.index'));

        $this->actingAs($unit)
            ->get(route('risks.index'))
            ->assertOk()
            ->assertSee('Risiko milik Unit A')
            ->assertDontSee('Risiko rahasia Unit B');

        $this->actingAs($unit)
            ->get(route('risks.edit', $ownRisk))
            ->assertOk()
            ->assertSee('Ubah risiko');

        $this->actingAs($unit)
            ->get(route('risks.edit', $otherRisk))
            ->assertForbidden();

        $this->actingAs($unit)
            ->delete(route('risks.destroy', $otherRisk))
            ->assertForbidden();
    }

    public function test_admin_can_view_all_units_and_filter_the_risk_register_by_unit(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $unitA = User::factory()->create(['name' => 'Unit A']);
        $unitB = User::factory()->create(['name' => 'Unit B']);
        $this->createRisk($unitA, 'ITPLN-STR-01', 'Risiko milik Unit A');
        $this->createRisk($unitB, 'ITPLN-OPS-01', 'Risiko milik Unit B');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Risiko milik Unit A')
            ->assertSee('Risiko milik Unit B')
            ->assertSee('Unit A')
            ->assertSee('Unit B');

        $this->actingAs($admin)
            ->get(route('risks.index'))
            ->assertOk()
            ->assertSee('Risiko milik Unit A')
            ->assertSee('Risiko milik Unit B')
            ->assertDontSee('Isi risiko baru');

        $this->actingAs($admin)
            ->get(route('risks.index', ['unit_id' => $unitA->id]))
            ->assertOk()
            ->assertSee('Risiko milik Unit A')
            ->assertDontSee('Risiko milik Unit B');

        $export = $this->actingAs($admin)
            ->get(route('risks.export', ['unit_id' => $unitA->id]))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Risiko milik Unit A', $export);
        $this->assertStringNotContainsString('Risiko milik Unit B', $export);
    }

    public function test_unit_can_update_its_risk_but_admin_cannot_write_to_the_register(): void
    {
        $unit = User::factory()->create();
        $risk = $this->createRisk($unit, 'ITPLN-STR-01', 'Risiko awal');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($unit)
            ->put(route('risks.update', $risk), [
                'category' => 1,
                'owner' => 'Kepala Unit',
                'objective' => 'Sasaran unit',
                'event' => 'Risiko yang diperbarui',
                'cause' => 'Penyebab risiko',
                'source' => 'Internal',
                'control' => 'Kontrol yang ada',
                'li' => 2,
                'ii' => 3,
                'lr' => 1,
                'ir' => 2,
                'option' => 'Mitigasi',
                'action' => 'Tinjau kontrol',
                'pic' => 'PIC Unit',
                'due' => '2026-12-01',
            ])
            ->assertRedirect(route('risks.index'));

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

    private function createRisk(User $user, string $code, string $event): Risk
    {
        return Risk::create([
            'user_id' => $user->id,
            'code' => $code,
            'category' => 1,
            'owner' => 'Kepala Unit',
            'objective' => 'Sasaran unit',
            'event' => $event,
            'cause' => 'Penyebab risiko',
            'source' => 'Internal',
            'control' => 'Kontrol yang ada',
            'li' => 3,
            'ii' => 3,
            'lr' => 3,
            'ir' => 3,
            'option' => 'Mitigasi',
            'action' => 'Tinjau kontrol',
            'pic' => 'PIC Unit',
            'due' => '2026-12-01',
        ]);
    }
}
