<?php

namespace Database\Seeders;

use App\Models\Risk;
use App\Models\RiskUnit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Sinkronkan seluruh 34 Unit Kerja Bagan Struktur Organisasi ITPLN 2026 (Biru, Hijau, Cokelat Muda)
        $unitModelsByCode = [];
        foreach (RiskUnit::ORG_STRUCTURE_2026 as $def) {
            $unit = RiskUnit::updateOrCreate(
                ['code' => $def['code']],
                [
                    'name' => $def['name'],
                    'parent_group' => $def['parent_group'],
                    'org_tier_color' => $def['org_tier_color'],
                    'head_title' => $def['head_title'],
                    'positions' => $def['positions'],
                    'is_active' => true,
                ]
            );
            $unitModelsByCode[$def['code']] = $unit;
        }

        $temporaryCredentials = [];

        // 2. Akun Administrator Sistem (bukan unit pengisi risiko)
        $admin = User::firstOrNew(['email' => 'admin@itpln.test']);
        if (! $admin->exists) {
            $password = Str::random(24) . 'Aa9!';
            $admin->password = Hash::make($password);
            $admin->must_change_password = true;
            $temporaryCredentials[] = ['admin@itpln.test', $password];
        }
        $admin->name = 'Administrator Sistem Risiko';
        $admin->role = User::ROLE_ADMIN;
        $admin->risk_unit_id = null;
        $admin->save();

        // 3. Buat akun baru khusus Kepala Bagian / Pimpinan Unit Kerja Bagan Organisasi 2026
        $unitUsersByUnitId = [];
        foreach (RiskUnit::ORG_STRUCTURE_2026 as $def) {
            $email = strtolower($def['code']) . '@itpln.test';
            $unitModel = $unitModelsByCode[$def['code']];
            $user = User::firstOrNew(['email' => $email]);

            if (! $user->exists) {
                $password = Str::random(24) . 'Aa9!';
                $user->password = Hash::make($password);
                $user->must_change_password = true;
                $temporaryCredentials[] = [$email, $password];
            }

            $user->name = $def['head_title'] . ' - ' . $def['code'];
            $user->role = User::ROLE_UNIT;
            $user->risk_unit_id = $unitModel->id;
            $user->save();
            $unitUsersByUnitId[$unitModel->id] = $user->id;
        }

        // 4. Hapus total akun general lama berbasis KR (kr01@itpln.test s/d kr10@itpln.test) sesuai Bagian B.2
        $legacyEmails = array_map(fn (int $i) => sprintf('kr%02d@itpln.test', $i), range(1, 10));
        $legacyUsers = User::whereIn('email', $legacyEmails)->get();
        foreach ($legacyUsers as $legacy) {
            $fallbackUserId = $unitUsersByUnitId[$legacy->risk_unit_id] ?? reset($unitUsersByUnitId);
            if ($fallbackUserId) {
                Risk::where('user_id', $legacy->id)->update(['user_id' => $fallbackUserId]);
            }
            $legacy->delete();
        }

        if ($temporaryCredentials !== []) {
            $this->command?->warn('Simpan kredensial sementara akun Kepala Bagian / Pimpinan Unit 2026 berikut:');
            foreach ($temporaryCredentials as [$email, $password]) {
                $this->command?->line($email . ' | ' . $password);
            }
        }

        $this->call(RiskMasterExcel2026Seeder::class);
    }
}
