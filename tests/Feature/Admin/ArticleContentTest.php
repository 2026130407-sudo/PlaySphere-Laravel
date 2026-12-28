<?php

namespace Tests\Feature\Admin;

use App\Services\ArticleContent;
use Illuminate\Support\Facades\File;
use Tests\AdminTestCase;

class ArticleContentTest extends AdminTestCase
{
    public function test_the_nine_articles_stay_exactly_the_same_when_opened_and_saved(): void
    {
        $content = new ArticleContent;
        foreach (File::json(database_path('data/articles.json')) as $article) {
            $this->assertSame($article['body'], $content->toBlocks($content->toText($article['body'])), $article['slug']);
        }
    }

    public function test_marks_line_breaks_and_missing_empty_lines(): void
    {
        $this->assertSame([
            ['type' => 'heading', 'items' => ['Title']],
            ['type' => 'paragraph', 'items' => ['One two']],
            ['type' => 'list', 'items' => ['a', 'b']],
            ['type' => 'tip', 'items' => ['Rest', 'Drink']],
            ['type' => 'paragraph', 'items' => ['#nomark']],
        ], (new ArticleContent)->toBlocks("## Title\r\nOne\r\ntwo\r\n- a\r\n- b\r\n! Rest\r\n! Drink\r\n\r\n\r\n#nomark\r\n"));
    }
}
