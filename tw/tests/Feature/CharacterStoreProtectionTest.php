<?php

namespace Tests\Feature;

use App\Models\Character;
use App\Models\CharacterGoal;
use App\Models\DereType;
use App\Models\Item;
use App\Models\Weapon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CharacterStoreProtectionTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Alice',
            'dere_type_id' => DereType::factory()->create()->id,
            'character_goal_id' => CharacterGoal::factory()->create()->id,
            'weapon_id' => Weapon::factory()->create()->id,
            'number' => 3,
            'height' => 160,
            'player_goal' => 'Win the game',
        ], $overrides);
    }

    #[Test]
    public function hidden_manual_items_field_is_ignored(): void
    {
        $this->post(route('character.store'), $this->validData([
            'manual_items' => "Spam item 1\nSpam item 2\nSpam item 3",
        ]))->assertRedirect();

        $this->assertSame(1, Character::count());
        $this->assertSame(0, Item::count());
    }

    #[Test]
    public function character_creation_is_rate_limited_after_five_per_minute(): void
    {
        $data = $this->validData();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('character.store'), $data)
                ->assertRedirect()
                ->assertSessionHasNoErrors();
        }

        $this->from(route('character.new'))
            ->post(route('character.store'), $data)
            ->assertRedirect(route('character.new'))
            ->assertSessionHas('error', fn(string $message) => str_starts_with($message, 'Too many attempts.'));

        $this->assertSame(5, Character::count());

        $this->travel(61)->seconds();

        $this->post(route('character.store'), $data)->assertRedirect();

        $this->assertSame(6, Character::count());
    }

    #[Test]
    public function throttled_form_keeps_input_but_not_the_password(): void
    {
        $data = $this->validData(['password' => 'secret123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('character.store'), $data);
        }

        $this->from(route('character.new'))
            ->post(route('character.store'), $data)
            ->assertSessionHasInput('name', 'Alice')
            ->assertSessionHasInput('player_goal', 'Win the game');

        $this->assertArrayNotHasKey('password', session()->getOldInput());
    }
}
