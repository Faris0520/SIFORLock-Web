<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDoorLogsRequest;
use App\Models\Door;
use Illuminate\Http\JsonResponse;

class DoorLogController extends Controller
{
    public function __invoke(StoreDoorLogsRequest $request, Door $door): JsonResponse
    {
        $receivedAt = now();
        $logs = $request->validated('logs');

        foreach ($logs as $log) {
            $door->accessLogs()->create([
                'card_uid' => $log['uid'],
                'granted' => $log['granted'],
                'reason' => $log['reason'],
                'accessed_at' => $log['at'] ?? $receivedAt,
            ]);
        }

        return response()->json([
            'accepted' => count($logs),
        ]);
    }
}
