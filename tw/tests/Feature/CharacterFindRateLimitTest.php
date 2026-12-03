<?php

namespace Tests\Feature;

use App\Models\Character;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CharacterFindRateLimitTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function find_is_rate_limited_after_five_attempts(): void
    {
        $character = Character::factory()->withPassword('secret')->create();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('character.find'), ['uuid' => $character->uuid, 'password' => 'wrong'])
                ->assertForbidden();
        }

        $this->postJson(route('character.find'), ['uuid' => $character->uuid, 'password' => 'wrong'])
            ->assertStatus(429)
            ->assertHeader('Retry-After');
    }

    #[Test]
    public function rate_limit_does_not_block_other_characters_below_ip_limit(): void
    {
        $locked = Character::factory()->withPassword('secret')->create();
        $other = Character::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('character.find'), ['uuid' => $locked->uuid, 'password' => 'wrong']);
        }

        $this->postJson(route('character.find'), ['uuid' => $other->uuid])
            ->assertOk();
    }

    #[Test]
    public function throttled_form_post_redirects_back_with_message(): void
    {
        $character = Character::factory()->withPassword('secret')->create();

        for ($i = 0; $i < 5; $i++) {
            $this->from('/')->post(route('character.find'), ['uuid' => $character->uuid, 'password' => 'wrong']);
        }

        $this->from('/')->post(route('character.find'), ['uuid' => $character->uuid, 'password' => 'wrong'])
            ->assertRedirect('/')
            ->assertSessionHas('error', fn (string $message) => str_starts_with($message, 'Too many attempts. Please try again in'));
    }
}
