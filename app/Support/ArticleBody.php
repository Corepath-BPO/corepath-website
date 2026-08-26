<?php

namespace App\Support;

use Dom\HTMLDocument;

/**
 * Cuts an article's body in two so something can be placed in the middle of it.
 *
 * The cut is made between two top-level blocks, never inside one: splitting
 * the HTML on a character offset would hand the page half an open tag, and
 * v-html would then close it wherever the browser felt like it.
 */
class ArticleBody
{
    /**
     * Blocks an article needs before a mid-article break earns its place.
     *
     * Interrupting a three-paragraph post is not a call to action, it is the
     * article being mostly interruption.
     */
    private const MIN_BLOCKS = 6;

    /**
     * Blocks kept whole at each end.
     *
     * A break immediately after the opening line arrives before the reader has
     * been given a reason to care; one just before the last line is a break
     * the reader would have reached anyway.
     */
    private const EDGE_BLOCKS = 2;

    /**
     * The body either side of the mid-article break.
     *
     * `after` comes back empty when the article is too short to break, which
     * is the signal to render the body as one piece with nothing inserted.
     *
     * @return array{before: string, after: string}
     */
    public static function split(?string $html): array
    {
        $html = trim((string) $html);

        if ($html === '') {
            return ['before' => '', 'after' => ''];
        }

        $blocks = self::topLevelBlocks($html);

        if (count($blocks) < self::MIN_BLOCKS) {
            return ['before' => $html, 'after' => ''];
        }

        $index = self::breakIndex($blocks);

        return [
            'before' => implode('', array_slice($blocks, 0, $index)),
            'after' => implode('', array_slice($blocks, $index)),
        ];
    }

    /**
     * The article's top-level nodes, each serialized back to HTML.
     *
     * @return list<string>
     */
    private static function topLevelBlocks(string $html): array
    {
        // Wrapped so the parser cannot hoist a stray node into <head>, and
        // parsed as HTML rather than XML so unclosed tags an editor left
        // behind are repaired instead of throwing.
        $document = HTMLDocument::createFromString(
            '<div>'.$html.'</div>',
            LIBXML_NOERROR,
            'UTF-8',
        );

        $root = $document->body?->firstElementChild;

        if ($root === null) {
            return [];
        }

        $blocks = [];

        foreach ($root->childNodes as $node) {
            // Whitespace between blocks carries no meaning in HTML and would
            // otherwise count as a block of its own.
            if ($node->nodeType === XML_TEXT_NODE && trim($node->textContent) === '') {
                continue;
            }

            $blocks[] = $document->saveHtml($node);
        }

        return $blocks;
    }

    /**
     * Which block the break goes in front of.
     *
     * Chosen by how much of the article's text has been read rather than by
     * how many blocks: an article of one long section and eight short ones is
     * half read well past its midpoint block.
     *
     * @param  list<string>  $blocks
     */
    private static function breakIndex(array $blocks): int
    {
        $lengths = array_map(
            fn (string $block): int => mb_strlen(trim(strip_tags($block))),
            $blocks,
        );
        $halfway = array_sum($lengths) / 2;

        $best = self::EDGE_BLOCKS;
        $bestDistance = null;
        $read = array_sum(array_slice($lengths, 0, self::EDGE_BLOCKS));

        for ($index = self::EDGE_BLOCKS; $index <= count($blocks) - self::EDGE_BLOCKS; $index++) {
            $distance = abs($read - $halfway);

            if ($bestDistance === null || $distance < $bestDistance) {
                $best = $index;
                $bestDistance = $distance;
            }

            $read += $lengths[$index] ?? 0;
        }

        return $best;
    }
}
