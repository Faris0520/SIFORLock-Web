<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Door;
use App\Support\DoorDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DoorSyncController extends Controller
{
    public function __invoke(Request $request, Door $door): JsonResponse|Response
    {
        $now = now();

        $door->update([
            'last_sync_at' => $now,
        ]);

        DoorDevice::clearSyncRequest($door);

        $serverTime = $now->toIso8601String();

        $headers = [
            'ETag' => $door->syncEtag(),
            'X-Server-Time' => $serverTime,
        ];

        if ($door->matchesSyncEtag($request->header('If-None-Match'))) {
            return response('', 304, $headers);
        }

        return response()->json([
            'server_time' => $serverTime,
            'unlock_seconds' => $door->unlock_seconds,
            'uids' => $door->allowedUids(),
        ])->withHeaders($headers);
    }
}
