<?php

namespace Tests\Feature;

use App\Models\Character;
use App\Models\CharacterGoal;
use Illuminate\Database\Eloquent\LazyLoadingViolationException;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** @test */
class EloquentStrictModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_attributes_are_not_silently_discarded(): void
    {
        $this->expectException(MassAssignmentException::class);

        new CharacterGoal(['name' => 'Test', 'bogus' => 1]);
    }

    public function test_lazy_loading_in_a_collection_is_prevented(): void
    {
        Character::factory()->count(2)->create();

        $this->expectException(LazyLoadingViolationException::class);

        Character::all()->each(fn ($character) => $character->dereType);
    }
}