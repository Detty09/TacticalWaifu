<?php

namespace App\Services;

use App\Models\Character;

class CharacterAccessService
{
    public function grant(Character $character): void
    {
        session()->put($this->key($character), true);
    }

    public function authorize(Character $character): void
    {
        if (! $character->access_password) {
            return;
        }

        if (! session()->get($this->key($character), false)) {
            abort(403, 'Unauthorized');
        }
    }

    private function key(Character $character): string
    {
        return "character_access.{$character->uuid}";
    }
}
