<?php

namespace App\Http\Controllers;

use App\Models\Door;
use App\Support\DoorDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Matikan atau hidupkan kunci pintu dari dashboard. Saat kunci dimatikan, ESP32 membiarkan
 * pintu terbuka terus sampai kunci dihidupkan lagi dari dashboard atau tombol reset ESP32.
 */
class DoorLockModeController extends Controller
{
    public function __invoke(Request $request, Door $door): JsonResponse
    {
        $disabled = $request->validate([
            'disabled' => ['required', 'boolean'],
        ])['disabled'];
        $disabled = filter_var($disabled, FILTER_VALIDATE_BOOLEAN);

        if (! DoorDevice::isOnline($door)) {
            return response()->json([
                'message' => 'ESP32 sedang offline, jadi status kunci belum bisa diubah dari dashboard.',
            ], 409);
        }

        if ($disabled && ! $door->is_active) {
            return response()->json([
                'message' => 'Pintu nonaktif. Aktifkan lewat halaman Pintu sebelum mematikan kuncinya.',
            ], 409);
        }

        DoorDevice::requestLockDisabled($door, $disabled);

        return response()->json(DoorDevice::summary($door), 202);
    }
}
