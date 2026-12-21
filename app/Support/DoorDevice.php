<?php

namespace App\Support;

use App\Models\Door;
use App\Models\RemoteUnlock;
use App\Models\User;
use Carbon\CarbonInterval;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class DoorDevice
{
    public const ONLINE_WINDOW_SECONDS = 15;

    public const SYNC_REQUEST_TTL_SECONDS = 30;

    /**
     * Perintah buka hanya berlaku sebentar. Heartbeat datang tiap 3 detik, jadi perangkat
     * yang sehat sempat mengambilnya, dan perangkat yang baru terhubung lagi tidak
     * membuka pintu karena perintah lama.
     */
    public const OPEN_REQUEST_TTL_SECONDS = 12;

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
     * Mencatat perintah buka pintu. Perintah yang masih menunggu dipakai ulang, jadi
     * tombol yang ditekan dua kali tidak membuat dua catatan.
     */
    public static function requestOpen(Door $door, User $user): RemoteUnlock
    {
        return self::pendingOpen($door)
            ?? $door->remoteUnlocks()->create([
                'user_id' => $user->id,
                'requested_at' => now(),
            ]);
    }

    public static function pendingOpen(Door $door): ?RemoteUnlock
    {
        return RemoteUnlock::query()->pending($door)->latest('id')->first();
    }

    /**
     * Dipanggil saat heartbeat. UPDATE bersyarat membuat satu perintah hanya diserahkan sekali,
     * sehingga heartbeat berikutnya tidak membuka pintu lagi.
     */
    public static function claimOpenRequest(Door $door): bool
    {
        if (! $door->is_active || ! RemoteUnlock::query()->pending($door)->exists()) {
            return false;
        }

        return RemoteUnlock::query()->pending($door)->update(['delivered_at' => now()]) > 0;
    }

    /**
     * Perintah buka terakhir untuk pintu ini. `sent` berarti sudah diserahkan ke ESP32 lewat
     * heartbeat, bukan bukti pintu benar-benar terbuka.
     *
     * @return array{id: int, state: string, summary: string}|null
     */
    public static function openState(Door $door): ?array
    {
        $unlock = $door->remoteUnlocks()->with('user')->latest('id')->first();

        if ($unlock === null) {
            return null;
        }

        $state = match (true) {
            $unlock->delivered_at !== null => 'sent',
            $unlock->requested_at->gte(now()->subSeconds(self::OPEN_REQUEST_TTL_SECONDS)) => 'pending',
            default => 'expired',
        };

        $outcome = match ($state) {
            'sent' => 'terkirim ke ESP32',
            'pending' => 'menunggu ESP32',
            default => 'tidak diambil ESP32',
        };

        $by = $unlock->user?->name ?? 'pengguna yang sudah dihapus';

        return [
            'id' => $unlock->id,
            'state' => $state,
            'summary' => 'Perintah terakhir: '.self::formatTime($unlock->requested_at)." oleh {$by}, {$outcome}.",
        ];
    }

    private static function openNote(Door $door, bool $online): string
    {
        return match (true) {
            ! $door->is_active => 'Pintu nonaktif. Aktifkan lewat halaman Pintu.',
            ! $online => 'ESP32 offline. Tombol aktif lagi saat perangkat terhubung.',
            default => '',
        };
    }

    /**
     * Data siap tampil untuk halaman perangkat, dipakai oleh Blade dan polling JSON.
     *
     * @return array{id: int, online: bool, active: bool, can_open: bool, open_note: string, open: array{id: int, state: string, summary: string}|null, sync_pending: bool, badge: string, note: string, fields: array<string, string>}
     */
    public static function summary(Door $door): array
    {
        $report = self::lastReport($door);
        $online = self::isOnline($door);

        return [
            'id' => $door->id,
            'online' => $online,
            'active' => $door->is_active,
            'can_open' => $online && $door->is_active,
            'open_note' => self::openNote($door, $online),
            'open' => self::openState($door),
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
