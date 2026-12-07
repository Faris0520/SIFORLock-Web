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

    /**
     * @param  iterable<Door>  $doors
     * @return array<string, mixed>
     */
    public static function startMany(iterable $doors): array
    {
        $expiresAt = now()->addSeconds(self::TTL_SECONDS)->timestamp;
        $doorIds = [];

        foreach ($doors as $door) {
            $doorIds[] = $door->id;

            Cache::put(self::cacheKey($door), [
                'status' => 'waiting',
                'door_id' => $door->id,
                'door_slug' => $door->slug,
                'uid' => null,
                'expires_at' => $expiresAt,
            ], now()->addSeconds(self::TTL_SECONDS));
        }

        return [
            'status' => 'waiting',
            'door_ids' => $doorIds,
            'expires_at' => $expiresAt,
        ];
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

    /**
     * @param  iterable<Door>  $doors
     * @return array<string, mixed>
     */
    public static function statusForDoors(iterable $doors): array
    {
        $doorList = [];

        foreach ($doors as $door) {
            $doorList[] = $door;
        }

        $maxRemaining = null;

        foreach ($doorList as $door) {
            $state = Cache::get(self::cacheKey($door));

            if (! is_array($state) || ($state['expires_at'] ?? 0) < now()->timestamp) {
                continue;
            }

            if (($state['status'] ?? null) === 'captured' && is_string($state['uid'] ?? null)) {
                foreach ($doorList as $otherDoor) {
                    if ($otherDoor->id !== $door->id) {
                        self::cancel($otherDoor);
                    }
                }

                $existing = Card::query()->where('uid', $state['uid'])->first();

                return [
                    'status' => 'captured',
                    'uid' => $state['uid'],
                    'door_id' => $door->id,
                    'door_name' => $door->name,
                    'already_exists' => $existing !== null,
                    'existing_holder' => $existing?->holder_name,
                ];
            }

            if (($state['status'] ?? null) === 'waiting') {
                $remaining = max(0, (int) $state['expires_at'] - now()->timestamp);
                $maxRemaining = $maxRemaining === null ? $remaining : max($maxRemaining, $remaining);
            }
        }

        if ($maxRemaining !== null) {
            return [
                'status' => 'waiting',
                'remaining_seconds' => $maxRemaining,
            ];
        }

        return ['status' => 'idle'];
    }

    public static function cancel(Door $door): void
    {
        Cache::forget(self::cacheKey($door));
    }

    /**
     * @param  iterable<Door>  $doors
     */
    public static function cancelMany(iterable $doors): void
    {
        foreach ($doors as $door) {
            self::cancel($door);
        }
    }
}
