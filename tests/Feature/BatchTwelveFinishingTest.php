<?php

namespace Tests\Feature;

use App\Contracts\StrategicObjectiveProvider;
use App\Models\Risk;
use App\Models\RiskCategory;
use App\Models\RiskPeriod;
use App\Models\RiskUnit;
use App\Models\User;
use Database\Seeders\RiskMasterExcel2026Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BatchTwelveFinishingTest extends TestCase
{
    use RefreshDatabase;

    public function test_tugas2_ften_ss06_mapping_fixed_and_bpsr_empty_ss_explanation_shown(): void
    {
        $this->seed(RiskMasterExcel2026Seeder::class);

        $period = RiskPeriod::current();
        /** @var StrategicObjectiveProvider $provider */
        $provider = app(StrategicObjectiveProvider::class);

        // FTEN kini memiliki 4 SK SPMI/ISO/AMI/Renstra pada SS-06 dari sheet FTEN RKA 2026
        $ften = RiskUnit::where('code', 'FTEN')->firstOrFail();
        $ftenSs06 = $provider->getUnitObjectives($ften->id, $period->id)
            ->where('ss_code', 'SS-06')
            ->pluck('sk_code')
            ->all();
        $this->assertContains('FTEN-04', $ftenSs06);
        $this->assertContains('FTEN-05', $ftenSs06);
        $this->assertContains('FTEN-06', $ftenSs06);
        $this->assertContains('FTEN-60', $ftenSs06);

        // BPSR memang memiliki 0 SK pada SS-01 dan SS-03 sesuai sumber Risk Register I & RKA PRP
        $bpsr = RiskUnit::where('code', 'BPSR')->firstOrFail();
        $bpsrUser = User::factory()->create(['role' => User::ROLE_UNIT, 'risk_unit_id' => $bpsr->id]);

        $html = (string) $this->actingAs($bpsrUser)->get(route('risks.index'))->assertOk()->getContent();
        preg_match('/<script type="application\/json" id="risk-wizard-config">([\s\S]*?)<\/script>/', $html, $m);
        $cfg = json_decode($m[1], true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(0, $cfg['unitTotalSkBySs']['SS-01'] ?? -1);
        $this->assertSame(0, $cfg['unitTotalSkBySs']['SS-03'] ?? -1);
        $this->assertGreaterThan(0, $cfg['unitTotalSkBySs']['SS-06'] ?? 0);

        // Halaman /sasaran BPSR saat filter SS-01 menampilkan penjelasan tegas
        $this->actingAs($bpsrUser)
            ->get(route('objectives.index', ['ss_code' => 'SS-01']))
            ->assertOk()
            ->assertSee('Unit ini tidak memiliki Sasaran Kinerja pada Sasaran Strategis tersebut (SS-01).');
    }

    public function test_tugas3_poll_endpoints_strip_session_cookies_and_json_login_supports_retry(): void
    {
        $user = User::factory()->create([
            'email' => 'b12-admin@itpln.test',
            'password' => Hash::make('Rahasia123!'),
            'role' => User::ROLE_ADMIN,
            'must_change_password' => false,
        ]);

        // 1. Endpoint polling baca-saja tidak boleh mengirim Set-Cookie baik saat 200 (auth) maupun 401 (tamu)
        $authPoll = $this->actingAs($user)->getJson(route('notifications.poll'))->assertOk();
        $this->assertEmpty($authPoll->headers->getCookies());

        $authFresh = $this->actingAs($user)->getJson(route('dashboard.freshness'))->assertOk();
        $this->assertEmpty($authFresh->headers->getCookies());

        auth()->logout();
        $guestPoll = $this->getJson(route('notifications.poll'))->assertStatus(401);
        $this->assertEmpty($guestPoll->headers->getCookies());

        // 2. Login JSON sukses mengembalikan redirect URL, dan gagal mengembalikan 422 JSON dengan pesan jelas
        $this->postJson(route('login'), [
            'email' => 'b12-admin@itpln.test',
            'password' => 'salah-banget',
        ])->assertStatus(422)
            ->assertJsonValidationErrors('email');

        $okLogin = $this->postJson(route('login'), [
            'email' => 'b12-admin@itpln.test',
            'password' => 'Rahasia123!',
        ])->assertOk()
            ->assertJson(['ok' => true])
            ->assertJsonStructure(['ok', 'redirect']);

        $this->assertAuthenticatedAs($user);
        $this->assertStringContainsString('/dashboard', (string) $okLogin->json('redirect'));
    }

    public function test_tugas4_raci_plain_title_wizard_evidence_label_in_document_and_kpi_non_overwrite(): void
    {
        Storage::fake('public');
        $this->seed(RiskMasterExcel2026Seeder::class);

        $bpsr = RiskUnit::where('code', 'BPSR')->firstOrFail();
        $bpsrUser = User::factory()->create(['role' => User::ROLE_UNIT, 'risk_unit_id' => $bpsr->id]);
        $cat = RiskCategory::query()->firstOrFail();
        $obj1 = app(StrategicObjectiveProvider::class)->getUnitObjectives($bpsr->id, RiskPeriod::current()->id)->firstOrFail();
        $obj2 = app(StrategicObjectiveProvider::class)->getUnitObjectives($bpsr->id, RiskPeriod::current()->id)->skip(1)->firstOrFail();

        // 4a. Judul bagian RACI hanya "Matriks RACI" tanpa "1." dan tanpa "*" di judul
        $html = (string) $this->actingAs($bpsrUser)->get(route('risks.index'))->assertOk()->getContent();
        $this->assertStringContainsString('>Matriks RACI</p>', $html);
        $this->assertStringNotContainsString('1. Matriks RACI', $html);

        // 4b & 4c (ketikan user diprioritaskan di atas kpi_indicator_choice)
        $pdf = UploadedFile::fake()->create('lampiran-wizard.pdf', 150, 'application/pdf');
        $this->actingAs($bpsrUser)
            ->post(route('risks.store'), [
                'risk_unit_id' => $bpsr->id,
                'risk_category_id' => $cat->id,
                'risk_objective_id' => $obj1->id,
                'ss_code' => $obj1->ss_code,
                'sk_code' => $obj1->sk_code,
                'kpi_indicator_choice' => 'Pilihan Saran Dropdown SS',
                'kpi_indicator' => 'Nilai Kustom Ketikan Pengguna 98%',
                'work_program' => 'Program Kerja Wizard 4B',
                'event' => 'Risiko Uji Keterangan Dokumen Wizard',
                'cause' => 'Penyebab uji',
                'source' => 'Internal',
                'impact_desc' => 'Dampak uji',
                'owner' => 'Kepala BPSR',
                'related_unit' => 'Internal Unit Sendiri',
                'raci_r' => $bpsr->name,
                'raci_a' => 'Kepala BPSR',
                'raci_c' => 'Unit Kerja Terkait / Admin',
                'raci_i' => 'Pimpinan Institusi / Rektorat',
                'li' => 3, 'ii' => 3, 'lr' => 2, 'ir' => 2, 'lt' => 1, 'it' => 2,
                'control_availability' => 'Ada (Formal)',
                'control_adequacy' => 'Memadai',
                'control_execution' => 100,
                'control' => 'Kontrol SOP berjalan',
                'option' => 'Reducing',
                'mitigation_actions' => [['description' => 'Butir mitigasi 1']],
                'pic' => 'Kepala BPSR',
                'start_date' => '2026-01-15',
                'due' => '2026-12-15',
                'monitoring_media' => 'Rapat Triwulan',
                'monitoring_frequency' => 'Triwulan',
                'status' => Risk::STATUS_ON_GOING,
                'evidence_label' => 'Notulen Evaluasi Wizard TW-1',
                'evidence_file' => $pdf,
                'evidence_url' => 'https://drive.google.com/file/d/wizard-label-test/view',
            ])
            ->assertRedirect()
            ->assertSessionHas('ok');

        $risk1 = Risk::where('event', 'Risiko Uji Keterangan Dokumen Wizard')->firstOrFail();
        $this->assertSame('Nilai Kustom Ketikan Pengguna 98%', $risk1->kpi_indicator);
        $this->assertSame('Notulen Evaluasi Wizard TW-1', $risk1->evidence_label);

        // Keterangan wizard tampil di halaman Document untuk berkas & tautan utama
        $this->actingAs($bpsrUser)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertSee('Berkas Utama: Notulen Evaluasi Wizard TW-1')
            ->assertSee('Tautan Utama: Notulen Evaluasi Wizard TW-1')
            ->assertSee('lampiran-wizard.pdf');

        // Edit prefill mempertahankan evidence_label
        $editHtml = (string) $this->actingAs($bpsrUser)->get(route('risks.edit', $risk1))->assertOk()->getContent();
        $this->assertStringContainsString('Notulen Evaluasi Wizard TW-1', $editHtml);

        // 4c (fallback): bila kotak teks dikosongkan dan dropdown 3C dipilih, nilai pilihan dropdown dipakai saat simpan
        $this->actingAs($bpsrUser)
            ->post(route('risks.store'), [
                'risk_unit_id' => $bpsr->id,
                'risk_category_id' => $cat->id,
                'risk_objective_id' => $obj2->id,
                'ss_code' => $obj2->ss_code,
                'sk_code' => $obj2->sk_code,
                'kpi_indicator_choice' => 'Pilihan Saran Dropdown SS',
                'kpi_indicator' => '',
                'work_program' => 'Program Kerja Wizard 4C',
                'event' => 'Risiko Uji Fallback Dropdown 3C',
                'cause' => 'Penyebab uji',
                'source' => 'Internal',
                'impact_desc' => 'Dampak uji',
                'owner' => 'Kepala BPSR',
                'related_unit' => 'Internal Unit Sendiri',
                'raci_r' => $bpsr->name,
                'raci_a' => 'Kepala BPSR',
                'raci_c' => 'Unit Kerja Terkait / Admin',
                'raci_i' => 'Pimpinan Institusi / Rektorat',
                'li' => 3, 'ii' => 3, 'lr' => 2, 'ir' => 2, 'lt' => 1, 'it' => 2,
                'control_availability' => 'Ada (Formal)',
                'control_adequacy' => 'Memadai',
                'control_execution' => 100,
                'control' => 'Kontrol SOP berjalan',
                'option' => 'Reducing',
                'mitigation_actions' => [['description' => 'Butir mitigasi 1']],
                'pic' => 'Kepala BPSR',
                'start_date' => '2026-01-15',
                'due' => '2026-12-15',
                'monitoring_media' => 'Rapat Triwulan',
                'monitoring_frequency' => 'Triwulan',
                'status' => Risk::STATUS_ON_GOING,
            ])
            ->assertRedirect()
            ->assertSessionHas('ok');

        $risk2 = Risk::where('event', 'Risiko Uji Fallback Dropdown 3C')->firstOrFail();
        $this->assertSame('Pilihan Saran Dropdown SS', $risk2->kpi_indicator);
    }
}
