<?php

namespace Tests\Feature;

use App\Services\CharacterService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CharacterServiceTransactionTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function nothing_is_saved_when_creating_the_character_fails_halfway(): void
    {
        $data = [
            'name' => 'Broken',
            'dere_type_id' => 999,
            'new_weapon_name' => 'Ghost Blade',
            'new_goal_name' => 'Ghost Goal',
            'new_goal_description' => 'Should never be saved',
            'number' => 3,
            'height' => 160,
            'player_goal' => 'Fail on purpose',
        ];

        $this->assertThrows(
            fn () => app(CharacterService::class)->create($data),
            QueryException::class
        );

        $this->assertDatabaseMissing('weapons', ['name' => 'Ghost Blade']);
        $this->assertDatabaseMissing('character_goals', ['name' => 'Ghost Goal']);
        $this->assertDatabaseCount('characters', 0);
    }
}