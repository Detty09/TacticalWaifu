<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('characters', function (Blueprint $table) {
            $table->dropForeign(['character_goal_id']);
            $table->dropForeign(['dere_type_id']);

            $table->foreign('character_goal_id')->references('id')->on('character_goals')->restrictOnDelete();
            $table->foreign('dere_type_id')->references('id')->on('dere_types')->restrictOnDelete();
        });

        Schema::table('character_item', function (Blueprint $table) {
            $table->dropForeign(['item_id']);
            $table->foreign('item_id')->references('id')->on('items')->restrictOnDelete();
        });

        Schema::table('character_weapon', function (Blueprint $table) {
            $table->dropForeign(['weapon_id']);
            $table->foreign('weapon_id')->references('id')->on('weapons')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('characters', function (Blueprint $table) {
            $table->dropForeign(['character_goal_id']);
            $table->dropForeign(['dere_type_id']);

            $table->foreign('character_goal_id')->references('id')->on('character_goals')->cascadeOnDelete();
            $table->foreign('dere_type_id')->references('id')->on('dere_types')->cascadeOnDelete();
        });

        Schema::table('character_item', function (Blueprint $table) {
            $table->dropForeign(['item_id']);
            $table->foreign('item_id')->references('id')->on('items')->cascadeOnDelete();
        });

        Schema::table('character_weapon', function (Blueprint $table) {
            $table->dropForeign(['weapon_id']);
            $table->foreign('weapon_id')->references('id')->on('weapons')->cascadeOnDelete();
        });
    }
};
