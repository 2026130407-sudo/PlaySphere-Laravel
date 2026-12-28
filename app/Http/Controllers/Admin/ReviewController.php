<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArticleStatus;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Services\ArticleWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The review queue. The routes let only Super Admins in. */
class ReviewController extends Controller
{
    public function __construct(private ArticleWorkflow $workflow) {}

    public function index(Request $request): View
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';
        $filters = [
            'search' => mb_substr($text('search'), 0, 100),
            'category' => ctype_digit($text('category')) ? $text('category') : '',
            'submitter' => ctype_digit($text('submitter')) ? $text('submitter') : '',
        ];
        $active = array_filter($filters, fn (string $value) => $value !== '');

        return view('admin.reviews.index', [
            // the article that has waited longest comes first
            'articles' => Article::with(['category', 'submitter'])->withCount('sources')
                ->filter(['search' => $filters['search'], 'category' => $filters['category'], 'status' => ArticleStatus::Pending->value, 'author' => ''])
                ->when($filters['submitter'] !== '', fn ($query) => $query->where('submitted_by', $filters['submitter']))
                ->oldest('submitted_at')->oldest('id')->paginate(10)->appends($active),
            'filters' => $filters,
            'active' => $active,
            'categories' => ArticleCategory::orderBy('name')->get(),
            'submitters' => Admin::whereIn('id', Article::where('status', ArticleStatus::Pending)->select('submitted_by'))->orderBy('name')->get(),
        ]);
    }

    public function show(Article $article): View|RedirectResponse
    {
        if ($article->status !== ArticleStatus::Pending) {
            return redirect()->route('admin.articles.show', $article)->with('error', 'This article is not waiting for review.');
        }

        return view('admin.reviews.show', [
            'article' => $article->load(['category', 'author', 'submitter', 'sources', 'histories.admin']),
            'missing' => $this->workflow->missing($article),
            'submission' => $article->latestSubmissionId(),
        ]);
    }

    public function approve(Request $request, Article $article): RedirectResponse
    {
        $this->workflow->approve($article, $request->user(), $request->integer('submission'));

        return redirect()->route('admin.reviews.index')->with('status', 'The article "'.$article->title.'" was approved and published.');
    }

    public function sendBack(Request $request, Article $article): RedirectResponse
    {
        $data = $request->validate(
            ['note' => ['required', 'string', 'max:2000']],
            ['note.required' => 'Write what has to be corrected.'],
            ['note' => 'comment'],
        );
        $this->workflow->sendBack($article, $request->user(), $request->integer('submission'), $data['note']);

        return redirect()->route('admin.reviews.index')->with('status', 'The article "'.$article->title.'" was returned for revision.');
    }
}
