<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\RiskUnit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $units = User::with('riskUnit')
            ->where('role', User::ROLE_UNIT)
            ->when($search !== '', function ($q) use ($search): void {
                $like = '%' . $search . '%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhereHas('riskUnit', fn ($u) => $u->where('name', 'like', $like)->orWhere('code', 'like', $like));
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.accounts.index', [
            'units' => $units,
            'search' => $search,
            'totalUnitAccounts' => User::where('role', User::ROLE_UNIT)->count(),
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

        AdminActivityLog::record(
            action: 'account_created',
            entityType: 'account',
            entityCode: $unit->email,
            note: 'Akun unit kerja baru dibuat: ' . $unit->name . ' (' . $unit->email . ').',
            riskUnitId: $unit->risk_unit_id,
            statusLabel: 'Dibuat'
        );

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

        AdminActivityLog::record(
            action: 'account_updated',
            entityType: 'account',
            entityCode: $user->email,
            note: 'Tautan Unit Kerja untuk akun ' . $user->email . ' diperbarui.',
            riskUnitId: (int) $data['risk_unit_id'],
            statusLabel: 'Diperbarui'
        );

        return redirect()->route('admin.accounts.index')->with('ok', 'Tautan Unit Kerja untuk akun ' . $user->email . ' berhasil diperbarui.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === User::ROLE_UNIT, 404);

        $validator = Validator::make($request->all(), [
            'password' => ['bail', 'required', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi harus terdiri dari sedikitnya 12 karakter.',
        ]);

        if ($validator->fails()) {
            $redirectParams = array_filter([
                'page' => $request->input('page'),
                'q' => $request->input('q'),
            ], fn ($v) => $v !== null && $v !== '');

            return redirect()->route('admin.accounts.index', $redirectParams)
                ->withErrors($validator)
                ->with('password_reset_error_user_id', $user->id)
                ->with('password_reset_error_message', $validator->errors()->first());
        }

        $data = $validator->validated();

        $user->password = Hash::make($data['password']);
        $user->must_change_password = true;
        $user->save();

        AdminActivityLog::record(
            action: 'password_reset',
            entityType: 'account',
            entityCode: $user->email,
            note: 'Kata sandi akun unit ' . $user->name . ' (' . $user->email . ') diatur ulang oleh Admin.',
            riskUnitId: $user->risk_unit_id,
            statusLabel: 'Reset Sandi'
        );

        $redirectParams = array_filter([
            'page' => $request->input('page'),
            'q' => $request->input('q'),
        ], fn ($v) => $v !== null && $v !== '');

        return redirect()->route('admin.accounts.index', $redirectParams)
            ->with('ok', 'Kata sandi akun ' . $user->name . ' berhasil diatur ulang.');
    }
}
