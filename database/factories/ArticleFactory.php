<?php

namespace Database\Factories;

use App\Enums\ArticleStatus;
use App\Models\ArticleCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ArticleFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->lexify('Article ????????');

        return [
            'category_id' => ArticleCategory::factory(),
            'title' => $title,
            'slug' => Str::slug($title),
            'intro' => 'A short introduction.',
            'body' => [['type' => 'paragraph', 'items' => ['Some text.']]],
            'status' => ArticleStatus::Draft,
            'published_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(['status' => ArticleStatus::Published, 'published_at' => now()]);
    }
}
