<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('character_goals', function (Blueprint $table) {
            $table->boolean('is_official')->default(false)->after('description');
        });

        Schema::table('weapons', function (Blueprint $table) {
            $table->boolean('is_official')->default(false)->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('character_goals', function (Blueprint $table) {
            $table->dropColumn('is_official');
        });

        Schema::table('weapons', function (Blueprint $table) {
            $table->dropColumn('is_official');
        });
    }
};
