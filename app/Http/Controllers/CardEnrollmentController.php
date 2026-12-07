<?php

namespace App\Http\Controllers;

use App\Models\Door;
use App\Support\CardEnrollment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CardEnrollmentController extends Controller
{
    public function start(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'door_id' => ['nullable', 'integer', 'exists:doors,id'],
        ]);

        if (! empty($validated['door_id'])) {
            $door = Door::query()->findOrFail($validated['door_id']);
            $state = CardEnrollment::start($door);

            return response()->json([
                'status' => $state['status'],
                'door_id' => $door->id,
                'door_name' => $door->name,
                'remaining_seconds' => CardEnrollment::TTL_SECONDS,
            ]);
        }

        $doors = Door::query()->orderBy('name')->get();

        if ($doors->isEmpty()) {
            return response()->json([
                'message' => 'Belum ada pintu terdaftar.',
            ], 422);
        }

        CardEnrollment::startMany($doors);

        return response()->json([
            'status' => 'waiting',
            'door_id' => null,
            'door_name' => 'semua reader',
            'remaining_seconds' => CardEnrollment::TTL_SECONDS,
        ]);
    }

    public function status(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'door_id' => ['nullable', 'integer', 'exists:doors,id'],
        ]);

        if (! empty($validated['door_id'])) {
            $door = Door::query()->findOrFail($validated['door_id']);

            return response()->json(CardEnrollment::status($door));
        }

        $doors = Door::query()->orderBy('name')->get();

        return response()->json(CardEnrollment::statusForDoors($doors));
    }

    public function cancel(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'door_id' => ['nullable', 'integer', 'exists:doors,id'],
        ]);

        if (! empty($validated['door_id'])) {
            $door = Door::query()->findOrFail($validated['door_id']);
            CardEnrollment::cancel($door);
        } else {
            CardEnrollment::cancelMany(Door::query()->get());
        }

        return response()->json([
            'status' => 'idle',
        ]);
    }
}
