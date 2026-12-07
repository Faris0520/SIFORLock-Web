<?php

namespace App\Support;

use App\Models\Card;
use App\Models\Door;
use Illuminate\Support\Facades\Cache;

class CardEnrollment
{
    public const TTL_SECONDS = 60;

    private static function cacheKey(Door $door): string
    {
        return "card_enrollment:door:{$door->id}";
    }

    /**
     * @return array<string, mixed>
     */
    public static function start(Door $door): array
    {
        $expiresAt = now()->addSeconds(self::TTL_SECONDS)->timestamp;

        $state = [
            'status' => 'waiting',
            'door_id' => $door->id,
            'door_slug' => $door->slug,
            'uid' => null,
            'expires_at' => $expiresAt,
        ];

        Cache::put(self::cacheKey($door), $state, now()->addSeconds(self::TTL_SECONDS));

        return $state;
    }

    public static function isWaiting(Door $door): bool
    {
        $state = Cache::get(self::cacheKey($door));

        return is_array($state)
            && ($state['status'] ?? null) === 'waiting'
            && ($state['expires_at'] ?? 0) >= now()->timestamp;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function capture(Door $door, string $uid): ?array
    {
        if (! self::isWaiting($door)) {
            return null;
        }

        $normalized = Card::normalizeUid($uid);

        $state = [
            'status' => 'captured',
            'door_id' => $door->id,
            'door_slug' => $door->slug,
            'uid' => $normalized,
            'expires_at' => now()->addSeconds(self::TTL_SECONDS)->timestamp,
        ];

        Cache::put(self::cacheKey($door), $state, now()->addSeconds(self::TTL_SECONDS));

        return $state;
    }

    /**
     * @return array<string, mixed>
     */
    public static function status(Door $door): array
    {
        $state = Cache::get(self::cacheKey($door));

        if (! is_array($state) || ($state['expires_at'] ?? 0) < now()->timestamp) {
            return ['status' => 'idle'];
        }

        if (($state['status'] ?? null) === 'captured' && is_string($state['uid'] ?? null)) {
            $existing = Card::query()->where('uid', $state['uid'])->first();

            return [
                'status' => 'captured',
                'uid' => $state['uid'],
                'already_exists' => $existing !== null,
                'existing_holder' => $existing?->holder_name,
            ];
        }

        return [
            'status' => 'waiting',
            'remaining_seconds' => max(0, (int) $state['expires_at'] - now()->timestamp),
        ];
    }

    public static function cancel(Door $door): void
    {
        Cache::forget(self::cacheKey($door));
    }
}
