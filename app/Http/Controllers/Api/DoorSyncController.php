<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Door;
use Illuminate\Http\JsonResponse;

class DoorSyncController extends Controller
{
    public function __invoke(Door $door): JsonResponse
    {
        $door->update([
            'last_sync_at' => now(),
        ]);

        $uids = [];

        if ($door->is_active) {
            $uids = $door->cards()
                ->where('cards.is_active', true)
                ->orderBy('cards.uid')
                ->pluck('cards.uid')
                ->all();
        }

        return response()->json([
            'server_time' => now()->toIso8601String(),
            'unlock_seconds' => $door->unlock_seconds,
            'uids' => $uids,
        ]);
    }
}
