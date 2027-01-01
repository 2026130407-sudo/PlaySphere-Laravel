<?php

namespace App\View;

use App\Models\Article;
use Illuminate\Support\Facades\File;

/** What the player pages show about an article besides its text. */
final class ArticlePage
{
    /** Photos of the project owner for articles that came with the website, in public/assets/images/articles. */
    private const PHOTOS = [
        'balance-gaming-and-life' => 'game.jpg',
        'why-good-sleep-matters' => 'healthy.jpg',
        'everyday-mindfulness' => 'mentalHealth.jpg',
    ];

    /** Reading time at 200 words a minute, counted like the website before Laravel: a new paragraph does not start a new word. */
    public static function minutes(Article $article): int
    {
        $texts = [$article->intro, ...array_merge(...array_column($article->body, 'items'))];
        $spaces = array_sum(array_map(fn (string $text) => preg_match_all('/\s+/u', trim($text)), $texts));

        return max(1, (int) round(($spaces + 1) / 200));
    }

    /** The uploaded picture, else the photo or the original artwork of the article, else the general artwork of the site. */
    public static function picture(Article $article, bool $admin = false): string
    {
        if ($article->image_path) {
            return ($admin ? route('admin.articles.image', $article) : route('articles.image', $article->slug)).'?v='.substr(md5($article->image_path), 0, 8);
        }

        $own = 'assets/images/articles/'.(self::PHOTOS[$article->slug] ?? "$article->slug.svg");

        return asset(File::exists(public_path($own)) ? $own : 'assets/images/hero.svg');
    }
}
