<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Login with Google, Facebook or Apple. Only adds a table and allows two columns to be empty; no existing value changes.
 * No access tokens are stored: PlaySphere asks a provider only who somebody is.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 20);
            // the number of a person at the provider: upper and lower case are different
            $table->string('provider_user_id', 191)->collation('utf8mb4_bin');
            $table->string('provider_email', 190)->nullable()->comment('only shown to the player; never used to find an account');
            $table->dateTime('created_at', 3);
            $table->dateTime('updated_at', 3);
            $table->unique(['provider', 'provider_user_id']);
            $table->unique(['user_id', 'provider']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('email', 190)->collation('utf8mb4_0900_as_ci')->nullable()->comment('empty: the provider gave no confirmed address')->change();
            $table->string('password')->nullable()->comment('empty: logs in only with a provider')->change();
        });
    }

    public function down(): void
    {
        if (DB::table('users')->whereNull('email')->orWhereNull('password')->exists()) {
            throw new RuntimeException('Some players have no email or password. They would lose their login, so nothing was changed.');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('email', 190)->collation('utf8mb4_0900_as_ci')->nullable(false)->change();
            $table->string('password')->nullable(false)->change();
        });
        Schema::dropIfExists('social_accounts');
    }
};
