<?php

namespace App\Exceptions;

use App\Models\Article;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

/** A step that is not possible now, for example approving twice. Nothing is saved and the article page says why. */
class WorkflowException extends RuntimeException
{
    public function __construct(private Article $article, string $message)
    {
        parent::__construct($message);
    }

    public function render(): RedirectResponse
    {
        return redirect()->route('admin.articles.show', $this->article)->with('error', $this->getMessage());
    }

    /** An expected situation, not a fault for the error log. */
    public function report(): bool
    {
        return true;
    }
}
