<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sources of an article, one row per link. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
            $table->string('title', 200);
            $table->string('url', 500);
            $table->unsignedTinyInteger('position')->default(1);
            $table->timestamps();
            $table->unique(['article_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_sources');
    }
};
