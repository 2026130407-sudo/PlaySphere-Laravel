<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Services\ActivityLogger;
use App\Services\ArticleFilters;
use App\Services\PdfFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** PDF versions of the article list and of one article. The rules are those of the normal pages. */
class ArticlePdfController extends Controller
{
    public function __construct(private ActivityLogger $activity, private PdfFile $pdf) {}

    /** Very long lists take too much memory. They are refused, never shortened without notice. */
    public const MAX_ARTICLES = 500;

    /** Every article that matches the filters, from all pages of the list. */
    public function index(Request $request): Response|RedirectResponse
    {
        Gate::authorize('viewAny', Article::class);
        $filters = ArticleFilters::fromRequest($request);
        $articles = $filters->query()->limit(self::MAX_ARTICLES + 1)->get();

        if ($articles->count() > self::MAX_ARTICLES) {
            return redirect()->route('admin.articles.index', $filters->active())
                ->with('error', 'A PDF can contain at most '.self::MAX_ARTICLES.' articles. Use the filters to shorten the list.');
        }

        $words = $filters->describe();
        $response = $this->pdf->stream('admin.pdf.articles', ['articles' => $articles, 'filters' => $words], 'landscape', 'articles');

        // logged after the PDF was made, so a failed export is not recorded
        $used = implode(', ', array_map(fn (string $name, string $value) => $name.': '.$value, array_keys($words), $words));
        $this->activity->log($request->user(), ActivityAction::ArticleListPdf, new Article,
            'Exported the article list to PDF ('.$articles->count().' '.Str::plural('article', $articles->count()).($used ? '; '.$used : '').')');

        return $response;
    }

    public function show(Request $request, Article $article): Response
    {
        Gate::authorize('view', $article);

        $response = $this->pdf->stream('admin.pdf.article', ['article' => $article->load(['category', 'author', 'sources'])], 'portrait', $article->slug);
        $this->activity->log($request->user(), ActivityAction::ArticlePdf, $article, 'Exported the article "'.$article->title.'" to PDF');

        return $response;
    }
}
