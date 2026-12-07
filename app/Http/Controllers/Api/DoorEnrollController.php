<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Card;
use App\Models\Door;
use App\Support\CardEnrollment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DoorEnrollController extends Controller
{
    public function show(Door $door): JsonResponse
    {
        return response()->json([
            'enrolling' => CardEnrollment::isWaiting($door),
        ]);
    }

    public function store(Request $request, Door $door): JsonResponse
    {
        if (is_string($request->input('uid'))) {
            $request->merge([
                'uid' => Card::normalizeUid($request->input('uid')),
            ]);
        }

        $validated = $request->validate([
            'uid' => ['required', 'string', 'regex:/^[0-9A-F]{8}$|^[0-9A-F]{14}$/'],
        ]);

        $captured = CardEnrollment::capture($door, $validated['uid']);

        if ($captured === null) {
            return response()->json([
                'captured' => false,
                'message' => 'Pintu tidak sedang dalam mode tambah kartu.',
            ], 409);
        }

        return response()->json([
            'captured' => true,
            'uid' => $captured['uid'],
        ]);
    }
}
