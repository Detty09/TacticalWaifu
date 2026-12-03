<?php

namespace Tests\Feature;

use App\Models\Character;
use App\Models\Weapon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MigrationRollbackTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function all_migrations_can_be_rolled_back_with_data_in_the_tables(): void
    {
        $character = Character::factory()->create();
        $character->weapons()->attach(Weapon::factory()->create());

        $this->artisan('migrate:reset')->assertSuccessful();

        $this->assertFalse(Schema::hasTable('characters'));
    }
}
