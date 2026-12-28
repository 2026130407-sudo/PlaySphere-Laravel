<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What PlaySphere offers: games, challenges, achievements, heroes and badges. Filled by CatalogueSeeder. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('games', function (Blueprint $table) {
            $table->string('code', 40)->primary()->comment('also the file name in public/arcade');
            $table->string('title', 60);
            $table->string('category', 30)->index();
            $table->string('duration', 20);
            $table->string('description');
            $table->string('controls');
            $table->string('goal')->comment('the event that counts as a completed game');
            $table->boolean('earns_rewards')->default(true);
            // a result outside these limits cannot be a real win
            $table->unsignedBigInteger('min_score')->default(0);
            $table->unsignedBigInteger('max_score')->default(0);
            $table->string('multiplayer', 60)->nullable();
            $table->unsignedSmallInteger('position');
        });

        Schema::create('challenges', function (Blueprint $table) {
            $table->string('code', 20)->primary();
            $table->string('title', 60);
            $table->string('description');
            $table->string('metric', 20)->comment('what is counted today: mood, completions, distinct_games, hero, social');
            $table->unsignedSmallInteger('target');
            $table->unsignedInteger('xp');
            $table->unsignedSmallInteger('position');
        });

        Schema::create('achievements', function (Blueprint $table) {
            $table->string('code', 30)->primary();
            $table->string('description');
            $table->string('metric', 20)->comment('level, games, quests, xp, posts or distinct_games');
            $table->unsignedInteger('target');
            $table->unsignedSmallInteger('position');
        });

        Schema::create('avatars', function (Blueprint $table) {
            $table->string('code', 20)->primary()->comment('also the file name of the artwork');
            $table->string('name', 40);
            $table->string('role', 40);
            $table->string('category', 20)->index();
            $table->string('default_realm', 20);
            $table->unsignedSmallInteger('position');
        });

        Schema::create('vault_items', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->string('name', 60);
            $table->unsignedInteger('cost');
        });
    }

    public function down(): void
    {
        array_map(Schema::dropIfExists(...), ['vault_items', 'avatars', 'achievements', 'challenges', 'games']);
    }
};
