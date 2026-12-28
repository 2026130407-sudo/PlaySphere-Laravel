<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Players: account, profile and progress. Times are UTC with milliseconds. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 16)->unique()->comment('used in the browser instead of the account number');
            // the default collation ignores upper and lower case, so "Luna" and "luna" are the same name
            $table->string('username', 16)->unique();
            $table->string('email', 190)->collation('utf8mb4_0900_as_ci')->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->dateTime('last_login_at', 3)->nullable();
            $table->dateTime('created_at', 3);
            $table->dateTime('updated_at', 3)->nullable();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email', 190)->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('user_profiles', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('bio', 200)->default('');
            $table->string('full_name', 60)->default('');
            $table->date('birth_date')->nullable();
            $table->string('gender', 20)->default('');
            $table->boolean('show_leaderboard')->default(true);
            $table->boolean('show_community')->default(true);
            $table->json('preferences')->comment('settings and own goals; nothing here gives XP');
            $table->dateTime('updated_at', 3);
        });

        Schema::create('user_progress', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('xp')->default(0)->comment('sum of reward_transactions.xp');
            $table->unsignedInteger('points')->default(0)->comment('sum of reward_transactions.points, never below 0');
            $table->unsignedInteger('ranked_xp')->default(0)->comment('xp without imported guest progress');
            $table->unsignedInteger('level')->storedAs('1 + xp DIV 1000');
            $table->dateTime('updated_at', 3);
        });
    }

    public function down(): void
    {
        array_map(Schema::dropIfExists(...), ['user_progress', 'user_profiles', 'password_reset_tokens', 'users']);
    }
};
