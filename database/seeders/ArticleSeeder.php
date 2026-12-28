<?php

namespace Database\Seeders;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\ArticleCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/** Loads the nine wellness articles. database/data/articles.json is a copy of the texts on the PlaySphere website. */
class ArticleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (File::json(database_path('data/articles.json')) as $row) {
            DB::transaction(function () use ($row) {
                // articles in the bin count too, otherwise a deleted one would come back
                if (Article::withTrashed()->where('slug', $row['slug'])->exists()) {
                    return;
                }

                $category = ArticleCategory::firstOrCreate(['name' => $row['category']], ['slug' => Str::slug($row['category'])]);

                $article = new Article([
                    'category_id' => $category->id,
                    'slug' => $row['slug'],
                    'title' => $row['title'],
                    'intro' => $row['intro'],
                    'body' => $row['body'],
                ]);
                $article->forceFill(['status' => ArticleStatus::Published, 'published_at' => $row['published_on'].' 04:00:00'])->save();

                foreach ($row['sources'] as $i => $source) {
                    $article->sources()->create($source + ['position' => $i + 1]);
                }
            });
        }
    }
}
