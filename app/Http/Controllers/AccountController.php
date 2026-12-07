<?php

namespace App\Http\Controllers;

use App\Models\RiskUnit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(): View
    {
        return view('admin.accounts.index', [
            'units' => User::with('riskUnit')->where('role', User::ROLE_UNIT)->orderBy('name')->get(),
            'riskUnits' => RiskUnit::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'risk_unit_id' => ['nullable', 'integer', 'exists:risk_units,id'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()],
        ], [
            'password.min' => 'Kata sandi harus terdiri dari sedikitnya 12 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $riskUnitId = $data['risk_unit_id'] ?? null;
        if (! $riskUnitId) {
            $matchedUnit = RiskUnit::firstOrCreate(
                ['name' => $data['name']],
                [
                    'code' => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $data['name']), 0, 8) ?: 'UNIT'),
                    'positions' => ['Kepala / Pimpinan ' . $data['name'], 'Koordinator Bidang ' . $data['name'], 'PIC Risiko ' . $data['name']],
                    'is_active' => true,
                ]
            );
            $riskUnitId = $matchedUnit->id;
        }

        $unit = new User();
        $unit->name = $data['name'];
        $unit->email = $data['email'];
        $unit->password = Hash::make($data['password']);
        $unit->role = User::ROLE_UNIT;
        $unit->risk_unit_id = $riskUnitId;
        $unit->must_change_password = true;
        $unit->save();

        return redirect()->route('admin.accounts.index')->with('ok', 'Akun Unit Kerja ' . $unit->name . ' berhasil dibuat dan dikunci pada unit terkait.');
    }

    public function updateUnitBinding(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === User::ROLE_UNIT, 404);

        $data = $request->validate([
            'risk_unit_id' => ['required', 'integer', 'exists:risk_units,id'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        $user->update([
            'risk_unit_id' => (int) $data['risk_unit_id'],
            'name' => $data['name'],
        ]);

        return redirect()->route('admin.accounts.index')->with('ok', 'Tautan Unit Kerja untuk akun ' . $user->email . ' berhasil diperbarui.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === User::ROLE_UNIT, 404);

        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()],
        ], [
            'password.min' => 'Kata sandi harus terdiri dari sedikitnya 12 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user->password = Hash::make($data['password']);
        $user->must_change_password = true;
        $user->save();

        return redirect()->route('admin.accounts.index')->with('ok', 'Kata sandi akun ' . $user->name . ' berhasil diatur ulang.');
    }
}
