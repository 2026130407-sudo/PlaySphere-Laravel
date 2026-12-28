<?php

namespace App\View;

use App\Models\Article;
use Illuminate\Support\Facades\File;

/** What the player pages show about an article besides its text. */
final class ArticlePage
{
    /** Reading time at 200 words a minute, counted like the website before Laravel: a new paragraph does not start a new word. */
    public static function minutes(Article $article): int
    {
        $texts = [$article->intro, ...array_merge(...array_column($article->body, 'items'))];
        $spaces = array_sum(array_map(fn (string $text) => preg_match_all('/\s+/u', trim($text)), $texts));

        return max(1, (int) round(($spaces + 1) / 200));
    }

    /** The uploaded picture, else the original artwork of the article, else the general artwork of the site. */
    public static function picture(Article $article, bool $admin = false): string
    {
        if ($article->image_path) {
            return ($admin ? route('admin.articles.image', $article) : route('articles.image', $article->slug)).'?v='.substr(md5($article->image_path), 0, 8);
        }

        $own = "assets/images/articles/$article->slug.svg";

        return asset(File::exists(public_path($own)) ? $own : 'assets/images/hero.svg');
    }
}
