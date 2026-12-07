<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCardRequest;
use App\Http\Requests\UpdateCardRequest;
use App\Models\Card;
use App\Models\Door;
use App\Support\CardEnrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CardController extends Controller
{
    public function index(): View
    {
        return view('cards.index', [
            'cards' => Card::query()->with('doors')->orderBy('uid')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $doors = Door::query()->orderBy('name')->get();
        $autoEnroll = $doors->isNotEmpty() && ! $request->session()->hasOldInput('uid');

        if ($autoEnroll) {
            if ($doors->count() === 1) {
                CardEnrollment::start($doors->first());
            } else {
                CardEnrollment::startMany($doors);
            }
        }

        return view('cards.form', [
            'card' => null,
            'doors' => $doors,
            'autoEnroll' => $autoEnroll,
            'enrollTtlSeconds' => CardEnrollment::TTL_SECONDS,
        ]);
    }

    public function store(StoreCardRequest $request): RedirectResponse
    {
        $card = Card::query()->create($request->safe()->only([
            'uid',
            'holder_name',
            'is_active',
        ]));

        $card->doors()->sync($request->validated('door_ids') ?? []);

        CardEnrollment::cancelMany(Door::query()->get());

        return redirect()->route('cards.index');
    }

    public function edit(Card $card): View
    {
        return view('cards.form', [
            'card' => $card->load('doors'),
            'doors' => Door::query()->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateCardRequest $request, Card $card): RedirectResponse
    {
        $card->update($request->safe()->only([
            'uid',
            'holder_name',
            'is_active',
        ]));

        $card->doors()->sync($request->validated('door_ids') ?? []);

        return redirect()->route('cards.index');
    }

    public function destroy(Card $card): RedirectResponse
    {
        $card->delete();

        return redirect()->route('cards.index');
    }
}
