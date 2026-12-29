<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Game Management. The games table stays the one list of games: it only gets more columns, so every record of a player keeps
 * pointing to the same game. The 24 built-in games become published games of the source "builtin".
 */
return new class extends Migration
{
    private const CATEGORIES = ['Arcade', 'Puzzle', 'Strategy', 'Sports', 'Memory', 'Quiz', 'Casual', 'Adventure', 'Relaxation', 'Educational', 'Other'];

    /** The levels of the guides in Play & Learn (public/js/tutorials.js). */
    private const DIFFICULTY = [
        'easy' => ['2048', 'bingo', 'block-blast', 'candy-crush', 'connect-four', 'liquid-sort', 'match-it-up', 'pac-man', 'ping-pong', 'snake', 'tic-tac-toe', 'world-flags-quiz'],
        'medium' => ['ball-pool', 'bull-rush', 'clatter-street', 'clumsy-bird', 'cyber-recon', 'feather-rally', 'last-delivery', 'snaker-io', 'star-circuit', 'sudoku', 'till-town'],
        'hard' => ['lantern-fist'],
    ];

    public function up(): void
    {
        Schema::create('game_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 30)->unique();
            $table->timestamps();
        });
        DB::table('game_categories')->insert(array_map(fn ($name) => ['name' => $name, 'created_at' => now(), 'updated_at' => now()], self::CATEGORIES));

        Schema::create('game_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('domain', 190)->unique()->comment('the exact host name, for example play.example.com');
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('game_versions', function (Blueprint $table) {
            $table->id();
            $table->string('game', 40);
            $table->unsignedInteger('number');
            $table->string('status', 12)->comment('validating, ready, failed or removed');
            $table->string('folder', 80)->nullable()->unique()->comment('inside the packages folder; empty when nothing was stored');
            $table->string('file_name', 150)->comment('name of the uploaded ZIP file, only for display');
            $table->unsignedBigInteger('zip_bytes');
            $table->char('zip_sha256', 64)->charset('ascii')->collation('ascii_bin');
            $table->unsignedInteger('file_count')->default(0);
            $table->unsignedBigInteger('unpacked_bytes')->default(0);
            $table->string('entry', 240)->nullable()->comment('where index.html was found in the ZIP file');
            $table->json('summary')->nullable()->comment('number of files of each type');
            $table->json('problems')->nullable()->comment('why the ZIP file was refused');
            $table->foreignId('uploaded_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
            $table->foreign('game')->references('code')->on('games')->restrictOnDelete();
            $table->unique(['game', 'number']);
            $table->index(['status', 'created_at']);
        });

        Schema::table('games', function (Blueprint $table) {
            $table->string('controls', 1000)->change();
            $table->string('source', 10)->default('builtin')->index()->comment('builtin, upload or external');
            $table->string('status', 12)->default('published')->index();
            $table->string('difficulty', 10)->nullable()->index();
            $table->text('full_description')->nullable();
            $table->string('tags')->nullable()->comment('separated by commas');
            $table->string('cover_path')->nullable()->comment('empty: public/assets/images/games/<code>.webp');
            $table->string('picture_path')->nullable();
            $table->foreignId('active_version_id')->nullable()->constrained('game_versions')->restrictOnDelete();
            $table->foreignId('provider_id')->nullable()->constrained('game_providers')->restrictOnDelete();
            $table->string('external_url', 500)->nullable();
            $table->string('embed_title', 100)->nullable();
            $table->timestamp('embed_checked_at')->nullable()->comment('an administrator saw the external game run in the preview');
            // true only for games whose completion the server can check; no form changes it
            $table->boolean('completion_verified')->default(false);
            $table->unsignedSmallInteger('reward_xp')->nullable()->comment('empty: the usual amount in config/playsphere.php');
            $table->unsignedSmallInteger('reward_points')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('category')->references('name')->on('game_categories')->cascadeOnUpdate()->restrictOnDelete();
        });

        // Snaker.io earns no rewards and has no completion that could be checked, so it stays without rewards
        DB::table('games')->where('earns_rewards', true)->update(['completion_verified' => true]);

        foreach (self::DIFFICULTY as $difficulty => $codes) {
            DB::table('games')->whereIn('code', $codes)->update(['difficulty' => $difficulty]);
        }

        // the database itself refuses rewards for a game whose completion cannot be checked
        DB::statement('ALTER TABLE '.DB::getTablePrefix()."games ADD CONSTRAINT games_reward_check CHECK (earns_rewards = 0 OR (completion_verified = 1 AND source = 'builtin'))");

        Schema::table('admin_activity_logs', function (Blueprint $table) {
            $table->string('subject_code', 40)->nullable()->after('subject_id')->index()->comment('the code of a game; other records use subject_id');
        });
    }

    public function down(): void
    {
        if (DB::table('games')->where('source', '!=', 'builtin')->exists()) {
            throw new RuntimeException('Stopped for safety: there are games that were added in Game Management. Undoing this step would delete them.');
        }

        Schema::table('admin_activity_logs', fn (Blueprint $table) => $table->dropColumn('subject_code'));
        DB::statement('ALTER TABLE '.DB::getTablePrefix().'games DROP CHECK games_reward_check');
        Schema::table('games', function (Blueprint $table) {
            $table->dropForeign(['category']);
            array_map($table->dropConstrainedForeignId(...), ['active_version_id', 'provider_id', 'created_by', 'updated_by', 'published_by']);
            $table->dropColumn(['source', 'status', 'difficulty', 'full_description', 'tags', 'cover_path', 'picture_path', 'external_url', 'embed_title',
                'embed_checked_at', 'completion_verified', 'reward_xp', 'reward_points', 'published_at', 'created_at', 'updated_at', 'deleted_at']);
        });
        array_map(Schema::dropIfExists(...), ['game_versions', 'game_providers', 'game_categories']);
    }
};
