<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use App\Models\Character;
use App\Models\CharacterGoal;
use App\Models\DereType;
use App\Models\EyeColor;
use App\Models\HairColor;
use App\Models\Item;
use App\Models\Weapon;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Http\Requests\StoreCharacterRequest;
use App\Services\CharacterService;
use App\Services\CharacterAccessService;
use App\Http\Requests\FindCharacterRequest;


class CharacterController extends Controller
{
    public function create()
    {
        return view('character.newcharacter', [
            'deretypes' => DereType::all(),
            'hairColors' => HairColor::all(),
            'eyeColors' => EyeColor::all(),
            'characterGoals' => CharacterGoal::official()->get(),
            'items' => Item::all(),
            'weapons' => Weapon::official()->get(),
        ]);
    }

    public function store(
        StoreCharacterRequest $request,
        CharacterService $characterService,
        CharacterAccessService $accessService,
    ): RedirectResponse {
        $character = $characterService->create($request->validated());

        $accessService->grant($character);

        return redirect()
            ->route('character.show', $character->uuid)
            ->with('success', 'Character created successfully!');
    }

    public function find(FindCharacterRequest $request, CharacterAccessService $accessService): JsonResponse|RedirectResponse
    {
        $data = $request->validated();

        $character = Character::where('uuid', $data['uuid'])->first();

        if (! $character) {
            return $this->error($request, 'Character not found.', 404);
        }

        if ($character->access_password) {
            if (! isset($data['password']) || ! Hash::check($data['password'], $character->access_password)) {
                return $this->error($request, 'Password required or incorrect.', 403);
            }

            $accessService->grant($character);
        }

        $redirect = route('character.show', $character->uuid);

        return $request->expectsJson()
            ? response()->json(['redirect' => $redirect])
            : redirect($redirect);
    }

    public function show(string $uuid, CharacterAccessService $accessService)
    {

        $character = Character::where('uuid', $uuid)->firstOrFail();
        $accessService->authorize($character);

        return view('character.charactersheet', compact('character'));
    }

    public function pdf(string $uuid, CharacterAccessService $accessService)
    {
        $character = Character::where('uuid', $uuid)->firstOrFail();
        $accessService->authorize($character);

        return Pdf::loadView('character.pdf', compact('character'))
            ->stream("character-{$character->uuid}.pdf");
    }

    public function pdfDownload(string $uuid, CharacterAccessService $accessService)
    {
        $character = Character::where('uuid', $uuid)->firstOrFail();
        $accessService->authorize($character);

        return Pdf::loadView('character.pdf', compact('character'))
            ->download("character-{$character->uuid}.pdf");
    }

    private function error(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['error' => $message], $status)
            : back()->withInput()->with('error', $message);
    }
}
