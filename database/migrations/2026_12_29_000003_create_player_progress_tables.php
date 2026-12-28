<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** What players do and earn. "day" is always the day in Malaysia, created_at is UTC. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_plays', function (Blueprint $table) {
            $table->id();
            $table->char('token', 22)->charset('ascii')->collation('ascii_bin')->unique()->comment('ticket the browser needs to report a result');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('game', 40);
            $table->boolean('counted')->comment('0 = same game reopened within two minutes');
            $table->date('day');
            $table->dateTime('started_at', 3);
            $table->foreign('game')->references('code')->on('games')->restrictOnDelete();
            $table->index(['user_id', 'started_at']);
        });

        Schema::create('game_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('play_id')->nullable()->comment('empty for imported records')->constrained('game_plays')->nullOnDelete();
            $table->unsignedInteger('event_no')->nullable();
            $table->string('game', 40);
            $table->unsignedBigInteger('score')->default(0);
            $table->unsignedInteger('seconds')->default(0);
            $table->enum('result', ['reward', 'repeat', 'cap']);
            $table->enum('source', ['server', 'import'])->default('server');
            $table->date('day');
            $table->dateTime('created_at', 3);
            $table->foreign('game')->references('code')->on('games')->restrictOnDelete();
            $table->unique(['play_id', 'event_no']); // one result can never be counted twice
            $table->index(['user_id', 'game', 'created_at']);
            $table->index(['user_id', 'day']);
        });

        Schema::create('reward_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('ref', 60)->comment('what was rewarded, e.g. game:2048:2026-12-28');
            $table->enum('kind', ['game', 'quest', 'mood', 'post', 'vault']);
            $table->string('game', 40)->nullable();
            $table->string('label', 100);
            $table->unsignedInteger('xp');
            $table->integer('points');
            $table->enum('source', ['server', 'import'])->default('server')->comment('server = checked while playing, import = worked out again from guest records');
            $table->date('day');
            $table->dateTime('created_at', 3);
            $table->foreign('game')->references('code')->on('games')->restrictOnDelete();
            $table->unique(['user_id', 'ref']); // the database itself refuses a second reward
            $table->index(['user_id', 'day']);
            $table->index(['source', 'day', 'user_id', 'xp']); // leaderboard
        });
        DB::statement('ALTER TABLE '.DB::getTablePrefix()."reward_transactions ADD CONSTRAINT reward_points_check CHECK (points >= 0 OR kind = 'vault')");

        Schema::create('user_achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('achievement', 30);
            $table->enum('source', ['server', 'import'])->default('server');
            $table->dateTime('unlocked_at', 3)->nullable()->comment('empty when the original date is unknown');
            $table->foreign('achievement')->references('code')->on('achievements')->restrictOnDelete();
            $table->unique(['user_id', 'achievement']);
        });

        Schema::create('mood_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('mood', 20);
            $table->unsignedTinyInteger('score');
            $table->date('day');
            $table->dateTime('created_at', 3);
            $table->index(['user_id', 'day']);
        });

        Schema::create('activity_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('kind', ['hero', 'social']);
            $table->date('day');
            $table->unique(['user_id', 'kind', 'day']);
        });

        Schema::create('activity_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('kind', ['ach', 'level', 'avatar']);
            $table->string('label', 120);
            $table->dateTime('created_at', 3);
            $table->index(['user_id', 'id']);
        });

        Schema::create('avatar_selections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('hero', 20);
            $table->string('aura', 20)->default('');
            $table->string('realm', 20);
            $table->boolean('is_active')->nullable()->comment('1 = current hero, empty = saved look only');
            $table->dateTime('updated_at', 3);
            $table->foreign('hero')->references('code')->on('avatars')->restrictOnDelete();
            $table->unique(['user_id', 'hero']);
            $table->unique(['user_id', 'is_active']); // only one current hero
        });

        Schema::create('user_game_saves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // no foreign key: "_shared" holds counters that belong to several games
            $table->string('game', 40);
            $table->unsignedInteger('revision');
            $table->mediumText('data')->comment('JSON object: storage key to text; never proof of XP');
            $table->dateTime('updated_at', 3);
            $table->unique(['user_id', 'game']);
        });
        DB::statement('ALTER TABLE '.DB::getTablePrefix().'user_game_saves ADD CONSTRAINT save_json_check CHECK (JSON_VALID(data))');

        Schema::create('guest_imports', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->comment('one import per account')->constrained()->cascadeOnDelete();
            $table->char('guest_id', 32)->unique()->comment('one account per guest profile');
            $table->json('summary');
            $table->dateTime('created_at', 3);
        });
    }

    public function down(): void
    {
        array_map(Schema::dropIfExists(...), ['guest_imports', 'user_game_saves', 'avatar_selections', 'activity_log', 'activity_days',
            'mood_entries', 'user_achievements', 'reward_transactions', 'game_completions', 'game_plays']);
    }
};
