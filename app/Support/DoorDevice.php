<?php

namespace App\Support;

use App\Models\Door;
use Carbon\CarbonInterval;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class DoorDevice
{
    public const ONLINE_WINDOW_SECONDS = 15;

    public const SYNC_REQUEST_TTL_SECONDS = 30;

    private static function statusKey(Door $door): string
    {
        return "door_device:{$door->id}:status";
    }

    private static function syncRequestKey(Door $door): string
    {
        return "door_device:{$door->id}:sync_request";
    }

    /**
     * @param  array<string, mixed>  $report
     */
    public static function recordHeartbeat(Door $door, array $report): void
    {
        Cache::forever(self::statusKey($door), [
            ...$report,
            'seen_at' => now()->timestamp,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function lastReport(Door $door): ?array
    {
        $report = Cache::get(self::statusKey($door));

        return is_array($report) ? $report : null;
    }

    public static function isOnline(Door $door): bool
    {
        $report = self::lastReport($door);

        return $report !== null
            && $report['seen_at'] >= now()->timestamp - self::ONLINE_WINDOW_SECONDS;
    }

    public static function requestSync(Door $door): void
    {
        Cache::put(self::syncRequestKey($door), true, now()->addSeconds(self::SYNC_REQUEST_TTL_SECONDS));
    }

    public static function isSyncRequested(Door $door): bool
    {
        return Cache::has(self::syncRequestKey($door));
    }

    public static function clearSyncRequest(Door $door): void
    {
        Cache::forget(self::syncRequestKey($door));
    }

    /**
     * Data siap tampil untuk halaman perangkat, dipakai oleh Blade dan polling JSON.
     *
     * @return array{id: int, online: bool, sync_pending: bool, badge: string, note: string, fields: array<string, string>}
     */
    public static function summary(Door $door): array
    {
        $report = self::lastReport($door);
        $online = self::isOnline($door);

        return [
            'id' => $door->id,
            'online' => $online,
            'sync_pending' => self::isSyncRequested($door),
            'badge' => $online ? 'Online' : 'Offline',
            'note' => match (true) {
                $report === null => 'ESP32 belum pernah melapor. Pastikan firmware terbaru sudah diunggah dan slug-nya sesuai.',
                ! $online => 'ESP32 tidak terhubung. Data di bawah adalah laporan terakhir, dan perubahan kartu baru berlaku setelah ESP32 terhubung lagi.',
                default => '',
            },
            'fields' => [
                'Terakhir terhubung' => $report === null ? '-' : self::formatTime(Carbon::createFromTimestamp($report['seen_at'], config('app.timezone'))),
                'Sinkron terakhir' => $door->last_sync_at === null ? '-' : self::formatTime($door->last_sync_at),
                'Daftar kartu' => match (true) {
                    $report === null => '-',
                    $door->matchesSyncEtag($report['etag'] ?? null) => 'Sesuai server',
                    default => 'Belum sesuai server',
                },
                'Kartu di ESP32' => self::formatValue($report['card_count'] ?? null),
                'Reader RFID' => match ($report['reader_ok'] ?? null) {
                    null => '-',
                    true => 'Siap',
                    false => 'Tidak merespons',
                },
                'Log tertunda' => self::formatValue($report['pending_logs'] ?? null),
                'Alamat IP' => self::formatValue($report['ip'] ?? null),
                'Sinyal WiFi' => self::formatValue($report['rssi'] ?? null, ' dBm'),
                'Menyala selama' => isset($report['uptime_seconds'])
                    ? CarbonInterval::seconds($report['uptime_seconds'])->cascade()->locale('id')->forHumans(['parts' => 2])
                    : '-',
            ],
        ];
    }

    private static function formatTime(Carbon $time): string
    {
        return $time->locale('id')->translatedFormat('d M Y H:i:s');
    }

    private static function formatValue(int|string|null $value, string $suffix = ''): string
    {
        return $value === null ? '-' : $value.$suffix;
    }
}
