<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use App\Models\Character;
use App\Models\CharacterGoal;
use App\Models\DereType;
use App\Models\Weapon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use Illuminate\Support\Str;

class CharacterFeatureTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function user_can_create_a_character()
    {
        $dereType = DereType::factory()->create();
        $goal = CharacterGoal::factory()->create();
        $weapon = Weapon::factory()->create();

        $response = $this->post(route('character.store'), [
            'name' => 'Amara',
            'dere_type_id' => $dereType->id,
            'character_goal_id' => $goal->id,
            'hair_color_hex' => '#ffcc00',
            'eye_color_hex' => '#3366ff',
            'number' => 3,
            'height' => 150,
            'player_goal' => 'Protect everyone',
            'weapon_id' => $weapon->id,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('characters', [
            'name' => 'Amara',
            'hair_color_hex' => '#ffcc00',
            'eye_color_hex' => '#3366ff',
            'height_cm' => 150,
        ]);
    }

    #[Test]
    public function user_can_create_a_character_with_new_weapon_and_goal()
    {
        $response = $this->post(route('character.store'), [
            'name' => 'Alice',
            'dere_type_id' => DereType::factory()->create()->id,
            'weapon_id' => null,
            'new_weapon_name' => 'Laser Sword',
            'character_goal_id' => null,
            'new_goal_name' => 'Save the World',
            'new_goal_description' => 'Epic goal description',
            'number' => 3,
            'height' => 170,
            'player_goal' => 'Win the game',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('weapons', ['name' => 'Laser Sword']);
        $this->assertDatabaseHas('character_goals', ['name' => 'Save the World', 'description' => 'Epic goal description',]);
    }

    #[Test]
    public function name_is_required()
    {
        $response = $this->post(route('character.store'), []);

        $response->assertSessionHasErrors('name');
    }

    #[Test]
    public function height_must_be_between_120_and_210()
    {
        $dereType = DereType::factory()->create();
        $goal = CharacterGoal::factory()->create();

        $response = $this->post(route('character.store'), [
            'name' => 'Shorty',
            'dere_type_id' => $dereType->id,
            'character_goal_id' => $goal->id,
            'hair_color_hex' => '#ffffff',
            'eye_color_hex' => '#000000',
            'number' => 3,
            'height' => 50,
            'player_goal' => 'Test',
        ]);

        $response->assertSessionHasErrors('height');
    }

    #[Test]
    public function character_can_be_found_by_uuid()
    {
        $character = Character::factory()->create();

        $response = $this->post(route('character.find'), [
            'uuid' => $character->uuid,
        ]);
        $response->assertRedirect(route('character.show', $character->uuid));
    }

    #[Test]
    public function protected_character_requires_password()
    {
        $character = Character::factory()->create([
            'access_password' => bcrypt('secret'),
        ]);

        $response = $this->post(route('character.find'), [
            'uuid' => $character->uuid,
        ]);

        $response->assertSessionHas('error');
    }

    #[Test]
    public function user_can_create_a_password_protected_character(): void
    {
        $response = $this->post(route('character.store'), [
            'name' => 'Bob',
            'dere_type_id' => DereType::factory()->create()->id,
            'weapon_id' => Weapon::factory()->create()->id,
            'character_goal_id' => CharacterGoal::factory()->create()->id,
            'number' => 2,
            'height' => 160,
            'player_goal' => 'Survive',
            'password' => 'secret123',
        ]);

        $character = Character::latest()->first();
        $this->assertNotNull($character->access_password);
        $this->assertTrue(Hash::check('secret123', $character->access_password));
    }

    #[Test]
    public function cannot_create_character_without_required_fields(): void
    {
        $response = $this->post(route('character.store'), []);
        $response->assertSessionHasErrors(['name', 'dere_type_id', 'number', 'height', 'player_goal']);
    }

    #[Test]
    public function character_pdf_can_be_generated(): void
    {
        $character = Character::factory()->create();
        $response = $this->get(route('character.pdf', $character->uuid));
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }

    #[Test]
    public function test_new_goal_requires_a_description(): void
    {
        $response = $this->post(route('character.store'), [
            'name' => 'Alice',
            'dere_type_id' => DereType::factory()->create()->id,
            'new_weapon_name' => 'Laser Sword',
            'new_goal_name' => 'Save the World',
            'number' => 3,
            'height' => 170,
            'player_goal' => 'Win',
        ]);

        $response->assertSessionHasErrors('new_goal_description');
    }

    #[Test]
    public function test_new_goal_is_normalised(): void
    {
        $this->post(route('character.store'), [
            'name' => 'Alice',
            'dere_type_id' => DereType::factory()->create()->id,
            'new_weapon_name' => 'Laser Sword',
            'new_goal_name' => '  save   the world ',
            'new_goal_description' => 'epic goal',
            'number' => 3,
            'height' => 170,
            'player_goal' => 'Win',
        ]);

        $this->assertDatabaseHas('character_goals', [
            'name' => 'Save the world',
            'description' => 'Epic goal',
        ]);
    }

    #[Test]
    public function test_create_page_lists_goal_name_and_description(): void
    {
        CharacterGoal::factory()->create([
            'name' => 'Save the world',
            'description' => 'Epic goal',
        ]);

        $this->get(route('character.new'))
            ->assertOk()
            ->assertSee('Save the world — Epic goal');
    }

    #[Test]
    public function test_failed_validation_redirects_back_with_errors_and_input(): void
    {
        $response = $this->from(route('character.new'))->post(route('character.store'), [
            'name' => 'Amara',
            'hair_color_hex' => '#zzz',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('character.new'));
        $response->assertSessionHasErrors('hair_color_hex');
        $response->assertSessionHasInput('name', 'Amara');
        $this->assertNull(session()->getOldInput('password'));
    }

    #[Test]
    public function test_form_shows_old_input_and_errors_after_failed_validation(): void
    {
        $this->followingRedirects()
            ->from(route('character.new'))
            ->post(route('character.store'), ['name' => 'Amara', 'hair_color_hex' => '#zzz'])
            ->assertOk()
            ->assertSee('value="Amara"', false)
            ->assertSee('Please fix the following');
    }

    #[Test]
    public function find_returns_404_json_for_unknown_character(): void
    {
        $this->postJson(route('character.find'), ['uuid' => (string) Str::uuid()])
            ->assertNotFound()
            ->assertJson(['error' => 'Character not found.']);
    }

    #[Test]
    public function find_returns_403_json_for_wrong_password(): void
    {
        $character = Character::factory()->withPassword('secret')->create();

        $this->postJson(route('character.find'), ['uuid' => $character->uuid, 'password' => 'wrong'])
            ->assertForbidden()
            ->assertJson(['error' => 'Password required or incorrect.']);
    }

    #[Test]
    public function find_returns_422_json_for_invalid_uuid(): void
    {
        $this->postJson(route('character.find'), ['uuid' => 'not-a-uuid'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('uuid');
    }

    #[Test]
    public function find_with_correct_password_grants_access(): void
    {
        $character = Character::factory()->withPassword('secret')->create();

        $this->postJson(route('character.find'), ['uuid' => $character->uuid, 'password' => 'secret'])
            ->assertOk()
            ->assertJson(['redirect' => route('character.show', $character->uuid)]);

        $this->assertTrue(session("character_access.{$character->uuid}"));
        $this->get(route('character.show', $character->uuid))->assertOk();
    }

    #[Test]
    public function creator_can_view_their_password_protected_character(): void
    {
        $response = $this->post(route('character.store'), [
            'name' => 'Bob',
            'dere_type_id' => DereType::factory()->create()->id,
            'weapon_id' => Weapon::factory()->create()->id,
            'character_goal_id' => CharacterGoal::factory()->create()->id,
            'number' => 2,
            'height' => 160,
            'player_goal' => 'Survive',
            'password' => 'secret123',
        ]);

        $character = Character::latest('id')->first();

        $response->assertRedirect(route('character.show', $character->uuid));
        $this->get(route('character.show', $character->uuid))->assertOk();
    }
}
