<?php

namespace Tests\Feature;

use App\Models\Character;
use App\Models\CharacterGoal;
use App\Models\Weapon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ForeignKeyRulesTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function goal_used_by_a_character_cannot_be_deleted(): void
    {
        $character = Character::factory()->create();

        $this->assertThrows(
            fn () => $character->characterGoal->delete(),
            QueryException::class
        );

        $this->assertModelExists($character);
    }

    #[Test]
    public function dere_type_used_by_a_character_cannot_be_deleted(): void
    {
        $character = Character::factory()->create();

        $this->assertThrows(
            fn () => $character->dereType->delete(),
            QueryException::class
        );

        $this->assertModelExists($character);
    }

    #[Test]
    public function weapon_used_by_a_character_cannot_be_deleted(): void
    {
        $character = Character::factory()->create();
        $weapon = Weapon::factory()->create();
        $character->weapons()->attach($weapon);

        $this->assertThrows(
            fn () => $weapon->delete(),
            QueryException::class
        );

        $this->assertModelExists($weapon);
    }

    #[Test]
    public function deleting_a_character_removes_its_weapon_links_but_not_the_weapon(): void
    {
        $character = Character::factory()->create();
        $weapon = Weapon::factory()->create();
        $character->weapons()->attach($weapon);

        $character->delete();

        $this->assertDatabaseMissing('character_weapon', ['character_id' => $character->id]);
        $this->assertModelExists($weapon);
    }

    #[Test]
    public function unused_goal_can_be_deleted(): void
    {
        $goal = CharacterGoal::factory()->create();

        $goal->delete();

        $this->assertModelMissing($goal);
    }
}
