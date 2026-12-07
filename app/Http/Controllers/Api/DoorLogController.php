<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDoorLogsRequest;
use App\Models\Door;
use App\Support\CardEnrollment;
use Illuminate\Http\JsonResponse;

class DoorLogController extends Controller
{
    public function __invoke(StoreDoorLogsRequest $request, Door $door): JsonResponse
    {
        $receivedAt = now();
        $logs = $request->validated('logs');

        if (CardEnrollment::isWaiting($door) && isset($logs[0]['uid'])) {
            CardEnrollment::capture($door, $logs[0]['uid']);
        }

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
