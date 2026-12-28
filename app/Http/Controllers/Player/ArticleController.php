<?php

namespace App\Http\Controllers\Player;

use App\Enums\ArticleStatus;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Services\ArticleImages;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Wellness articles for players. Only published articles exist here; drafts and reviews stay on the admin side. */
class ArticleController extends Controller
{
    public function index(): View
    {
        return view('player.articles', ['articles' => self::published(), 'missing' => false]);
    }

    public function show(string $slug): View|Response
    {
        $all = self::published();
        $article = $all->firstWhere('slug', $slug);

        if (! $article) {
            return response()->view('player.articles', ['articles' => $all, 'missing' => true], 404);
        }

        // the same category first, then the next ones in the list
        $place = $all->search($article);
        $others = $all->slice($place + 1)->concat($all->slice(0, $place));
        [$same, $different] = $others->partition('category_id', $article->category_id);

        return view('player.article', ['article' => $article->load('sources'), 'related' => $same->concat($different)->take(3)]);
    }

    public function image(string $slug, ArticleImages $images): BinaryFileResponse
    {
        return $images->response(Article::where('status', ArticleStatus::Published)->where('slug', $slug)->firstOrFail());
    }

    public static function published(): Collection
    {
        return Article::with('category')->where('status', ArticleStatus::Published)->latest('published_at')->oldest('id')->get();
    }
}
