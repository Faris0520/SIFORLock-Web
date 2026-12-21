<?php

namespace App\Http\Controllers;

use App\Models\Door;
use App\Support\DoorDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DoorOpenController extends Controller
{
    public function __invoke(Request $request, Door $door): JsonResponse
    {
        if (! $door->is_active) {
            return response()->json([
                'message' => 'Pintu nonaktif. Aktifkan lewat halaman Pintu sebelum membukanya.',
            ], 409);
        }

        if (! DoorDevice::isOnline($door)) {
            return response()->json([
                'message' => 'ESP32 sedang offline, jadi pintu belum bisa dibuka dari dashboard.',
            ], 409);
        }

        DoorDevice::requestOpen($door, $request->user());

        return response()->json(DoorDevice::summary($door), 202);
    }
}
