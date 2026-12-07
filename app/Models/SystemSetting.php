<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class SystemSetting extends Model
{
    public const KEY_MAINTENANCE_ENABLED = 'maintenance_enabled';
    public const KEY_MAINTENANCE_MESSAGE = 'maintenance_message';
    public const KEY_MAINTENANCE_UNTIL = 'maintenance_until';

    public const DEFAULT_MAINTENANCE_MESSAGE = 'Sistem Manajemen Risiko ITPLN sedang dalam pemeliharaan terjadwal. Silakan coba kembali beberapa saat lagi.';

    protected $fillable = [
        'key',
        'value',
        'updated_by',
    ];

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function getValue(string $key, ?string $default = null): ?string
    {
        if (! Schema::hasTable('system_settings')) {
            return $default;
        }

        $record = static::query()->where('key', $key)->first();

        return $record !== null ? $record->value : $default;
    }

    public static function setValue(string $key, ?string $value, ?int $actorId = null): void
    {
        if (! Schema::hasTable('system_settings')) {
            return;
        }

        static::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'updated_by' => $actorId,
            ]
        );
    }

    public static function isMaintenanceEnabled(): bool
    {
        return static::getValue(self::KEY_MAINTENANCE_ENABLED, '0') === '1';
    }

    public static function maintenanceMessage(): string
    {
        $msg = trim((string) static::getValue(self::KEY_MAINTENANCE_MESSAGE, ''));

        return $msg !== '' ? $msg : self::DEFAULT_MAINTENANCE_MESSAGE;
    }

    public static function maintenanceUntil(): ?string
    {
        $val = trim((string) static::getValue(self::KEY_MAINTENANCE_UNTIL, ''));

        return $val !== '' ? $val : null;
    }

    public static function maintenanceMeta(): array
    {
        $row = Schema::hasTable('system_settings')
            ? static::with('updater')->where('key', self::KEY_MAINTENANCE_ENABLED)->first()
            : null;

        return [
            'enabled' => static::isMaintenanceEnabled(),
            'message' => static::maintenanceMessage(),
            'until' => static::maintenanceUntil(),
            'updated_at' => $row?->updated_at,
            'updated_by_name' => $row?->updater?->name,
        ];
    }

    public static function setMaintenance(bool $enabled, string $message, ?string $until, ?int $actorId = null): void
    {
        static::setValue(self::KEY_MAINTENANCE_ENABLED, $enabled ? '1' : '0', $actorId);
        static::setValue(self::KEY_MAINTENANCE_MESSAGE, trim($message) ?: self::DEFAULT_MAINTENANCE_MESSAGE, $actorId);
        static::setValue(self::KEY_MAINTENANCE_UNTIL, trim((string) $until) ?: null, $actorId);
    }
}
