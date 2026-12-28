<?php

namespace App\Policies;

use App\Enums\ArticleStatus;
use App\Models\Admin;
use App\Models\Article;

/** Who may do what with an article. Laravel finds this class by its name. */
class ArticlePolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->can('view-articles');
    }

    /** The same rule as the scope Article::visibleTo, for one article. */
    public function view(Admin $admin, Article $article): bool
    {
        return $admin->can('view-articles') && ($article->status === ArticleStatus::Published || $this->viewHistory($admin, $article));
    }

    /** Submissions, reviews and comments: not for other authors, also not after publication. */
    public function viewHistory(Admin $admin, Article $article): bool
    {
        return $admin->can('edit-all-articles')
            || $article->admin_id === $admin->id
            || ($admin->can('view-submissions') && $article->status !== ArticleStatus::Draft);
    }

    public function create(Admin $admin): bool
    {
        return $admin->can('write-articles');
    }

    /** Nobody changes an article while it waits for review, so the reviewer approves exactly what was submitted. */
    public function update(Admin $admin, Article $article): bool
    {
        return $article->status !== ArticleStatus::Pending
            && ($admin->can('edit-all-articles') || ($this->owns($admin, $article) && $article->status->isEditable()));
    }

    /** Authors may only put drafts in the bin. An article with a request for corrections stays. */
    public function delete(Admin $admin, Article $article): bool
    {
        return $article->status !== ArticleStatus::Pending
            && ($admin->can('edit-all-articles') || ($this->owns($admin, $article) && $article->status === ArticleStatus::Draft));
    }

    public function restore(Admin $admin, Article $article): bool
    {
        return $this->delete($admin, $article);
    }

    /** Whether the status allows it is checked by ArticleWorkflow, which can also explain it. */
    public function submit(Admin $admin, Article $article): bool
    {
        return $admin->can('edit-all-articles') || $this->owns($admin, $article);
    }

    public function review(Admin $admin): bool
    {
        return $admin->can('review-articles');
    }

    public function unpublish(Admin $admin, Article $article): bool
    {
        return $admin->can('edit-all-articles');
    }

    private function owns(Admin $admin, Article $article): bool
    {
        return $admin->can('write-articles') && $article->admin_id === $admin->id;
    }
}
