<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDoorRequest;
use App\Http\Requests\UpdateDoorRequest;
use App\Models\Door;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DoorController extends Controller
{
    public function index(): View
    {
        return view('doors.index', [
            'doors' => Door::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('doors.form', [
            'door' => null,
        ]);
    }

    public function store(StoreDoorRequest $request): RedirectResponse
    {
        Door::query()->create($request->safe()->only([
            'name',
            'slug',
            'location',
            'unlock_seconds',
            'is_active',
        ]));

        return redirect()->route('doors.index');
    }

    public function edit(Door $door): View
    {
        return view('doors.form', [
            'door' => $door,
        ]);
    }

    public function update(UpdateDoorRequest $request, Door $door): RedirectResponse
    {
        $door->update($request->safe()->only([
            'name',
            'location',
            'unlock_seconds',
            'is_active',
        ]));

        return redirect()->route('doors.index');
    }
}
