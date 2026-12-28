<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Every submission and review of an article, one row per step. Rows are only added, never edited. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_submission_histories', function (Blueprint $table) {
            $table->id();
            // an article with a history cannot be erased; the bin only marks it as deleted
            $table->foreignId('article_id')->constrained('articles')->restrictOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->enum('action', ['submitted', 'resubmitted', 'returned', 'approved', 'unpublished']);
            $table->text('note')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['action', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_submission_histories');
    }
};
