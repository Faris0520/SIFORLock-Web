<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\Door;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard', [
            'activeCards' => Card::query()->where('is_active', true)->count(),
            'totalCards' => Card::query()->count(),
            'doors' => Door::query()->orderBy('name')->get(),
        ]);
    }
}
