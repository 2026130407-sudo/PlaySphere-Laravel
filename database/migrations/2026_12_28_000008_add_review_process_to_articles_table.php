<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Wellness Article Submission and Approval Process: two more statuses, and who submitted and
 * reviewed the article last. Existing articles keep their status; the new columns start empty.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->enum('status', ['draft', 'pending', 'returned', 'published'])->default('draft')->change();
            $table->foreignId('submitted_by')->nullable()->after('published_at')->constrained('admins')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable()->after('submitted_by');
            $table->foreignId('reviewed_by')->nullable()->after('submitted_at')->constrained('admins')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            // the latest request for corrections; emptied on approval, every note stays in the history table
            $table->text('review_note')->nullable()->after('reviewed_at');
            $table->index(['status', 'submitted_at']);
        });
    }

    /** Pending and returned articles become drafts again, because the old table does not know these statuses. */
    public function down(): void
    {
        DB::table('articles')->whereIn('status', ['pending', 'returned'])->update(['status' => 'draft']);

        Schema::table('articles', function (Blueprint $table) {
            $table->dropIndex(['status', 'submitted_at']);
            $table->dropConstrainedForeignId('submitted_by');
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['submitted_at', 'reviewed_at', 'review_note']);
            $table->enum('status', ['draft', 'published'])->default('draft')->change();
        });
    }
};
