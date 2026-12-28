<?php

namespace App\Services;

/**
 * Changes article content between the stored blocks and the text shown in the form.
 *
 * An empty line starts a new part. The first characters of a part say what it is:
 * "## " a heading, "- " a list and "! " a tip (both with one item per line), anything else a paragraph.
 */
class ArticleContent
{
    /** @return list<array{type: string, items: list<string>}> */
    public function toBlocks(string $text): array
    {
        $blocks = [];
        $type = null;

        foreach (preg_split('/\R/u', $text) as $line) {
            $line = trim($line);

            if ($line === '') {
                $type = null;

                continue;
            }

            [$lineType, $item] = match (true) {
                str_starts_with($line, '## ') => ['heading', trim(substr($line, 3))],
                str_starts_with($line, '- ') => ['list', trim(substr($line, 2))],
                str_starts_with($line, '! ') => ['tip', trim(substr($line, 2))],
                default => ['paragraph', $line],
            };

            $last = array_key_last($blocks);

            if ($lineType === $type && in_array($type, ['list', 'tip'], true)) {
                $blocks[$last]['items'][] = $item;
            } elseif ($lineType === 'paragraph' && in_array($type, ['paragraph', 'tip', 'list'], true)) {
                // a line without a mark continues the part above it
                $blocks[$last]['items'][array_key_last($blocks[$last]['items'])] .= ' '.$item;
            } else {
                $blocks[] = ['type' => $lineType, 'items' => [$item]];
                $type = $lineType;
            }
        }

        return $blocks;
    }

    /** @param list<array{type: string, items: list<string>}> $blocks */
    public function toText(array $blocks): string
    {
        $marks = ['heading' => '## ', 'list' => '- ', 'tip' => '! ', 'paragraph' => ''];

        return implode("\n\n", array_map(
            fn (array $block) => implode("\n", array_map(fn (string $item) => $marks[$block['type']].$item, $block['items'])),
            $blocks,
        ));
    }

    /** A mark such as "##" without any text after it is not content, and headings alone are not either. */
    public function hasText(array $blocks): bool
    {
        foreach ($blocks as $block) {
            if ($block['type'] !== 'heading' && preg_match('/[\p{L}\p{N}]/u', implode('', $block['items']))) {
                return true;
            }
        }

        return false;
    }
}
