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
            'door_id' => ['required', 'integer', 'exists:doors,id'],
        ]);

        $door = Door::query()->findOrFail($validated['door_id']);
        $state = CardEnrollment::start($door);

        return response()->json([
            'status' => $state['status'],
            'door_id' => $door->id,
            'door_name' => $door->name,
            'remaining_seconds' => CardEnrollment::TTL_SECONDS,
        ]);
    }

    public function status(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'door_id' => ['required', 'integer', 'exists:doors,id'],
        ]);

        $door = Door::query()->findOrFail($validated['door_id']);

        return response()->json(CardEnrollment::status($door));
    }

    public function cancel(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'door_id' => ['required', 'integer', 'exists:doors,id'],
        ]);

        $door = Door::query()->findOrFail($validated['door_id']);
        CardEnrollment::cancel($door);

        return response()->json([
            'status' => 'idle',
        ]);
    }
}
