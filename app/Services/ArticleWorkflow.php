<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Enums\ArticleStatus;
use App\Enums\NotificationType;
use App\Enums\RoleName;
use App\Enums\SubmissionAction;
use App\Exceptions\WorkflowException;
use App\Models\Admin;
use App\Models\AdminNotification;
use App\Models\Article;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The Wellness Article Submission and Approval Process. This is the only place that changes the status
 * of an article. Every step locks the article first, so two people or two clicks cannot do it twice,
 * and saves the status, history, messages and activity log together or not at all.
 */
class ArticleWorkflow
{
    public function __construct(private ActivityLogger $activity, private ArticleContent $content) {}

    /** Draft or Returned → Pending. */
    public function submit(Article $article, Admin $admin): void
    {
        $this->step($article, function (Article $article) use ($admin) {
            $this->require($article, $article->status->isEditable(), 'This article has already been submitted.');
            $this->requireComplete($article);

            $again = $article->status === ArticleStatus::Returned;
            $article->forceFill(['status' => ArticleStatus::Pending, 'submitted_by' => $admin->id, 'submitted_at' => now()])->save();

            $this->record($article, $admin, $again ? SubmissionAction::Resubmitted : SubmissionAction::Submitted);
            $this->activity->log($admin, $again ? ActivityAction::ArticleResubmit : ActivityAction::ArticleSubmit, $article,
                'Submitted the article "'.$article->title.'" for review'.($again ? ' again' : ''));

            // a Super Admin can also submit somebody else's draft
            $this->notify([$article->admin_id, $admin->id], $article, NotificationType::SubmissionReceived, 'The article "%s" was submitted and is waiting for review.');
            $reviewers = Admin::where('is_active', true)->whereKeyNot($admin->id)
                ->whereRelation('role', 'name', RoleName::SuperAdmin)->pluck('id')->all();
            $this->notify($reviewers, $article, NotificationType::ReviewNeeded, $admin->name.' submitted "%s" '.($again ? 'again after corrections.' : 'for review.'));
        });
    }

    /** Pending → Published. $submission is the submission the reviewer has read. */
    public function approve(Article $article, Admin $reviewer, int $submission): void
    {
        $this->step($article, function (Article $article) use ($reviewer, $submission) {
            $this->requireReviewable($article, $submission);
            $this->requireComplete($article);

            $article->forceFill([
                'status' => ArticleStatus::Published,
                // the date of the first publication is kept
                'published_at' => $article->published_at ?? now(),
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => null,
            ])->save();

            $this->record($article, $reviewer, SubmissionAction::Approved);
            $this->activity->log($reviewer, ActivityAction::ArticleApprove, $article, 'Approved the article "'.$article->title.'"');
            $this->activity->log($reviewer, ActivityAction::ArticlePublish, $article, 'Published the article "'.$article->title.'"');
            $this->notify([$article->admin_id, $article->submitted_by], $article, NotificationType::Approved, 'Your article "%s" was approved and published.');
        });
    }

    /** Pending → Returned, always with a comment. */
    public function sendBack(Article $article, Admin $reviewer, int $submission, string $note): void
    {
        $this->step($article, function (Article $article) use ($reviewer, $submission, $note) {
            $this->requireReviewable($article, $submission);
            $this->require($article, trim($note) !== '', 'Write a comment before you return an article.');

            $article->forceFill([
                'status' => ArticleStatus::Returned,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => $note,
            ])->save();

            $this->record($article, $reviewer, SubmissionAction::Returned, $note);
            $this->activity->log($reviewer, ActivityAction::ArticleReturn, $article, 'Returned the article "'.$article->title.'" for revision');
            $this->notify([$article->admin_id, $article->submitted_by], $article, NotificationType::Returned, 'Your article "%s" was returned. Please read the comment and correct it.');
        });
    }

    /** Published → Draft. To appear again it has to be submitted and approved again. */
    public function unpublish(Article $article, Admin $admin): void
    {
        $this->step($article, function (Article $article) use ($admin) {
            $this->require($article, $article->status === ArticleStatus::Published, 'Only a published article can be moved back to draft.');
            $article->forceFill(['status' => ArticleStatus::Draft])->save();
            $this->record($article, $admin, SubmissionAction::Unpublished);
            $this->activity->log($admin, ActivityAction::ArticleUnpublish, $article, 'Changed back to draft: the article "'.$article->title.'"');

            if ($article->admin_id !== $admin->id) {
                $this->notify([$article->admin_id], $article, NotificationType::Unpublished, 'Your article "%s" was changed back to a draft. Players do not see it any more.');
            }
        });
    }

    /** What an article still needs before it can be submitted or approved, in words. */
    public function missing(Article $article): array
    {
        return array_keys(array_filter([
            'a title' => trim($article->title) === '',
            'an introduction' => trim($article->intro) === '',
            'content' => ! $this->content->hasText($article->body),
            'at least one source' => $article->sources()->doesntExist(),
        ]));
    }

    private function step(Article $article, Closure $change): void
    {
        DB::transaction(fn () => $change(Article::lockForUpdate()->findOrFail($article->id)));
        $article->refresh();
    }

    private function require(Article $article, bool $condition, string $message): void
    {
        if (! $condition) {
            throw new WorkflowException($article, $message);
        }
    }

    private function requireComplete(Article $article): void
    {
        $missing = $this->missing($article);
        $this->require($article, ! $missing, 'This is not possible yet. The article still needs '.implode(', ', $missing).'.');
    }

    private function requireReviewable(Article $article, int $submission): void
    {
        $this->require($article, $article->status === ArticleStatus::Pending, 'This article is not waiting for review. Someone may have reviewed it already.');
        // returned, corrected and submitted again while the reviewer still had the old text open
        $this->require($article, $article->latestSubmissionId() === $submission, 'This article was submitted again in the meantime. Please open it and read the new version.');
    }

    private function record(Article $article, Admin $admin, SubmissionAction $action, ?string $note = null): void
    {
        $article->histories()->create(['admin_id' => $admin->id, 'action' => $action, 'note' => $note]);
    }

    /** One message per person. */
    private function notify(array $adminIds, Article $article, NotificationType $type, string $message): void
    {
        foreach (array_unique(array_filter($adminIds)) as $id) {
            AdminNotification::create([
                'admin_id' => $id, 'article_id' => $article->id, 'type' => $type,
                'message' => Str::limit(str_replace('%s', $article->title, $message), 250),
            ]);
        }
    }
}
