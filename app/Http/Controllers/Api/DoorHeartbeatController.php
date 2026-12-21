<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDoorHeartbeatRequest;
use App\Models\Door;
use App\Support\CardEnrollment;
use App\Support\DoorDevice;
use Illuminate\Http\JsonResponse;

class DoorHeartbeatController extends Controller
{
    public function __invoke(StoreDoorHeartbeatRequest $request, Door $door): JsonResponse
    {
        $report = $request->validated();

        DoorDevice::recordHeartbeat($door, $report);

        return response()->json([
            'enrolling' => CardEnrollment::isWaiting($door),
            'sync_required' => DoorDevice::isSyncRequested($door)
                || ! $door->matchesSyncEtag($report['etag'] ?? null),
            'open_door' => DoorDevice::claimOpenRequest($door),
            'lock_command' => DoorDevice::claimLockCommand($door),
        ]);
    }
}
