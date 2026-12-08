<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\RiskUnit;
use App\Models\SystemNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = $request->query('filter', 'active');

        $query = $filter === 'all'
            ? ($user->isAdmin()
                ? SystemNotification::query()->where(function ($q) use ($user): void {
                    $q->where('for_admin', true)->orWhere('sender_id', $user->id);
                })
                : SystemNotification::visibleTo($user))
            : SystemNotification::activeInBell($user);

        $notifications = $query->with(['sender', 'recipientRiskUnit', 'risk'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $activeBellCount = SystemNotification::activeInBell($user)->count();
        $riskUnits = $user->isAdmin()
            ? RiskUnit::where('is_active', true)->orderBy('name')->get()
            : collect();

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $activeBellCount,
            'filter' => $filter,
            'riskUnits' => $riskUnits,
            'isAdmin' => $user->isAdmin(),
        ]);
    }

    public function poll(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json([
                'authenticated' => false,
                'unread_count' => 0,
                'items' => [],
            ], 401);
        }

        // Pertahankan flash errors/ok/status agar polling latar tidak mengonsumsi pesan validasi halaman aktif
        if ($request->hasSession()) {
            $request->session()->reflash();
        }

        $bellQuery = SystemNotification::activeInBell($user);
        $activeCount = (clone $bellQuery)->count();

        $items = (clone $bellQuery)->latest()->limit(8)->get()->map(fn (SystemNotification $n) => [
            'id' => $n->id,
            'type' => $n->type,
            'requires_action' => (bool) $n->requires_action,
            'title' => $n->title,
            'message' => $n->message,
            'action_url' => $n->action_url,
            'read_url' => route('notifications.read', $n),
            'time' => $n->created_at?->format('d/m/Y H:i') ?? '',
        ]);

        return response()->json([
            'unread_count' => $activeCount,
            'items' => $items,
        ]);
    }

    public function markRead(Request $request, SystemNotification $notification): RedirectResponse|JsonResponse
    {
        $isVisible = SystemNotification::visibleTo($request->user())
            ->whereKey($notification->id)
            ->exists();
        abort_unless($isVisible, 403);

        // Notifikasi informasi otomatis hilang setelah dibaca/diklik; notifikasi membutuhkan aksi tetap aktif sampai aksinya dieksekusi
        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'unread_count' => SystemNotification::activeInBell($request->user())->count(),
            ]);
        }

        if ($request->boolean('follow') && $notification->action_url) {
            return redirect()->to($notification->action_url);
        }

        return back()->with('ok', $notification->requires_action
            ? 'Notifikasi ditandai dilihat dan akan otomatis hilang setelah tindak lanjut diselesaikan.'
            : 'Notifikasi informasi telah dibaca dan dibersihkan dari lonceng.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        // Hanya notifikasi informasi yang dibersihkan sekaligus; notifikasi membutuhkan aksi tetap menunggu penyelesaian
        SystemNotification::visibleTo($request->user())
            ->where('requires_action', false)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('ok', 'Seluruh notifikasi informasi telah dibaca dan dibersihkan dari lonceng.');
    }

    public function sendDirectNotice(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $scope = $request->input('notice_scope', 'targeted');
        $data = $request->validate([
            'notice_scope' => ['nullable', Rule::in(['targeted', 'global'])],
            'risk_unit_ids' => [$scope === 'targeted' ? 'required' : 'nullable', 'array', $scope === 'targeted' ? 'min:1' : 'min:0'],
            'risk_unit_ids.*' => ['integer', 'exists:risk_units,id'],
            'title' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:2000'],
        ], [
            'risk_unit_ids.required' => 'Pilih sedikitnya satu unit kerja tujuan pemberitahuan privat.',
            'title.required' => 'Judul pemberitahuan wajib diisi.',
            'message.required' => 'Isi pesan pemberitahuan wajib diisi.',
        ]);

        if ($scope === 'global') {
            $unitIds = RiskUnit::where('is_active', true)->pluck('id')->all();
            foreach ($unitIds as $unitId) {
                SystemNotification::create([
                    'recipient_risk_unit_id' => $unitId,
                    'for_admin' => false,
                    'is_broadcast' => true,
                    'sender_id' => $request->user()->id,
                    'type' => 'broadcast',
                    'requires_action' => false,
                    'title' => $data['title'],
                    'message' => $data['message'],
                    'action_url' => route('dashboard'),
                ]);
            }

            AdminActivityLog::record(
                action: 'notification_sent',
                entityType: 'notification',
                entityCode: 'BROADCAST',
                note: 'Notifikasi broadcast global dikirim ke ' . count($unitIds) . ' unit: ' . $data['title'],
                statusLabel: 'Global'
            );

            return back()->with('ok', 'Notifikasi global (broadcast) berhasil dikirim ke seluruh ' . count($unitIds) . ' unit kerja aktif.');
        }

        $unitIds = array_values(array_unique(array_map('intval', $data['risk_unit_ids'])));
        foreach ($unitIds as $unitId) {
            SystemNotification::create([
                'recipient_risk_unit_id' => $unitId,
                'for_admin' => false,
                'is_broadcast' => false,
                'sender_id' => $request->user()->id,
                'type' => 'direct_notice',
                'requires_action' => false,
                'title' => $data['title'],
                'message' => $data['message'],
                'action_url' => route('risks.index'),
            ]);
        }

        AdminActivityLog::record(
            action: 'notification_sent',
            entityType: 'notification',
            entityCode: 'PRIVAT',
            note: 'Notifikasi privat dikirim ke ' . count($unitIds) . ' unit: ' . $data['title'],
            riskUnitId: count($unitIds) === 1 ? $unitIds[0] : null,
            statusLabel: 'Privat'
        );

        return back()->with('ok', 'Pemberitahuan privat berhasil dikirim ke ' . count($unitIds) . ' unit kerja.');
    }

    public function destroy(Request $request, SystemNotification $notification): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $title = $notification->title;
        $unitId = $notification->recipient_risk_unit_id;
        $notification->delete();

        AdminActivityLog::record(
            action: 'notification_deleted',
            entityType: 'notification',
            entityCode: 'NOTIF-' . $notification->id,
            note: 'Notifikasi "' . $title . '" dihapus oleh Admin.',
            riskUnitId: $unitId,
            statusLabel: 'Dihapus'
        );

        return back()->with('ok', 'Notifikasi berhasil dihapus.');
    }
}
