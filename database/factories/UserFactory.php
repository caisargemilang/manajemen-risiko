<?php

namespace Database\Factories;

use App\Models\RiskUnit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    private static int $unitCursor = 0;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', // password
            'role' => User::ROLE_UNIT,
            'remember_token' => Str::random(10),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (User $user): void {
            if ($user->role !== User::ROLE_ADMIN && $user->risk_unit_id === null) {
                $existingIds = RiskUnit::query()->where('is_active', true)->orderBy('id')->pluck('id')->all();
                if ($existingIds !== []) {
                    $pickedId = $existingIds[self::$unitCursor % count($existingIds)];
                    self::$unitCursor++;
                    $user->risk_unit_id = $pickedId;
                } else {
                    $unit = RiskUnit::create([
                        'code' => 'UNIT',
                        'name' => 'Unit Kerja ' . $user->name,
                        'positions' => ['Kepala Unit', 'Koordinator Bidang', 'PIC Risiko'],
                        'is_active' => true,
                    ]);
                    $user->risk_unit_id = $unit->id;
                }
            }
        });
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
