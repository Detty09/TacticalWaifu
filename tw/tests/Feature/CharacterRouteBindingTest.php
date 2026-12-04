<?php

namespace Tests\Feature;

use App\Models\Character;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CharacterRouteBindingTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function character_urls_use_the_uuid(): void
    {
        $character = Character::factory()->create();

        $this->assertSame(url("/character/{$character->uuid}"), route('character.show', $character));
        $this->assertSame(url("/character/{$character->uuid}/pdf"), route('character.pdf', $character));
    }

    #[Test]
    public function unknown_uuid_returns_404_on_every_character_page(): void
    {
        $unknown = (string) Str::uuid();

        $this->get("/character/{$unknown}")->assertNotFound();
        $this->get("/character/{$unknown}/pdf")->assertNotFound();
        $this->get("/character/{$unknown}/pdf/download")->assertNotFound();
    }

    #[Test]
    public function character_cannot_be_opened_by_its_numeric_id(): void
    {
        $character = Character::factory()->create();

        $this->get("/character/{$character->id}")->assertNotFound();
    }
}
