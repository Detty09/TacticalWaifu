<?php

namespace Tests\Feature;

use App\Models\CharacterGoal;
use App\Models\DereType;
use App\Models\Weapon;
use Database\Seeders\CharacterGoalsSeeder;
use Database\Seeders\WeaponsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OfficialLookupsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function create_page_lists_only_official_goals_and_weapons(): void
    {
        CharacterGoal::factory()->create(['name' => 'Official Goal']);
        CharacterGoal::factory()->create(['name' => 'Someones Custom Goal', 'is_official' => false]);
        Weapon::factory()->create(['name' => 'Official Blade']);
        Weapon::factory()->create(['name' => 'Someones Custom Blade', 'is_official' => false]);

        $this->get(route('character.new'))
            ->assertOk()
            ->assertSee('Official Goal')
            ->assertDontSee('Someones Custom Goal')
            ->assertSee('Official Blade')
            ->assertDontSee('Someones Custom Blade');
    }

    #[Test]
    public function custom_goal_and_weapon_of_another_user_cannot_be_selected_by_id(): void
    {
        $customGoal = CharacterGoal::factory()->create(['is_official' => false]);
        $customWeapon = Weapon::factory()->create(['is_official' => false]);

        $this->post(route('character.store'), [
            'name' => 'Amara',
            'dere_type_id' => DereType::factory()->create()->id,
            'character_goal_id' => $customGoal->id,
            'weapon_id' => $customWeapon->id,
            'number' => 3,
            'height' => 150,
            'player_goal' => 'Protect everyone',
        ])->assertSessionHasErrors(['character_goal_id', 'weapon_id']);

        $this->assertDatabaseMissing('characters', ['name' => 'Amara']);
    }

    #[Test]
    public function goal_and_weapon_created_by_a_user_are_not_official(): void
    {
        $this->post(route('character.store'), [
            'name' => 'Alice',
            'dere_type_id' => DereType::factory()->create()->id,
            'new_weapon_name' => 'Laser Sword',
            'new_goal_name' => 'Save the World',
            'new_goal_description' => 'Epic goal description',
            'number' => 3,
            'height' => 170,
            'player_goal' => 'Win the game',
        ])->assertRedirect();

        $this->assertDatabaseHas('weapons', ['name' => 'Laser Sword', 'is_official' => false]);
        $this->assertDatabaseHas('character_goals', ['name' => 'Save the World', 'is_official' => false]);
    }

    #[Test]
    public function seeders_mark_their_rows_official_and_can_run_twice(): void
    {
        $this->seed([CharacterGoalsSeeder::class, WeaponsSeeder::class]);
        $this->seed([CharacterGoalsSeeder::class, WeaponsSeeder::class]);

        $this->assertSame(6, CharacterGoal::official()->count());
        $this->assertSame(4, Weapon::official()->count());
        $this->assertSame(4, Weapon::count());
    }
}
