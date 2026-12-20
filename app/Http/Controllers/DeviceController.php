<?php

namespace App\Http\Controllers;

use App\Models\Door;
use App\Support\DoorDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DeviceController extends Controller
{
    public function index(): View
    {
        return view('devices.index', [
            'doors' => Door::query()->orderBy('name')->get(),
        ]);
    }

    public function status(): JsonResponse
    {
        return response()->json([
            'devices' => Door::query()
                ->orderBy('name')
                ->get()
                ->map(fn (Door $door): array => DoorDevice::summary($door)),
        ]);
    }

    public function sync(Door $door): JsonResponse
    {
        if (! DoorDevice::isOnline($door)) {
            return response()->json([
                'message' => 'ESP32 sedang offline. Sinkronisasi berjalan otomatis saat terhubung lagi.',
            ], 409);
        }

        DoorDevice::requestSync($door);

        return response()->json(DoorDevice::summary($door), 202);
    }
}
