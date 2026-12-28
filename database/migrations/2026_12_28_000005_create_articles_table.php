<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Wellness articles. Deleting one only fills deleted_at, so it can be restored. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('article_categories')->restrictOnDelete();
            // the article stays when its author is removed
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('slug', 120)->unique();
            $table->string('title', 150);
            $table->string('intro', 500);
            $table->json('body');
            // the approval states are added in a later migration, once the form has been approved
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
