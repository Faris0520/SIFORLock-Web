<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use App\Models\Door;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccessLogController extends Controller
{
    public function index(Request $request): View
    {
        $doorId = $request->integer('door');

        return view('logs.index', [
            'doors' => Door::query()->orderBy('name')->get(),
            'selectedDoor' => $doorId > 0 ? $doorId : null,
            'logs' => AccessLog::query()
                ->with(['door:id,name', 'card:id,uid,holder_name'])
                ->when($doorId > 0, fn ($query) => $query->where('door_id', $doorId))
                ->orderByDesc('accessed_at')
                ->orderByDesc('id')
                ->paginate(50)
                ->withQueryString(),
        ]);
    }
}
